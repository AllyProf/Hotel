<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelCashierShift;
use App\Models\HotelFolioTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CashierShiftService
{
    public function __construct(private NightAuditService $nightAudit) {}

    public function currentOpen(Hotel $hotel, string $outlet = 'front_desk'): ?HotelCashierShift
    {
        return HotelCashierShift::query()
            ->where('hotel_id', $hotel->id)
            ->where('outlet', $outlet)
            ->where('status', HotelCashierShift::STATUS_OPEN)
            ->latest('opened_at')
            ->first();
    }

    /** @return array<string, mixed> */
    public function workspace(Hotel $hotel, string $outlet = 'front_desk'): array
    {
        $open = $this->currentOpen($hotel, $outlet);
        $businessDate = $this->nightAudit->currentBusinessDate($hotel);
        $totals = $open
            ? $this->expectedTotals($hotel, $open)
            : ['cash' => 0.0, 'card' => 0.0, 'transfer' => 0.0, 'other' => 0.0, 'count' => 0, 'payments' => collect()];

        $recent = HotelCashierShift::query()
            ->where('hotel_id', $hotel->id)
            ->where('outlet', $outlet)
            ->with(['opener', 'closer'])
            ->orderByDesc('opened_at')
            ->limit(12)
            ->get();

        return [
            'outlet' => $outlet,
            'business_date' => $businessDate->toDateString(),
            'business_date_label' => $businessDate->format('D, d M Y'),
            'open_shift' => $open,
            'expected' => $totals,
            'recent' => $recent,
        ];
    }

    public function openShift(
        Hotel $hotel,
        User $user,
        float $openingFloat = 0,
        ?string $notes = null,
        string $outlet = 'front_desk',
    ): HotelCashierShift {
        if (! $hotel->hasCapability('pms.shift_handover')) {
            throw ValidationException::withMessages([
                'plan' => __('Cashier shift handover requires the Enterprise plan capability.'),
            ]);
        }

        if ($this->currentOpen($hotel, $outlet)) {
            throw ValidationException::withMessages([
                'shift' => __('A cashier shift is already open for this outlet.'),
            ]);
        }

        return HotelCashierShift::query()->create([
            'hotel_id' => $hotel->id,
            'opened_by' => $user->id,
            'status' => HotelCashierShift::STATUS_OPEN,
            'outlet' => $outlet,
            'business_date' => $this->nightAudit->currentBusinessDate($hotel)->toDateString(),
            'opened_at' => now(),
            'opening_float' => round(max(0, $openingFloat), 2),
            'opening_notes' => $notes,
        ]);
    }

    public function closeShift(
        Hotel $hotel,
        User $user,
        float $cashCounted,
        ?string $notes = null,
        string $outlet = 'front_desk',
    ): HotelCashierShift {
        $shift = $this->currentOpen($hotel, $outlet);
        if (! $shift) {
            throw ValidationException::withMessages([
                'shift' => __('No open cashier shift to close.'),
            ]);
        }

        $totals = $this->expectedTotals($hotel, $shift);
        $expectedCash = round((float) $shift->opening_float + $totals['cash'], 2);
        $variance = round($cashCounted - $expectedCash, 2);

        $shift->update([
            'status' => HotelCashierShift::STATUS_CLOSED,
            'closed_by' => $user->id,
            'closed_at' => now(),
            'closing_cash_counted' => round($cashCounted, 2),
            'expected_cash' => $expectedCash,
            'expected_card' => $totals['card'],
            'expected_transfer' => $totals['transfer'],
            'expected_other' => $totals['other'],
            'cash_variance' => $variance,
            'payment_count' => $totals['count'],
            'closing_notes' => $notes,
            'meta' => [
                'payment_modes' => $totals['by_mode'] ?? [],
            ],
        ]);

        return $shift->fresh(['opener', 'closer']);
    }

    /**
     * @return array{
     *   cash: float,
     *   card: float,
     *   transfer: float,
     *   other: float,
     *   count: int,
     *   by_mode: array<string, float>,
     *   payments: Collection<int, array<string, mixed>>
     * }
     */
    public function expectedTotals(Hotel $hotel, HotelCashierShift $shift): array
    {
        $from = Carbon::parse($shift->opened_at);
        $to = $shift->closed_at ? Carbon::parse($shift->closed_at) : now();

        $cash = 0.0;
        $card = 0.0;
        $transfer = 0.0;
        $other = 0.0;
        $byMode = [];
        $payments = collect();

        // Prefer ledger payment lines when available
        if ($hotel->hasCapability('pms.folio_ledger')) {
            $lines = HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->where('type', HotelFolioTransaction::TYPE_PAYMENT)
                ->active()
                ->whereBetween('posted_at', [$from, $to])
                ->orderBy('posted_at')
                ->get();

            foreach ($lines as $line) {
                $amount = abs((float) $line->amount);
                $mode = strtolower((string) (($line->meta['mode'] ?? null) ?: $line->subtype ?: 'other'));
                $bucket = $this->bucketForMode($mode);
                ${$bucket} += $amount;
                $byMode[$mode] = ($byMode[$mode] ?? 0) + $amount;
                $payments->push([
                    'when' => $line->posted_at?->format('H:i'),
                    'label' => $line->description ?: $mode,
                    'amount' => $amount,
                    'mode' => $mode,
                ]);
            }
        } else {
            // Fallback: checkout_payments in reservation payloads during the shift window
            $reservations = CmReservation::query()
                ->where('hotel_id', $hotel->id)
                ->whereNotNull('payload')
                ->get(['id', 'booking_id', 'payload']);

            foreach ($reservations as $reservation) {
                $payload = is_array($reservation->payload) ? $reservation->payload : [];
                foreach ((array) ($payload['checkout_payments'] ?? []) as $pay) {
                    if (! is_array($pay) || empty($pay['paid_at'])) {
                        continue;
                    }
                    $paidAt = Carbon::parse($pay['paid_at']);
                    if ($paidAt->lt($from) || $paidAt->gt($to)) {
                        continue;
                    }
                    $amount = (float) ($pay['amount'] ?? 0);
                    if ($amount <= 0) {
                        continue;
                    }
                    $mode = strtolower((string) ($pay['mode'] ?? 'other'));
                    $bucket = $this->bucketForMode($mode);
                    ${$bucket} += $amount;
                    $byMode[$mode] = ($byMode[$mode] ?? 0) + $amount;
                    $payments->push([
                        'when' => $paidAt->format('H:i'),
                        'label' => $reservation->booking_id.' · '.$mode,
                        'amount' => $amount,
                        'mode' => $mode,
                    ]);
                }
            }
        }

        return [
            'cash' => round($cash, 2),
            'card' => round($card, 2),
            'transfer' => round($transfer, 2),
            'other' => round($other, 2),
            'count' => $payments->count(),
            'by_mode' => $byMode,
            'payments' => $payments->take(40)->values(),
        ];
    }

    private function bucketForMode(string $mode): string
    {
        $mode = strtolower($mode);
        if (str_contains($mode, 'cash')) {
            return 'cash';
        }
        if (str_contains($mode, 'card') || str_contains($mode, 'visa') || str_contains($mode, 'credit') || str_contains($mode, 'debit')) {
            return 'card';
        }
        if (str_contains($mode, 'bank') || str_contains($mode, 'transfer') || str_contains($mode, 'upi')) {
            return 'transfer';
        }

        return 'other';
    }
}
