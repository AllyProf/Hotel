<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Models\PlatformDemoLead;
use App\Models\Plan;
use Illuminate\Support\Collection;

class PlatformInsightsService
{
    /** @return list<array<string, mixed>> */
    public function usageRows(): array
    {
        $hotels = Hotel::query()
            ->with('plan')
            ->withCount(['rooms', 'users', 'branches'])
            ->orderBy('name')
            ->get();

        $reservationCounts = CmReservation::query()
            ->selectRaw('hotel_code, count(*) as total')
            ->groupBy('hotel_code')
            ->pluck('total', 'hotel_code');

        return $hotels->map(function (Hotel $hotel) use ($reservationCounts) {
            $plan = $hotel->plan;
            $rooms = (int) $hotel->rooms_count;
            $users = (int) $hotel->users_count;
            $maxRooms = (int) ($plan?->max_rooms ?? 0);
            $maxUsers = (int) ($plan?->max_users ?? 0);

            return [
                'hotel' => $hotel,
                'rooms' => $rooms,
                'users' => $users,
                'branches' => (int) $hotel->branches_count,
                'max_rooms' => $maxRooms,
                'max_users' => $maxUsers,
                'rooms_pct' => $maxRooms > 0 ? min(100, (int) round(($rooms / $maxRooms) * 100)) : null,
                'users_pct' => $maxUsers > 0 ? min(100, (int) round(($users / $maxUsers) * 100)) : null,
                'reservations' => (int) ($reservationCounts[$hotel->slug] ?? $reservationCounts[$hotel->name] ?? 0),
                'last_activity' => $hotel->updated_at,
            ];
        })->all();
    }

    /** @return array<string, mixed> */
    public function reportSummary(): array
    {
        $hotels = Hotel::query()->count();
        $active = Hotel::query()->where('status', Hotel::STATUS_ACTIVE)->count();
        $leads = PlatformDemoLead::query()->count();
        $convertedLeads = PlatformDemoLead::query()->where('status', PlatformDemoLead::STATUS_CONVERTED)->count();

        $invoiceAgg = HotelSaasInvoice::query()
            ->selectRaw('status, count(*) as cnt, coalesce(sum(total),0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $byPlan = Hotel::query()
            ->selectRaw('plan_id, count(*) as cnt')
            ->groupBy('plan_id')
            ->pluck('cnt', 'plan_id');

        $plans = Plan::query()->orderBy('sort_order')->get()->map(function (Plan $plan) use ($byPlan) {
            $count = (int) ($byPlan[$plan->id] ?? 0);

            return [
                'plan' => $plan,
                'hotels' => $count,
                'mrr' => (float) $plan->price * $count,
            ];
        });

        return [
            'hotels' => $hotels,
            'active_hotels' => $active,
            'inactive_hotels' => max(0, $hotels - $active),
            'leads' => $leads,
            'converted_leads' => $convertedLeads,
            'invoice_paid' => (float) ($invoiceAgg['paid']->amount ?? 0),
            'invoice_due' => (float) ($invoiceAgg['due']->amount ?? 0),
            'invoice_overdue' => (float) ($invoiceAgg['overdue']->amount ?? 0),
            'plans' => $plans,
            'new_hotels_30d' => Hotel::query()->where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function regionalRows(): Collection
    {
        $groups = Hotel::query()
            ->get(['id', 'country', 'city'])
            ->groupBy(fn (Hotel $h) => trim((string) $h->country) !== '' ? trim((string) $h->country) : 'Unknown');

        return $groups->map(function (Collection $hotels, string $region) {
            $ids = $hotels->pluck('id');

            return [
                'region' => $region,
                'hotels' => $hotels->count(),
                'cities' => $hotels->pluck('city')->filter()->unique()->count(),
                'open_billing' => (float) HotelSaasInvoice::query()
                    ->whereIn('hotel_id', $ids)
                    ->whereIn('status', ['due', 'overdue'])
                    ->sum('total'),
                'sample_cities' => $hotels->pluck('city')->filter()->unique()->sort()->take(5)->values()->all(),
            ];
        })->sortByDesc('hotels')->values();
    }

    /** @return array{stages: list<array<string, mixed>>, stuck: Collection<int, array<string, mixed>>} */
    public function funnel(): array
    {
        $bookingCodes = CmReservation::query()->distinct()->pluck('hotel_code');

        $leads = PlatformDemoLead::query()->count();
        $accounts = Hotel::query()->count();
        $withPlan = Hotel::query()->whereNotNull('plan_id')->count();
        $withRooms = Hotel::query()->whereHas('rooms')->count();
        $withBookings = Hotel::query()
            ->where(function ($q) use ($bookingCodes) {
                $q->whereIn('slug', $bookingCodes)->orWhereIn('name', $bookingCodes);
            })
            ->count();

        $stages = [
            ['key' => 'leads', 'label' => 'Demo leads', 'count' => $leads],
            ['key' => 'accounts', 'label' => 'Hotel accounts', 'count' => $accounts],
            ['key' => 'plan', 'label' => 'Plan assigned', 'count' => $withPlan],
            ['key' => 'rooms', 'label' => 'Rooms configured', 'count' => $withRooms],
            ['key' => 'bookings', 'label' => 'First booking activity', 'count' => $withBookings],
        ];

        foreach ($stages as $i => $stage) {
            $prev = $i === 0 ? max(1, $stage['count']) : max(1, $stages[$i - 1]['count']);
            $stages[$i]['conversion_from_prev'] = $i === 0
                ? 100.0
                : round(($stage['count'] / $prev) * 100, 1);
        }

        $stuck = Hotel::query()
            ->with('plan')
            ->withCount('rooms')
            ->orderByDesc('created_at')
            ->limit(40)
            ->get()
            ->map(function (Hotel $hotel) use ($bookingCodes) {
                $stage = 'account';
                if ($hotel->plan_id) {
                    $stage = 'plan';
                }
                if ((int) $hotel->rooms_count > 0) {
                    $stage = 'rooms';
                }
                if ($bookingCodes->contains($hotel->slug) || $bookingCodes->contains($hotel->name)) {
                    $stage = 'bookings';
                }

                return ['hotel' => $hotel, 'stage' => $stage];
            })
            ->filter(fn ($row) => $row['stage'] !== 'bookings')
            ->values();

        return compact('stages', 'stuck');
    }
}
