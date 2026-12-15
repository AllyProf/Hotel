<?php

namespace App\Services;

use App\Support\TranslatesHotelPmsUi;
use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelRatePlan;
use App\Models\HotelRoom;
use App\Models\HotelRoomInventory;
use App\Models\HotelSetting;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingEngineService
{
    use TranslatesHotelPmsUi;

    public function __construct(
        private HotelIntegrationService $integrations,
        private HotelSettingsService $settingsService,
        private HotelAmenityService $amenities,
        private RateInventoryService $rates,
    ) {}

    /** @return array<string, mixed> */
    public function uiConfig(): array
    {
        return $this->translateHotelPmsUi(config('hotel_booking_engine', []));
    }

    public function ensureSettings(Hotel $hotel): HotelSetting
    {
        return $this->integrations->ensureSettings($hotel);
    }

    /** @return array<string, mixed> */
    public function liveLinkData(Hotel $hotel): array
    {
        $settings = $this->ensureSettings($hotel);

        return $this->integrations->bookingEngineForDisplay($hotel, $settings);
    }

    /** @return array{hotel: Hotel, settings: HotelSetting, booking_engine: array<string, mixed>} */
    public function resolvePublicHotel(string $slug): ?array
    {
        $slug = Str::slug($slug);

        if ($slug === '') {
            return null;
        }

        $settings = HotelSetting::query()
            ->where('integrations->booking_engine->public_slug', $slug)
            ->first();

        $hotel = $settings
            ? Hotel::query()
                ->with(['plan', 'rooms.photos', 'rooms.ratePlans', 'rooms.units', 'settings'])
                ->find($settings->hotel_id)
            : null;

        if (! $hotel) {
            $hotel = Hotel::query()
                ->where('slug', $slug)
                ->with(['plan', 'rooms.photos', 'rooms.ratePlans', 'rooms.units', 'settings'])
                ->first();

            if ($hotel) {
                $settings = $this->ensureSettings($hotel);
            }
        }

        if (! $hotel || ! $settings) {
            return null;
        }

        $bookingEngine = $this->integrations->bookingEngineForDisplay($hotel, $settings);

        if (! ($bookingEngine['enabled'] ?? false)) {
            return null;
        }

        if (($bookingEngine['public_slug'] ?? '') !== $slug) {
            return null;
        }

        if (! $hotel->hasFeature('booking_engine_website')) {
            return null;
        }

        return [
            'hotel' => $hotel,
            'settings' => $settings,
            'booking_engine' => $bookingEngine,
        ];
    }

    /**
     * Enable direct booking and set a public slug for local testing.
     *
     * @return array{slug: string, url: string, rooms: int, rate_plans: int}
     */
    public function configureForTesting(Hotel $hotel): array
    {
        $settings = $this->ensureSettings($hotel);
        $slug = Str::slug($hotel->slug ?: $hotel->name ?: ('hotel-'.$hotel->id));

        $integrations = is_array($settings->integrations) ? $settings->integrations : [];
        $current = array_merge(
            $this->integrations->defaultBookingEngine($hotel),
            $integrations['booking_engine'] ?? []
        );

        $current['enabled'] = true;
        $current['public_slug'] = $slug;
        $integrations['booking_engine'] = $current;
        $settings->update(['integrations' => $integrations]);

        $be = is_array($settings->be) ? $settings->be : [];
        if (! isset($be['default_occupancy'])) {
            $be = array_merge($this->settingsService->defaultBe(), $be);
            $settings->update(['be' => $be]);
        }

        $rooms = HotelRoom::query()->where('hotel_id', $hotel->id)->get();
        foreach ($rooms as $room) {
            if (! $room->is_enabled) {
                $room->update(['is_enabled' => true]);
            }

            $plans = HotelRatePlan::query()->where('hotel_room_id', $room->id)->get();
            if ($plans->isEmpty()) {
                HotelRatePlan::query()->create([
                    'hotel_id' => $hotel->id,
                    'hotel_room_id' => $room->id,
                    'code' => 'BAR',
                    'occupancy' => max(2, (int) $room->max_occupancy ?: 2),
                    'meal_plan' => 'EP',
                    'base_rate' => 100000,
                    'local_base_rate' => 100000,
                    'local_currency' => $hotel->currency ?: 'TZS',
                    'international_currency' => $hotel->currency ?: 'USD',
                    'pricing_mode' => HotelRatePlan::PRICING_BOTH,
                    'be_ratio' => 0.85,
                    'description' => 'Best available rate',
                ]);
            } else {
                foreach ($plans as $plan) {
                    if ((float) $plan->base_rate <= 0 && (float) ($plan->local_base_rate ?? 0) <= 0) {
                        $plan->update([
                            'base_rate' => 100,
                            'local_base_rate' => 100000,
                        ]);
                    }
                }
            }
        }

        $planCount = HotelRatePlan::query()->where('hotel_id', $hotel->id)->count();

        return [
            'slug' => $slug,
            'url' => $this->integrations->directBookingUrl($current),
            'rooms' => $rooms->count(),
            'rate_plans' => $planCount,
        ];
    }

    /**
     * Guest-facing room cards with every bookable rate plan.
     *
     * @return list<array<string, mixed>>
     */
    public function roomOffers(Hotel $hotel, Carbon $checkin, Carbon $checkout, string $guestType = 'international'): array
    {
        $nights = max(1, $checkin->diffInDays($checkout));
        $guestType = $guestType === 'local' ? 'local' : 'international';
        $hotelCurrency = strtoupper($hotel->currency ?: 'USD');
        $be = is_array($hotel->settings?->be) ? $hotel->settings->be : [];
        $hideUnavailable = (bool) ($be['hide_unavailable_room'] ?? false);
        $amenityCatalog = $this->amenities->allForHotel($hotel);
        $mealPlans = collect(config('channel_manager_integration.overview.meal_plans', []))->keyBy('code');
        $offers = [];

        foreach ($hotel->rooms->where('is_enabled', true)->sortBy('rank') as $room) {
            $plans = $room->ratePlans->sortByDesc('is_master')->values();
            if ($plans->isEmpty()) {
                continue;
            }

            $unitCount = $room->relationLoaded('units') ? $room->units->count() : $room->units()->count();
            $capacity = max(1, (int) ($room->room_count ?: ($unitCount > 0 ? $unitCount : 1)));
            $available = $this->availableRoomsForStay($room, $checkin, $checkout, $capacity);

            if ($hideUnavailable && $available < 1) {
                continue;
            }

            $photos = $room->photos->sortBy('sort_order')->values();
            $markedPrimary = $photos->firstWhere('is_primary', true);
            $sharpest = $photos->sortByDesc(fn ($photo) => $photo->pixelCount())->first();
            // Use the marked primary unless another shot is clearly much sharper for web display.
            $primary = $markedPrimary;
            if ($sharpest && (! $markedPrimary || $sharpest->pixelCount() > max(1, $markedPrimary->pixelCount()) * 2)) {
                $primary = $sharpest;
            }
            $primary = $primary ?? $photos->first();
            $photoMeta = $photos->map(fn ($photo) => [
                'url' => $photo->url(),
                'width' => (int) ($photo->width ?? 0),
                'height' => (int) ($photo->height ?? 0),
                'bytes' => (int) ($photo->bytes ?? 0),
                'is_primary' => (bool) $photo->is_primary,
            ])->filter(fn ($photo) => ($photo['url'] ?? '') !== '')->values()->all();
            $photoUrls = collect($photoMeta)->pluck('url')->all();

            $rates = [];
            foreach ($plans as $plan) {
                // Use Update Rates inventory across stay nights (fallback to opposite guest type)
                $base = $this->rates->averageEffectiveRate($plan, $checkin, $checkout, $guestType);
                if ($base <= 0) {
                    $fallbackType = $guestType === 'local' ? 'international' : 'local';
                    $base = $this->rates->averageEffectiveRate($plan, $checkin, $checkout, $fallbackType);
                }
                if ($base <= 0) {
                    $base = (float) $plan->rateForGuestType($guestType);
                }
                if ($base <= 0) {
                    continue;
                }

                $ratio = (float) ($plan->be_ratio ?? 1);
                if ($ratio <= 0) {
                    $ratio = 1;
                }

                $daily = round($base * $ratio, 2);
                $currency = $guestType === 'local'
                    ? strtoupper($plan->local_currency ?: $hotelCurrency)
                    : strtoupper($plan->international_currency ?: $hotelCurrency);
                $code = strtoupper((string) ($plan->meal_plan ?? ''));
                $planMeta = $mealPlans->get($code);

                $rates[] = [
                    'rate_plan_id' => $plan->id,
                    'code' => $plan->code,
                    'name' => $plan->description ?: ($planMeta['name'] ?? $planMeta['label'] ?? ($code !== '' ? $code : $plan->code)),
                    'description' => $plan->description ?: '',
                    'meal_plan' => $code,
                    'meal_plan_label' => $planMeta['name'] ?? $planMeta['label'] ?? ($code !== '' ? $code : 'Room only'),
                    'policy' => $plan->policy ?: '',
                    'currency' => $currency,
                    'daily_rate' => $daily,
                    'nights' => $nights,
                    'total' => round($daily * $nights, 2),
                    'extra_adult' => (float) ($plan->extra_adult ?? 0),
                    'extra_child' => (float) ($plan->extra_child ?? 0),
                    'amenities' => $this->amenityItems($plan->amenities ?? [], $amenityCatalog, 3),
                    'is_master' => (bool) $plan->is_master,
                ];
            }

            if ($rates === []) {
                continue;
            }

            $offers[] = [
                'room_id' => $room->id,
                'rate_plan_id' => $rates[0]['rate_plan_id'],
                'name' => $room->display_name ?: $room->name,
                'description' => $room->description ?: '',
                'meal_plan' => $rates[0]['meal_plan'],
                'max_occupancy' => (int) ($room->max_occupancy ?: $plans->first()?->occupancy ?: 2),
                'max_rooms' => max(1, $available > 0 ? min($capacity, $available) : $capacity),
                'available_rooms' => $available,
                'sold_out' => $available < 1,
                'photo_url' => $primary?->url(),
                'photo_urls' => $photoUrls,
                'photos' => $photoMeta,
                'currency' => $rates[0]['currency'],
                'daily_rate' => $rates[0]['daily_rate'],
                'nights' => $nights,
                'total' => $rates[0]['total'],
                'amenities' => $this->amenityItems($room->amenities ?? [], $amenityCatalog, 9),
                'rates' => $rates,
            ];
        }

        return $offers;
    }

    /**
     * @param  list<array<string, mixed>>  $offers
     * @return array<string, mixed>|null
     */
    public function findOffer(array $offers, int $roomId, int $ratePlanId): ?array
    {
        foreach ($offers as $offer) {
            if ((int) ($offer['room_id'] ?? 0) !== $roomId) {
                continue;
            }

            foreach ($offer['rates'] ?? [] as $rate) {
                if ((int) ($rate['rate_plan_id'] ?? 0) === $ratePlanId) {
                    return array_merge($offer, $rate);
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>|null  $keys
     * @param  array<string, array<string, mixed>>  $catalog
     * @return list<array{key: string, label: string, icon: string}>
     */
    private function amenityItems(?array $keys, array $catalog, int $limit): array
    {
        return collect($keys ?? [])
            ->filter(fn ($key) => is_string($key) && isset($catalog[$key]))
            ->take($limit)
            ->map(fn (string $key) => [
                'key' => $key,
                'label' => $catalog[$key]['label'] ?? $key,
                'icon' => $catalog[$key]['icon'] ?? 'fa fa-check',
            ])
            ->values()
            ->all();
    }

    private function availableRoomsForStay(HotelRoom $room, Carbon $checkin, Carbon $checkout, int $capacity): int
    {
        $nights = max(1, $checkin->diffInDays($checkout));
        $dates = [];
        for ($i = 0; $i < $nights; $i++) {
            $dates[] = $checkin->copy()->addDays($i)->format('Y-m-d');
        }

        $inventory = HotelRoomInventory::query()
            ->where('hotel_room_id', $room->id)
            ->whereIn('date', $dates)
            ->get()
            ->keyBy(fn (HotelRoomInventory $row) => $row->date->format('Y-m-d'));

        $min = $capacity;
        foreach ($dates as $date) {
            if (isset($inventory[$date])) {
                $min = min($min, (int) $inventory[$date]->available_count);
            }
        }

        return max(0, $min);
    }

    /**
     * Resolve a promo code for a stay. Never silently “succeeds” with a bad code —
     * callers should treat valid=false as a hard error when the guest entered a code.
     *
     * @return array{
     *   valid: bool,
     *   message: string,
     *   coupon: ?array<string, mixed>,
     *   subtotal: float,
     *   discount_amount: float,
     *   total: float
     * }
     */
    public function resolveCoupon(
        Hotel $hotel,
        string $code,
        Carbon $checkin,
        Carbon $checkout,
        float $subtotal,
        ?string $guestType = null,
        ?int $roomId = null,
        ?int $ratePlanId = null,
    ): array {
        $empty = [
            'valid' => false,
            'message' => '',
            'coupon' => null,
            'subtotal' => round($subtotal, 2),
            'discount_amount' => 0.0,
            'total' => round($subtotal, 2),
        ];

        $code = strtoupper(trim($code));
        if ($code === '') {
            return $empty;
        }

        $settings = $this->settingsService->ensureDefaults($hotel);
        $coupons = is_array($settings->be['coupons'] ?? null) ? $settings->be['coupons'] : [];
        $coupon = null;

        foreach ($coupons as $row) {
            if (is_array($row) && strtoupper((string) ($row['code'] ?? '')) === $code) {
                $coupon = $row;
                break;
            }
        }

        if ($coupon === null) {
            return array_merge($empty, ['message' => __('This promo code was not found.')]);
        }

        if (! ($coupon['active'] ?? true)) {
            return array_merge($empty, ['message' => __('This promo code is inactive.')]);
        }

        $nights = max(1, $checkin->diffInDays($checkout));
        $minStay = max(0, (int) ($coupon['min_stay'] ?? 0));
        if ($nights < $minStay) {
            return array_merge($empty, [
                'message' => __('This promo requires a minimum stay of :nights night(s).', ['nights' => $minStay]),
            ]);
        }

        $today = now()->startOfDay();
        $from = ! empty($coupon['valid_from']) ? Carbon::parse($coupon['valid_from'])->startOfDay() : null;
        $to = ! empty($coupon['valid_to']) ? Carbon::parse($coupon['valid_to'])->endOfDay() : null;

        // Booking date (today) must fall in the promo window when dates are set
        if ($from && $today->lt($from)) {
            return array_merge($empty, ['message' => __('This promo code is not valid yet.')]);
        }
        if ($to && $today->gt($to)) {
            return array_merge($empty, ['message' => __('This promo code has expired.')]);
        }

        // Check-in must also fall in the stay window when dates are set
        if ($from && $checkin->lt($from)) {
            return array_merge($empty, ['message' => __('This promo is not valid for the selected check-in date.')]);
        }
        if ($to && $checkin->gt($to)) {
            return array_merge($empty, ['message' => __('This promo is not valid for the selected check-in date.')]);
        }

        $allowedGuest = strtolower((string) ($coupon['guest_type'] ?? 'any'));
        if (in_array($allowedGuest, ['local', 'international'], true) && $guestType !== null && $guestType !== $allowedGuest) {
            return array_merge($empty, [
                'message' => $allowedGuest === 'local'
                    ? __('This promo is only valid for resident / local rates.')
                    : __('This promo is only valid for international rates.'),
            ]);
        }

        $allowedRooms = array_values(array_filter(array_map('intval', (array) ($coupon['hotel_room_ids'] ?? []))));
        if ($allowedRooms !== [] && $roomId !== null && ! in_array($roomId, $allowedRooms, true)) {
            return array_merge($empty, ['message' => __('This promo is not valid for the selected room.')]);
        }

        $allowedPlans = array_values(array_filter(array_map('intval', (array) ($coupon['hotel_rate_plan_ids'] ?? []))));
        if ($allowedPlans !== [] && $ratePlanId !== null && ! in_array($ratePlanId, $allowedPlans, true)) {
            return array_merge($empty, ['message' => __('This promo is not valid for the selected rate.')]);
        }

        $maxUses = max(0, (int) ($coupon['max_redemptions'] ?? 0));
        if ($maxUses > 0) {
            $used = $this->couponRedemptionCount($hotel, $code);
            if ($used >= $maxUses) {
                return array_merge($empty, ['message' => __('This promo code has reached its usage limit.')]);
            }
        }

        $discounted = $this->applyCouponDiscount($subtotal, $coupon);
        $discountAmount = max(0, round($subtotal - $discounted, 2));

        return [
            'valid' => true,
            'message' => __('Promo applied.'),
            'coupon' => $coupon,
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $discountAmount,
            'total' => $discounted,
        ];
    }

    /** @deprecated Use resolveCoupon(); kept for any legacy callers */
    public function validateCoupon(Hotel $hotel, string $code, Carbon $checkin, Carbon $checkout): ?array
    {
        $result = $this->resolveCoupon($hotel, $code, $checkin, $checkout, 0);

        return $result['valid'] ? $result['coupon'] : null;
    }

    public function applyCouponDiscount(float $total, array $coupon): float
    {
        $type = (string) ($coupon['discount_type'] ?? 'percent');
        $value = (float) ($coupon['discount_value'] ?? 0);

        if ($value <= 0) {
            return round($total, 2);
        }

        if ($type === 'fixed') {
            return max(0, round($total - $value, 2));
        }

        $percent = min(100, max(0, $value));

        return max(0, round($total * (1 - $percent / 100), 2));
    }

    public function couponRedemptionCount(Hotel $hotel, string $code): int
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return 0;
        }

        return CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->where('payload->booking_engine->coupon_code', $code)
            ->count();
    }

    /** @return list<array<string, mixed>> */
    public function coupons(Hotel $hotel): array
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $coupons = $settings->be['coupons'] ?? [];

        if (! is_array($coupons)) {
            return [];
        }

        return collect($coupons)
            ->filter(fn ($row) => is_array($row))
            ->map(function (array $row) use ($hotel) {
                $code = strtoupper((string) ($row['code'] ?? ''));
                $row['redemptions'] = $code !== '' ? $this->couponRedemptionCount($hotel, $code) : 0;
                $row['guest_type'] = $row['guest_type'] ?? 'any';
                $row['max_redemptions'] = (int) ($row['max_redemptions'] ?? 0);

                return $row;
            })
            ->sortBy(fn (array $row) => strtolower((string) ($row['code'] ?? '')))
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $data */
    public function storeCoupon(Hotel $hotel, array $data): void
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $be = is_array($settings->be) ? $settings->be : [];
        $coupons = is_array($be['coupons'] ?? null) ? $be['coupons'] : [];

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $this->assertUniqueCouponCode($coupons, $code, null);
        $normalized = $this->normalizeCouponInput($data, $code);

        $coupons[] = array_merge(['id' => (string) Str::uuid()], $normalized);

        $max = (int) ($this->uiConfig()['max_coupons'] ?? 50);
        if (count($coupons) > $max) {
            throw ValidationException::withMessages([
                'code' => __('You can add up to :max coupons.', ['max' => $max]),
            ]);
        }

        $be['coupons'] = $coupons;
        $settings->update(['be' => $be]);
    }

    /** @param  array<string, mixed>  $data */
    public function updateCoupon(Hotel $hotel, string $couponId, array $data): void
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $be = is_array($settings->be) ? $settings->be : [];
        $coupons = is_array($be['coupons'] ?? null) ? $be['coupons'] : [];

        $found = false;
        foreach ($coupons as $index => $coupon) {
            if (($coupon['id'] ?? '') !== $couponId) {
                continue;
            }

            $code = strtoupper(trim((string) ($data['code'] ?? $coupon['code'] ?? '')));
            $this->assertUniqueCouponCode($coupons, $code, $couponId);
            $coupons[$index] = array_merge($coupon, $this->normalizeCouponInput($data, $code, $coupon));
            $found = true;
            break;
        }

        if (! $found) {
            abort(404);
        }

        $be['coupons'] = $coupons;
        $settings->update(['be' => $be]);
    }

    public function deleteCoupon(Hotel $hotel, string $couponId): void
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $be = is_array($settings->be) ? $settings->be : [];
        $coupons = is_array($be['coupons'] ?? null) ? $be['coupons'] : [];

        $be['coupons'] = array_values(array_filter(
            $coupons,
            fn (array $coupon) => ($coupon['id'] ?? '') !== $couponId
        ));
        $settings->update(['be' => $be]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>
     */
    private function normalizeCouponInput(array $data, string $code, ?array $existing = null): array
    {
        $type = (string) ($data['discount_type'] ?? $existing['discount_type'] ?? 'percent');
        if (! in_array($type, ['percent', 'fixed'], true)) {
            $type = 'percent';
        }

        $value = (float) ($data['discount_value'] ?? $existing['discount_value'] ?? 0);
        if ($type === 'percent') {
            $value = min(100, max(0, $value));
        } else {
            $value = max(0, $value);
        }

        $guestType = strtolower((string) ($data['guest_type'] ?? $existing['guest_type'] ?? 'any'));
        if (! in_array($guestType, ['any', 'local', 'international'], true)) {
            $guestType = 'any';
        }

        $roomIds = $data['hotel_room_ids'] ?? $existing['hotel_room_ids'] ?? [];
        if (! is_array($roomIds)) {
            $roomIds = [];
        }

        $planIds = $data['hotel_rate_plan_ids'] ?? $existing['hotel_rate_plan_ids'] ?? [];
        if (! is_array($planIds)) {
            $planIds = [];
        }

        return [
            'code' => $code,
            'discount_type' => $type,
            'discount_value' => $value,
            'valid_from' => $data['valid_from'] ?? $existing['valid_from'] ?? null,
            'valid_to' => $data['valid_to'] ?? $existing['valid_to'] ?? null,
            'active' => array_key_exists('active', $data)
                ? (bool) $data['active']
                : (bool) ($existing['active'] ?? true),
            'min_stay' => max(0, (int) ($data['min_stay'] ?? $existing['min_stay'] ?? 0)),
            'max_redemptions' => max(0, (int) ($data['max_redemptions'] ?? $existing['max_redemptions'] ?? 0)),
            'guest_type' => $guestType,
            'hotel_room_ids' => array_values(array_unique(array_filter(array_map('intval', $roomIds)))),
            'hotel_rate_plan_ids' => array_values(array_unique(array_filter(array_map('intval', $planIds)))),
        ];
    }

    /** @param  list<array<string, mixed>>  $coupons */
    private function assertUniqueCouponCode(array $coupons, string $code, ?string $ignoreId): void
    {
        if ($code === '') {
            throw ValidationException::withMessages(['code' => __('Coupon code is required.')]);
        }

        foreach ($coupons as $coupon) {
            if ($ignoreId !== null && ($coupon['id'] ?? '') === $ignoreId) {
                continue;
            }

            if (strtoupper((string) ($coupon['code'] ?? '')) === $code) {
                throw ValidationException::withMessages(['code' => __('This coupon code already exists.')]);
            }
        }
    }
}
