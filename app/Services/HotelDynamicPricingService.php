<?php

namespace App\Services;

use App\Support\TranslatesHotelPmsUi;
use App\Models\Hotel;
use App\Models\HotelRateInventory;
use App\Models\HotelRatePlan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HotelDynamicPricingService
{
    use TranslatesHotelPmsUi;

    public function __construct(
        private HotelAnalyticsFoundation $analytics,
    ) {}

    /** @return array<string, mixed> */
    public function uiConfig(): array
    {
        return $this->translateHotelPmsUi(config('hotel_analytics.dynamic_pricing', []));
    }

    /** @return array<string, mixed> */
    public function filtersFromRequest(Request $request): array
    {
        $ui = $this->uiConfig();
        $futureDays = (int) ($ui['default_future_days'] ?? 30);
        $maxFutureSpan = (int) ($ui['max_future_days'] ?? 90);

        $pastDate = $request->input('past_date', now()->format('Y-m-d'));
        $futureFrom = $request->input('future_from', now()->format('Y-m-d'));
        $futureTo = $request->input('future_to', now()->addDays($futureDays)->format('Y-m-d'));

        if ($futureFrom > $futureTo) {
            [$futureFrom, $futureTo] = [$futureTo, $futureFrom];
        }

        $from = Carbon::parse($futureFrom)->startOfDay();
        $to = Carbon::parse($futureTo)->startOfDay();

        if ($from->diffInDays($to) > $maxFutureSpan) {
            $futureTo = $from->copy()->addDays($maxFutureSpan)->format('Y-m-d');
        }

        return [
            'past_date' => $pastDate,
            'future_from' => $futureFrom,
            'future_to' => $futureTo,
        ];
    }

    /** @return array<string, mixed> */
    public function report(Hotel $hotel, array $filters): array
    {
        $ui = $this->uiConfig();
        $plan = $this->analytics->barRatePlan($hotel);
        $pastDays = (int) ($ui['past_days'] ?? 10);
        $overrideMonths = (int) ($ui['override_months'] ?? 13);
        $rollingWindow = (int) ($ui['rolling_days'] ?? 7);

        $pastEnd = Carbon::parse($filters['past_date'])->startOfDay();
        $pastStart = $pastEnd->copy()->subDays($pastDays - 1);
        $futureStart = Carbon::parse($filters['future_from'])->startOfDay();
        $futureEnd = Carbon::parse($filters['future_to'])->startOfDay();

        $pastInventory = $this->inventoryByDate($plan, $pastStart, $pastEnd);
        $futureInventory = $this->inventoryByDate($plan, $futureStart, $futureEnd);

        $past = $this->rateSeries($plan, $pastStart, $pastEnd, $pastInventory, $rollingWindow, true);
        $future = $this->rateSeries($plan, $futureStart, $futureEnd, $futureInventory, $rollingWindow, true);
        $override = $this->overrideMonthlySeries($plan, $overrideMonths);

        return [
            'past' => $past,
            'future' => $future,
            'override' => $override,
            'has_rate_plan' => $plan !== null,
            'rate_plan_name' => $plan?->name,
            'bar_label' => 'BAR',
            'currency' => $this->analytics->reportingCurrency($hotel),
            'rolling_label' => $rollingWindow.'-day avg',
            'past_days' => $pastDays,
        ];
    }

    /**
     * @return Collection<string, HotelRateInventory>
     */
    private function inventoryByDate(?HotelRatePlan $plan, Carbon $from, Carbon $to): Collection
    {
        if ($plan === null) {
            return collect();
        }

        return HotelRateInventory::query()
            ->where('hotel_rate_plan_id', $plan->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->keyBy(fn (HotelRateInventory $row) => Carbon::parse($row->date)->toDateString());
    }

    /**
     * @param  Collection<string, HotelRateInventory>  $inventory
     * @return array<string, mixed>
     */
    private function rateSeries(
        ?HotelRatePlan $plan,
        Carbon $from,
        Carbon $to,
        Collection $inventory,
        int $rollingWindow,
        bool $sparseLabels,
    ): array {
        $labels = [];
        $fullLabels = [];
        $values = [];
        $overrides = [];
        $days = [];

        foreach (CarbonPeriod::create($from, '1 day', $to) as $day) {
            $days[] = Carbon::parse($day)->startOfDay();
        }

        $periodCount = count($days);
        $defaults = $plan ? $this->analytics->defaultRates($plan) : ['local' => 0, 'international' => 0];

        foreach ($days as $index => $day) {
            $dateKey = $day->toDateString();
            $row = $inventory->get($dateKey);
            $rate = $this->analytics->displayBarRate($plan, $row, $defaults);
            $isOverride = $row !== null;

            $fullLabels[] = $day->format('d M Y');
            $values[] = round($rate, 2);
            $overrides[] = $isOverride;

            if (! $sparseLabels || $periodCount <= 16) {
                $labels[] = $day->format('d M');
            } else {
                $step = $periodCount > 60 ? 7 : ($periodCount > 31 ? 3 : 2);
                $showTick = $index === 0
                    || $index === $periodCount - 1
                    || $index % $step === 0
                    || $day->isMonday();
                $labels[] = $showTick ? $day->format('d M') : '';
            }
        }

        $rolling = $this->rollingAverage($values, $rollingWindow);
        $numericValues = array_values(array_filter($values, fn ($value) => $value > 0));
        $avg = $numericValues !== [] ? round(array_sum($numericValues) / count($numericValues), 2) : 0.0;
        $minRate = $numericValues !== [] ? min($numericValues) : 0.0;
        $maxRate = $numericValues !== [] ? max($numericValues) : 0.0;
        $padding = max(1.0, ($maxRate - $minRate) * 0.1);
        $yMin = max(0, floor(($minRate - $padding) * 10) / 10);
        $yMax = ceil(($maxRate + $padding) * 10) / 10;

        if ($yMax <= $yMin) {
            $yMax = $yMin + 10;
        }

        $overrideCount = count(array_filter($overrides));

        return [
            'labels' => $labels,
            'full_labels' => $fullLabels,
            'values' => $values,
            'rolling' => $rolling,
            'overrides' => $overrides,
            'y_min' => $yMin,
            'y_max' => $yMax,
            'avg_rate' => $avg,
            'override_count' => $overrideCount,
            'day_count' => $periodCount,
        ];
    }

    /** @return array<string, mixed> */
    private function overrideMonthlySeries(?HotelRatePlan $plan, int $months): array
    {
        $labels = [];
        $values = [];
        $totals = [];
        $overrideDaysList = [];
        $anchor = now()->startOfMonth();
        $rangeStart = $anchor->copy()->subMonths($months - 1)->startOfMonth();
        $rangeEnd = now()->copy()->startOfDay();
        $inventory = $this->inventoryByDate($plan, $rangeStart, $rangeEnd);

        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $month = $anchor->copy()->subMonths($offset);
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();
            $clipEnd = $monthEnd->gt($rangeEnd) ? $rangeEnd->copy() : $monthEnd->copy()->startOfDay();

            if ($clipEnd->lt($monthStart)) {
                $labels[] = $month->format('M Y');
                $values[] = 0.0;
                $totals[] = 0;
                $overrideDaysList[] = 0;

                continue;
            }

            $totalDays = 0;
            $overrideDays = 0;

            foreach (CarbonPeriod::create($monthStart, '1 day', $clipEnd) as $day) {
                $dateKey = Carbon::parse($day)->toDateString();
                $totalDays++;

                if ($inventory->has($dateKey)) {
                    $overrideDays++;
                }
            }

            $labels[] = $month->format('M Y');
            $values[] = $totalDays > 0 ? round(($overrideDays / $totalDays) * 100, 1) : 0.0;
            $totals[] = $totalDays;
            $overrideDaysList[] = $overrideDays;
        }

        return [
            'labels' => $labels,
            'full_labels' => $labels,
            'values' => $values,
            'totals' => $totals,
            'override_days' => $overrideDaysList,
            'y_max' => 100,
        ];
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
            $positive = array_values(array_filter($slice, fn ($value) => (float) $value > 0));
            $out[] = $positive === []
                ? 0.0
                : round(array_sum($positive) / count($positive), 2);
        }

        return $out;
    }
}
