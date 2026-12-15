<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelBusinessDay;
use App\Models\HotelFolioTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class FolioLedgerService
{
    public function __construct(private NightAuditService $nightAudit) {}

    public function hotelUsesLedger(Hotel $hotel): bool
    {
        return $hotel->hasCapability('pms.folio_ledger');
    }

    public function assertWritable(Hotel $hotel, ?Carbon $businessDate = null): Carbon
    {
        $date = ($businessDate ?? $this->nightAudit->currentBusinessDate($hotel))->copy()->startOfDay();

        if ($hotel->hasCapability('pms.closed_day_lock') && $this->nightAudit->isBusinessDateClosed($hotel, $date)) {
            throw ValidationException::withMessages([
                'business_date' => __('Business date :date is closed. Night audit lock prevents new folio postings.', [
                    'date' => $date->toDateString(),
                ]),
            ]);
        }

        return $date;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function post(
        Hotel $hotel,
        CmReservation $reservation,
        string $type,
        float $amount,
        ?string $subtype = null,
        ?string $description = null,
        ?Model $source = null,
        ?User $user = null,
        array $meta = [],
        ?Carbon $businessDate = null,
    ): ?HotelFolioTransaction {
        if (! $this->hotelUsesLedger($hotel)) {
            return null;
        }

        $date = $this->assertWritable($hotel, $businessDate);

        return HotelFolioTransaction::query()->create([
            'hotel_id' => $hotel->id,
            'cm_reservation_id' => $reservation->id,
            'business_date' => $date->toDateString(),
            'type' => $type,
            'subtype' => $subtype,
            'description' => $description,
            'amount' => round($amount, 2),
            'currency' => $reservation->currency ?: ($hotel->currency ?? null),
            'source_type' => $source ? $source::class : null,
            'source_id' => $source?->getKey(),
            'posted_by' => $user?->id ?? auth()->id(),
            'posted_at' => now(),
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    public function postCharge(
        Hotel $hotel,
        CmReservation $reservation,
        float $amount,
        string $subtype,
        ?string $description = null,
        ?Model $source = null,
        ?User $user = null,
        array $meta = [],
    ): ?HotelFolioTransaction {
        return $this->post(
            $hotel,
            $reservation,
            HotelFolioTransaction::TYPE_SERVICE,
            abs($amount),
            $subtype,
            $description,
            $source,
            $user,
            $meta,
        );
    }

    public function postPayment(
        Hotel $hotel,
        CmReservation $reservation,
        float $amount,
        string $subtype = 'payment',
        ?string $description = null,
        ?User $user = null,
        array $meta = [],
    ): ?HotelFolioTransaction {
        return $this->post(
            $hotel,
            $reservation,
            HotelFolioTransaction::TYPE_PAYMENT,
            -abs($amount),
            $subtype,
            $description,
            null,
            $user,
            $meta,
        );
    }

    /** @return Collection<int, HotelFolioTransaction> */
    public function linesForReservation(Hotel $hotel, CmReservation $reservation): Collection
    {
        return HotelFolioTransaction::query()
            ->where('hotel_id', $hotel->id)
            ->where('cm_reservation_id', $reservation->id)
            ->active()
            ->orderBy('posted_at')
            ->orderBy('id')
            ->get();
    }

    /** @return array{charges: float, payments: float, balance: float} */
    public function totalsForReservation(Hotel $hotel, CmReservation $reservation): array
    {
        $lines = $this->linesForReservation($hotel, $reservation);
        $charges = (float) $lines->filter(fn ($l) => (float) $l->amount > 0)->sum('amount');
        $payments = (float) abs($lines->filter(fn ($l) => (float) $l->amount < 0)->sum('amount'));

        return [
            'charges' => round($charges, 2),
            'payments' => round($payments, 2),
            'balance' => round($charges - $payments, 2),
        ];
    }
}
