<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelFolioTransaction;
use App\Models\HotelLaundryOrder;
use Carbon\Carbon;

class GuestStayFolioPrintService
{
    public function __construct(private FolioLedgerService $ledger) {}

    /** @return array<string, mixed> */
    public function build(Hotel $hotel, CmReservation $reservation, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? now())->copy()->startOfDay();
        $currency = strtoupper((string) ($reservation->currency ?? $hotel->currency ?? 'TZS'));
        $payload = is_array($reservation->payload) ? $reservation->payload : [];

        $laundryOrders = HotelLaundryOrder::query()
            ->where('hotel_id', $hotel->id)
            ->where('cm_reservation_id', $reservation->id)
            ->with(['lines.category', 'creator', 'completer'])
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        $unpostedLaundryTotal = $laundryOrders
            ->reject(fn (HotelLaundryOrder $o) => $o->posted_to_folio)
            ->sum(fn (HotelLaundryOrder $o) => (float) $o->total);

        $manualCharges = collect(is_array($payload['folio_service_charges'] ?? null) ? $payload['folio_service_charges'] : [])
            ->filter(fn ($row) => is_array($row))
            ->values();

        if ($this->ledger->hotelUsesLedger($hotel)) {
            return $this->buildFromLedger(
                $hotel,
                $reservation,
                $asOf,
                $currency,
                $laundryOrders,
                $manualCharges,
                (float) $unpostedLaundryTotal,
            );
        }

        return $this->buildLegacy(
            $hotel,
            $reservation,
            $asOf,
            $currency,
            $payload,
            $laundryOrders,
            $manualCharges,
            (float) $unpostedLaundryTotal,
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, HotelLaundryOrder>  $laundryOrders
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $manualCharges
     * @return array<string, mixed>
     */
    private function buildFromLedger(
        Hotel $hotel,
        CmReservation $reservation,
        Carbon $asOf,
        string $currency,
        $laundryOrders,
        $manualCharges,
        float $unpostedLaundryTotal,
    ): array {
        $lines = $this->ledger->linesForReservation($hotel, $reservation);
        $folioLines = [];
        $payments = [];

        foreach ($lines as $tx) {
            $amount = (float) $tx->amount;
            if ($amount < 0) {
                $payments[] = [
                    'label' => $tx->description ?: __('Payment'),
                    'detail' => $tx->subtype,
                    'amount' => abs($amount),
                    'currency' => strtoupper((string) ($tx->currency ?: $currency)),
                    'when' => $tx->posted_at?->format('d/m/Y H:i'),
                ];
                continue;
            }

            if ($amount <= 0) {
                continue;
            }

            $folioLines[] = [
                'label' => $this->ledgerLabel($tx),
                'detail' => $tx->description,
                'amount' => $amount,
                'currency' => strtoupper((string) ($tx->currency ?: $currency)),
                'when' => $tx->posted_at?->format('d/m/Y H:i'),
            ];
        }

        $totals = $this->ledger->totalsForReservation($hotel, $reservation);
        $folioTotal = $totals['charges'];
        $amountPaid = max($totals['payments'], $reservation->effectiveAmountPaid());
        $balanceDue = round($folioTotal - $amountPaid, 2);

        return [
            'as_of' => $asOf,
            'currency' => $currency,
            'guest' => $reservation->guestName(),
            'booking_id' => $reservation->booking_id,
            'room' => $reservation->isRoomAssigned() ? $reservation->assignedRoomLabel() : $reservation->roomLabel(),
            'checkin' => $reservation->checkinLabel(),
            'checkout' => $reservation->checkoutLabel(),
            'pms_status' => $reservation->pmsStatusLabel(),
            'folio_lines' => $folioLines,
            'payment_lines' => $payments,
            'folio_total' => $folioTotal,
            'amount_paid' => $amountPaid,
            'balance_due' => max(0, $balanceDue),
            'unposted_laundry_total' => round($unpostedLaundryTotal, 2),
            'laundry_orders' => $laundryOrders,
            'manual_charges' => $manualCharges,
            'from_ledger' => true,
        ];
    }

    private function ledgerLabel(HotelFolioTransaction $tx): string
    {
        return match ($tx->type) {
            HotelFolioTransaction::TYPE_ROOM => __('Room charge'),
            HotelFolioTransaction::TYPE_PAYMENT => __('Payment'),
            HotelFolioTransaction::TYPE_ADJUSTMENT => __('Adjustment'),
            HotelFolioTransaction::TYPE_DEPOSIT => __('Deposit'),
            default => match ((string) $tx->subtype) {
                'laundry' => __('Laundry'),
                'bar' => __('Bar'),
                'swimming' => __('Swimming'),
                'conference' => __('Conference'),
                'pos' => __('POS'),
                'manual' => __('Service'),
                'late_checkout' => __('Late checkout'),
                default => $tx->description ?: __('Charge'),
            },
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  \Illuminate\Support\Collection<int, HotelLaundryOrder>  $laundryOrders
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $manualCharges
     * @return array<string, mixed>
     */
    private function buildLegacy(
        Hotel $hotel,
        CmReservation $reservation,
        Carbon $asOf,
        string $currency,
        array $payload,
        $laundryOrders,
        $manualCharges,
        float $unpostedLaundryTotal,
    ): array {
        $manualTotal = $manualCharges->sum(fn (array $c) => (float) ($c['amount'] ?? 0));
        $postedLaundryTotal = $laundryOrders
            ->filter(fn (HotelLaundryOrder $o) => $o->posted_to_folio)
            ->sum(fn (HotelLaundryOrder $o) => (float) $o->total);

        $lateFee = max(0, (float) ($reservation->late_checkout_fee ?? 0));
        $folioTotal = max(0, (float) ($reservation->amount_after_tax ?? 0));
        $roomBase = round(max(0, $folioTotal - $manualTotal - $postedLaundryTotal - $lateFee), 2);

        $folioLines = [];

        if ($roomBase > 0.009) {
            $folioLines[] = [
                'label' => 'Room accommodation',
                'detail' => $this->roomLineDetail($reservation),
                'amount' => $roomBase,
                'currency' => $currency,
            ];
        }

        foreach ($manualCharges as $charge) {
            $amount = (float) ($charge['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }
            $folioLines[] = [
                'label' => trim((string) ($charge['service_name'] ?? 'Service')),
                'detail' => trim((string) ($charge['description'] ?? '')) ?: null,
                'amount' => $amount,
                'currency' => strtoupper((string) ($charge['currency'] ?? $currency)),
            ];
        }

        foreach ($laundryOrders->filter(fn (HotelLaundryOrder $o) => $o->posted_to_folio) as $order) {
            $folioLines[] = [
                'label' => 'Laundry — '.$order->ticket_no,
                'detail' => $order->is_express ? 'Express' : null,
                'amount' => (float) $order->total,
                'currency' => $order->displayCurrency($hotel),
            ];
        }

        foreach (['bar_charges' => 'Bar', 'swimming_charges' => 'Swimming', 'conference_charges' => 'Conference', 'pos_charges' => 'POS'] as $key => $label) {
            foreach ((array) ($payload[$key] ?? []) as $charge) {
                if (! is_array($charge)) {
                    continue;
                }
                $amount = (float) ($charge['amount'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $ref = $charge['sale_no'] ?? $charge['visit_no'] ?? $charge['booking_no'] ?? $charge['order_no'] ?? $charge['invoice_no'] ?? null;
                $folioLines[] = [
                    'label' => $label.($ref ? ' — '.$ref : ''),
                    'detail' => $charge['event_name'] ?? null,
                    'amount' => $amount,
                    'currency' => strtoupper((string) ($charge['currency'] ?? $currency)),
                ];
            }
        }

        if ($lateFee > 0.009) {
            $folioLines[] = [
                'label' => 'Late checkout fee',
                'detail' => null,
                'amount' => $lateFee,
                'currency' => $currency,
            ];
        }

        return [
            'as_of' => $asOf,
            'currency' => $currency,
            'guest' => $reservation->guestName(),
            'booking_id' => $reservation->booking_id,
            'room' => $reservation->isRoomAssigned() ? $reservation->assignedRoomLabel() : $reservation->roomLabel(),
            'checkin' => $reservation->checkinLabel(),
            'checkout' => $reservation->checkoutLabel(),
            'pms_status' => $reservation->pmsStatusLabel(),
            'folio_lines' => $folioLines,
            'payment_lines' => [],
            'folio_total' => $folioTotal,
            'amount_paid' => $reservation->effectiveAmountPaid(),
            'balance_due' => $reservation->balanceDue(),
            'unposted_laundry_total' => round($unpostedLaundryTotal, 2),
            'laundry_orders' => $laundryOrders,
            'manual_charges' => $manualCharges,
            'from_ledger' => false,
        ];
    }

    private function roomLineDetail(CmReservation $reservation): ?string
    {
        $parts = array_filter([
            $reservation->roomLabel() !== '—' ? $reservation->roomLabel() : null,
            $reservation->roomNightCount() ? $reservation->roomNightCount().' night(s)' : null,
        ]);

        return $parts !== [] ? implode(' · ', $parts) : null;
    }

    public function formatMoney(float $amount, string $currency, Hotel $hotel): string
    {
        $decimals = $this->currencyDecimals($currency, $hotel);

        return number_format($amount, $decimals).' '.strtoupper($currency);
    }

    private function currencyDecimals(string $currency, Hotel $hotel): int
    {
        $currency = strtoupper($currency);
        $zeroDecimal = ['TZS', 'UGX', 'RWF', 'JPY', 'KRW'];

        return in_array($currency, $zeroDecimal, true) ? 0 : 2;
    }
}
