<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelRateInventory;
use App\Models\HotelRatePlan;
use App\Models\HotelRoom;
use App\Models\HotelRoomUnit;
use App\Services\ChannelManager\ChannelManagerCodeResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared analytics data helpers so Performance / Trend / Daily / Pickup / Dynamic Pricing
 * read the same hotel, capacity, BAR, and reservation scopes.
 */
class HotelAnalyticsFoundation
{
    public function __construct(
        private ChannelManagerCodeResolver $codes,
        private RateInventoryService $rates,
    ) {}

    public function hotelCode(Hotel $hotel): string
    {
        return $this->codes->hotelCode($hotel);
    }

    public function reportingCurrency(Hotel $hotel): string
    {
        return strtoupper((string) ($hotel->currency ?: 'USD'));
    }

    /** @param  Builder<\App\Models\CmReservation>  $query */
    public function scopeHotelReservations(Builder $query, Hotel $hotel): Builder
    {
        $hotelCode = $this->hotelCode($hotel);

        return $query->where(function (Builder $scoped) use ($hotel, $hotelCode) {
            $scoped->where('hotel_id', $hotel->id)
                ->orWhere(function (Builder $legacy) use ($hotelCode) {
                    $legacy->whereNull('hotel_id')->where('hotel_code', $hotelCode);
                });
        })->where(function (Builder $demo) {
            $demo->whereNull('booking_id')
                ->orWhere('booking_id', 'not like', StayViewService::SAMPLE_BOOKING_PREFIX.'%');
        });
    }

    /**
     * Limit to stays that can touch [from, to] (checkout after from, checkin on/before to).
     *
     * @param  Builder<\App\Models\CmReservation>  $query
     */
    public function scopeStayOverlap(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->whereDate('checkout', '>', $from->toDateString())
            ->whereDate('checkin', '<=', $to->toDateString());
    }

    /**
     * Stay overlap OR created_at in window (booking-date cohorts / cancellations).
     *
     * @param  Builder<\App\Models\CmReservation>  $query
     */
    public function scopeStayOrCreatedInWindow(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query->where(function (Builder $window) use ($from, $to) {
            $window->where(function (Builder $stay) use ($from, $to) {
                $stay->whereDate('checkout', '>', $from->toDateString())
                    ->whereDate('checkin', '<=', $to->toDateString());
            })->orWhere(function (Builder $created) use ($from, $to) {
                $created->whereNotNull('created_at')
                    ->where('created_at', '>=', $from->copy()->startOfDay())
                    ->where('created_at', '<=', $to->copy()->endOfDay());
            });
        });
    }

    public function sellableRooms(Hotel $hotel): int
    {
        $unitCount = HotelRoomUnit::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('status', [
                HotelRoomUnit::STATUS_INACTIVE,
                HotelRoomUnit::STATUS_MAINTENANCE,
            ])
            ->whereHas('roomType', fn (Builder $query) => $query->where('is_enabled', true))
            ->count();

        if ($unitCount > 0) {
            return $unitCount;
        }

        $rooms = HotelRoom::query()
            ->where('hotel_id', $hotel->id)
            ->where('is_enabled', true)
            ->get();

        $total = (int) $rooms->sum(fn (HotelRoom $room) => max(0, (int) $room->room_count));

        return max(1, $total);
    }

    public function barRatePlan(Hotel $hotel): ?HotelRatePlan
    {
        return $this->rates->barRatePlan($hotel);
    }

    /**
     * @param  array{local: ?float, international: ?float}|null  $defaults
     */
    public function displayBarRate(?HotelRatePlan $plan, ?HotelRateInventory $row = null, ?array $defaults = null): float
    {
        if ($plan === null) {
            return 0.0;
        }

        $defaults ??= $this->rates->defaultRates($plan);
        $pair = [
            'local' => $row?->local_rate !== null ? (float) $row->local_rate : $defaults['local'],
            'international' => $row?->international_rate !== null
                ? (float) $row->international_rate
                : $defaults['international'],
        ];

        return $this->rates->pickRate($pair, $plan, 'auto');
    }

    public function defaultRates(HotelRatePlan $plan): array
    {
        return $this->rates->defaultRates($plan);
    }

    public function rates(): RateInventoryService
    {
        return $this->rates;
    }
}
