<?php

namespace App\Services;

use App\Support\TranslatesHotelPmsUi;
use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelRateInventory;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HotelPickupReportService
{
    use TranslatesHotelPmsUi;

    public function __construct(
        private HotelAnalyticsFoundation $analytics,
    ) {}

    /** @return array<string, mixed> */
    public function uiConfig(): array
    {
        return $this->translateHotelPmsUi(config('hotel_analytics.pickup_report', []));
    }

    /** @return array<string, mixed> */
    public function filtersFromRequest(Request $request): array
    {
        $ui = $this->uiConfig();
        $modes = array_keys($ui['modes'] ?? ['by_date' => 'Pick Up By Date']);
        $mode = $request->input('mode', $ui['default_mode'] ?? 'by_date');

        if (! in_array($mode, $modes, true)) {
            $mode = $ui['default_mode'] ?? 'by_date';
        }

        $reportTypes = array_keys($ui['report_types'] ?? ['date_wise' => 'Date Wise']);
        $reportType = $request->input('report_type', $ui['default_report_type'] ?? 'date_wise');

        if (! in_array($reportType, $reportTypes, true)) {
            $reportType = $ui['default_report_type'] ?? 'date_wise';
        }

        $pickupDate = $request->input('pickup_date', now()->format('Y-m-d'));
        $pickupFrom = $request->input('pickup_from', now()->subDays(10)->format('Y-m-d'));
        $pickupTo = $request->input('pickup_to', now()->format('Y-m-d'));
        $maxRangeDays = (int) ($ui['max_range_days'] ?? 90);

        if ($pickupFrom > $pickupTo) {
            [$pickupFrom, $pickupTo] = [$pickupTo, $pickupFrom];
        }

        $from = Carbon::parse($pickupFrom)->startOfDay();
        $to = Carbon::parse($pickupTo)->startOfDay();

        if ($from->diffInDays($to) > $maxRangeDays) {
            $pickupTo = $from->copy()->addDays($maxRangeDays)->format('Y-m-d');
        }

        return [
            'mode' => $mode,
            'report_type' => $reportType,
            'pickup_date' => $pickupDate,
            'pickup_from' => $pickupFrom,
            'pickup_to' => $pickupTo,
        ];
    }

    /** @return array<string, mixed> */
    public function report(Hotel $hotel, array $filters): array
    {
        $ui = $this->uiConfig();
        $totalRooms = $this->analytics->sellableRooms($hotel);
        $currency = $this->analytics->reportingCurrency($hotel);
        $barPlan = $this->analytics->barRatePlan($hotel);
        $rollingWindow = (int) ($ui['rolling_days'] ?? 7);

        [$pickupStart, $pickupEnd, $stayStart, $stayEnd] = $this->resolveWindows($filters, $ui);

        $reservations = $this->reservations($hotel, $pickupStart, $pickupEnd, $stayStart, $stayEnd);
        $inventory = $this->inventoryByDate($barPlan?->id, $stayStart, $stayEnd);
        $defaults = $barPlan ? $this->analytics->defaultRates($barPlan) : ['local' => 0.0, 'international' => 0.0];

        $rows = [];

        foreach (CarbonPeriod::create($stayStart, '1 day', $stayEnd) as $day) {
            $stayDate = Carbon::parse($day)->startOfDay();
            $dateKey = $stayDate->toDateString();
            $occupied = $this->occupiedRoomCount($reservations, $stayDate);
            $pickupStats = $this->pickupStatsForStayDate($reservations, $stayDate, $pickupStart, $pickupEnd);
            $baseRate = $this->analytics->displayBarRate($barPlan, $inventory->get($dateKey), $defaults);
            $occupancyPct = $totalRooms > 0 ? round(($occupied / $totalRooms) * 100, 1) : 0.0;

            $rows[] = [
                'stay_date' => $dateKey,
                'stay_date_label' => $stayDate->format('d M Y'),
                'total_rooms' => $totalRooms,
                'rooms_occupied' => $occupied,
                'occupancy_pct' => $occupancyPct,
                'occupancy_forecast' => $occupancyPct.'%',
                'pickup' => $pickupStats['pickup'],
                'revenue' => $this->formatMoney($pickupStats['revenue']),
                'revenue_raw' => $pickupStats['revenue'],
                'avg_revenue' => $this->formatMoney($pickupStats['avg_revenue']),
                'base_rate' => $this->formatRate($baseRate),
                'base_rate_raw' => $baseRate,
                'day_count' => 1,
            ];
        }

        if ($filters['report_type'] === 'week_wise') {
            $rows = $this->aggregateRows($rows, 'week');
        } elseif ($filters['report_type'] === 'month_wise') {
            $rows = $this->aggregateRows($rows, 'month');
        }

        $pickupNights = (int) collect($rows)->sum('pickup');
        $totalRevenue = (float) collect($rows)->sum('revenue_raw');
        $chart = $this->buildChartPayload($rows, $filters['report_type'], $rollingWindow);

        return [
            'rows' => array_map(function (array $row) {
                unset($row['revenue_raw'], $row['base_rate_raw'], $row['occupancy_pct'], $row['day_count']);

                return $row;
            }, $rows),
            'chart' => $chart,
            'summary' => [
                'room_nights_pickup' => $pickupNights,
                'total_revenue' => $this->formatMoney($totalRevenue),
                'total_revenue_raw' => round($totalRevenue, 2),
                'arr' => $this->formatMoney($pickupNights > 0 ? $totalRevenue / $pickupNights : 0),
                'avg_occupancy' => $chart['avg_occupancy'],
            ],
            'currency' => $currency,
            'rolling_label' => match ($filters['report_type']) {
                'week_wise' => '4-week avg',
                'month_wise' => '3-month avg',
                default => $rollingWindow.'-day avg',
            },
            'report_type' => $filters['report_type'],
            'mode' => $filters['mode'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildChartPayload(array $rows, string $reportType, int $rollingWindow): array
    {
        $labels = [];
        $fullLabels = [];
        $pickup = [];
        $occupancy = [];
        $revenue = [];
        $count = count($rows);

        foreach ($rows as $index => $row) {
            $fullLabels[] = (string) ($row['stay_date_label'] ?? $row['stay_date'] ?? '');
            $pickup[] = (int) ($row['pickup'] ?? 0);
            $occupancy[] = (float) ($row['occupancy_pct'] ?? 0);
            $revenue[] = round((float) ($row['revenue_raw'] ?? 0), 2);

            if ($reportType !== 'date_wise' || $count <= 16) {
                $labels[] = $reportType === 'date_wise'
                    ? Carbon::parse((string) $row['stay_date'])->format('d M')
                    : (string) ($row['stay_date_label'] ?? '');
            } else {
                $day = Carbon::parse((string) $row['stay_date']);
                $step = $count > 60 ? 7 : ($count > 31 ? 3 : 2);
                $showTick = $index === 0
                    || $index === $count - 1
                    || $index % $step === 0
                    || $day->isMonday();
                $labels[] = $showTick ? $day->format('d M') : '';
            }
        }

        $window = match ($reportType) {
            'week_wise' => 4,
            'month_wise' => 3,
            default => max(1, $rollingWindow),
        };

        return [
            'labels' => $labels,
            'full_labels' => $fullLabels,
            'pickup' => $pickup,
            'pickup_rolling' => $this->rollingAverage($pickup, $window),
            'occupancy' => $occupancy,
            'revenue' => $revenue,
            'avg_occupancy' => $occupancy === [] ? 0.0 : round(array_sum($occupancy) / count($occupancy), 1),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon} */
    private function resolveWindows(array $filters, array $ui): array
    {
        $forwardDays = (int) ($ui['forward_days'] ?? 30);

        if ($filters['mode'] === 'by_range') {
            $pickupStart = Carbon::parse($filters['pickup_from'])->startOfDay();
            $pickupEnd = Carbon::parse($filters['pickup_to'])->endOfDay();

            return [$pickupStart, $pickupEnd, $pickupStart->copy(), $pickupEnd->copy()->startOfDay()];
        }

        $pickupDate = Carbon::parse($filters['pickup_date'])->startOfDay();
        $stayEnd = $pickupDate->copy()->addDays($forwardDays - 1);

        return [$pickupDate, $pickupDate->copy()->endOfDay(), $pickupDate->copy(), $stayEnd];
    }

    /** @return array{pickup: int, revenue: float, avg_revenue: float} */
    private function pickupStatsForStayDate(Collection $reservations, Carbon $stayDate, Carbon $pickupStart, Carbon $pickupEnd): array
    {
        $pickup = 0;
        $revenue = 0.0;

        foreach ($reservations as $reservation) {
            if ($reservation->isCancelled()) {
                continue;
            }

            if (! $this->createdInWindow($reservation, $pickupStart, $pickupEnd)) {
                continue;
            }

            if (! $this->coversStayDate($reservation, $stayDate)) {
                continue;
            }

            $rooms = $reservation->analyticsRoomCount();
            if ($rooms < 1) {
                continue;
            }

            $pickup += $rooms;
            $revenue += $this->revenueForStayNight($reservation);
        }

        return [
            'pickup' => $pickup,
            'revenue' => $revenue,
            'avg_revenue' => $pickup > 0 ? $revenue / $pickup : 0.0,
        ];
    }

    private function revenueForStayNight(CmReservation $reservation): float
    {
        $nights = max(1, (int) ($reservation->roomNightCount() ?? 1));

        return $reservation->roomAmountAfterTax() / $nights;
    }

    private function createdInWindow(CmReservation $reservation, Carbon $from, Carbon $to): bool
    {
        if ($reservation->created_at === null) {
            return false;
        }

        $created = Carbon::parse($reservation->created_at);

        return $created->gte($from) && $created->lte($to);
    }

    private function coversStayDate(CmReservation $reservation, Carbon $stayDate): bool
    {
        if ($reservation->checkin === null || $reservation->checkout === null) {
            return false;
        }

        $checkin = Carbon::parse($reservation->checkin)->startOfDay();
        $checkout = Carbon::parse($reservation->checkout)->startOfDay();

        return $checkin->lte($stayDate) && $checkout->gt($stayDate);
    }

    /** @param  Collection<int, CmReservation>  $reservations */
    private function occupiedRoomCount(Collection $reservations, Carbon $date): int
    {
        $total = 0;

        foreach ($reservations as $reservation) {
            if ($reservation->isCancelled()) {
                continue;
            }

            if ($this->coversStayDate($reservation, $date)) {
                $total += $reservation->analyticsRoomCount();
            }
        }

        return $total;
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function aggregateRows(array $rows, string $period): array
    {
        return collect($rows)
            ->groupBy(function (array $row) use ($period) {
                $date = Carbon::parse($row['stay_date']);

                return $period === 'week'
                    ? $date->copy()->startOfWeek()->format('Y-m-d')
                    : $date->format('Y-m');
            })
            ->map(function (Collection $group, string $key) use ($period) {
                $first = Carbon::parse($group->first()['stay_date']);
                $label = $period === 'week'
                    ? $first->copy()->startOfWeek()->format('d M').' - '.$first->copy()->endOfWeek()->format('d M Y')
                    : $first->format('M Y');

                $pickup = (int) $group->sum('pickup');
                $revenue = (float) $group->sum('revenue_raw');
                $occupiedNights = (int) $group->sum('rooms_occupied');
                $totalRooms = (int) ($group->first()['total_rooms'] ?? 0);
                $dayCount = max(1, (int) $group->sum('day_count'));
                $capacity = max(1, $totalRooms * $dayCount);
                $occupancyPct = round(($occupiedNights / $capacity) * 100, 1);
                $avgBase = (float) $group->avg('base_rate_raw');

                return [
                    'stay_date' => $key,
                    'stay_date_label' => $label,
                    'total_rooms' => $totalRooms,
                    'rooms_occupied' => (int) round($occupiedNights / $dayCount),
                    'occupancy_pct' => $occupancyPct,
                    'occupancy_forecast' => $occupancyPct.'%',
                    'pickup' => $pickup,
                    'revenue' => $this->formatMoney($revenue),
                    'revenue_raw' => $revenue,
                    'avg_revenue' => $this->formatMoney($pickup > 0 ? $revenue / $pickup : 0),
                    'base_rate' => $this->formatRate($avgBase),
                    'base_rate_raw' => $avgBase,
                    'day_count' => $dayCount,
                ];
            })
            ->values()
            ->all();
    }

    /** @return Collection<int, CmReservation> */
    private function reservations(Hotel $hotel, Carbon $pickupStart, Carbon $pickupEnd, Carbon $stayStart, Carbon $stayEnd): Collection
    {
        $loadFrom = $pickupStart->copy()->min($stayStart->copy());
        $loadTo = $pickupEnd->copy()->max($stayEnd->copy());

        return $this->analytics
            ->scopeStayOrCreatedInWindow(
                $this->analytics->scopeHotelReservations(CmReservation::query(), $hotel),
                $loadFrom,
                $loadTo
            )
            ->get();
    }

    /**
     * @return Collection<string, HotelRateInventory>
     */
    private function inventoryByDate(?int $planId, Carbon $from, Carbon $to): Collection
    {
        if (! $planId) {
            return collect();
        }

        return HotelRateInventory::query()
            ->where('hotel_rate_plan_id', $planId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->keyBy(fn (HotelRateInventory $row) => Carbon::parse($row->date)->toDateString());
    }

    /**
     * @param  list<int|float>  $values
     * @return list<float>
     */
    private function rollingAverage(array $values, int $window): array
    {
        $window = max(1, $window);
        $out = [];

        for ($i = 0, $n = count($values); $i < $n; $i++) {
            $start = max(0, $i - $window + 1);
            $slice = array_slice($values, $start, $i - $start + 1);
            $out[] = $slice === [] ? 0.0 : round(array_sum($slice) / count($slice), 2);
        }

        return $out;
    }

    private function formatMoney(float $amount): string
    {
        return number_format($amount, $amount == floor($amount) ? 0 : 1);
    }

    private function formatRate(float $amount): string
    {
        return number_format($amount, 1);
    }
}
