<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelCityLedgerEntry;
use App\Models\HotelCompany;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CityLedgerService
{
    public function __construct(private NightAuditService $nightAudit) {}

    public function enabled(Hotel $hotel): bool
    {
        return $hotel->hasCapability('pms.city_ledger');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function postCharge(
        Hotel $hotel,
        HotelCompany $company,
        float $amount,
        ?CmReservation $reservation = null,
        ?string $description = null,
        ?string $reference = null,
        ?User $user = null,
        array $meta = [],
    ): ?HotelCityLedgerEntry {
        if (! $this->enabled($hotel) || $amount <= 0.009) {
            return null;
        }

        return HotelCityLedgerEntry::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_company_id' => $company->id,
            'cm_reservation_id' => $reservation?->id,
            'business_date' => $this->nightAudit->currentBusinessDate($hotel)->toDateString(),
            'type' => HotelCityLedgerEntry::TYPE_CHARGE,
            'reference' => $reference ?: $reservation?->booking_id,
            'description' => $description ?: __('Bill to company — :booking', [
                'booking' => $reservation?->booking_id ?? __('manual'),
            ]),
            'amount' => round($amount, 2),
            'currency' => $reservation?->currency ?: ($hotel->currency ?? null),
            'posted_by' => $user?->id ?? auth()->id(),
            'posted_at' => now(),
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function postPayment(
        Hotel $hotel,
        HotelCompany $company,
        float $amount,
        ?string $description = null,
        ?string $reference = null,
        ?User $user = null,
        ?int $reservationId = null,
        array $meta = [],
    ): HotelCityLedgerEntry {
        if (! $this->enabled($hotel)) {
            throw ValidationException::withMessages([
                'plan' => __('City ledger requires the Enterprise plan capability.'),
            ]);
        }

        if ($amount <= 0.009) {
            throw ValidationException::withMessages([
                'amount' => __('Payment amount must be greater than zero.'),
            ]);
        }

        return HotelCityLedgerEntry::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_company_id' => $company->id,
            'cm_reservation_id' => $reservationId,
            'business_date' => $this->nightAudit->currentBusinessDate($hotel)->toDateString(),
            'type' => HotelCityLedgerEntry::TYPE_PAYMENT,
            'reference' => $reference,
            'description' => $description ?: __('Company payment received'),
            'amount' => -round($amount, 2),
            'currency' => $hotel->currency ?? null,
            'posted_by' => $user?->id ?? auth()->id(),
            'posted_at' => now(),
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function workspace(Hotel $hotel): array
    {
        $companies = HotelCompany::query()
            ->where('hotel_id', $hotel->id)
            ->orderBy('name')
            ->get();

        $balances = [];
        foreach ($companies as $company) {
            $balance = (float) HotelCityLedgerEntry::query()
                ->where('hotel_id', $hotel->id)
                ->where('hotel_company_id', $company->id)
                ->sum('amount');

            $balances[] = [
                'company' => $company,
                'balance' => round($balance, 2),
                'has_balance' => abs($balance) > 0.009,
            ];
        }

        usort($balances, fn ($a, $b) => $b['balance'] <=> $a['balance']);

        $recent = HotelCityLedgerEntry::query()
            ->where('hotel_id', $hotel->id)
            ->with(['company', 'reservation', 'poster'])
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        $totalAr = round(collect($balances)->sum('balance'), 2);

        return [
            'balances' => $balances,
            'recent' => $recent,
            'total_ar' => $totalAr,
            'companies' => $companies,
        ];
    }

    /** @return Collection<int, HotelCityLedgerEntry> */
    public function entriesForCompany(Hotel $hotel, HotelCompany $company, int $limit = 100): Collection
    {
        return HotelCityLedgerEntry::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_company_id', $company->id)
            ->with(['reservation', 'poster'])
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function companyBalance(Hotel $hotel, HotelCompany $company): float
    {
        return round((float) HotelCityLedgerEntry::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_company_id', $company->id)
            ->sum('amount'), 2);
    }
}
