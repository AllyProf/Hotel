<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\HotelRoom;
use App\Models\HotelRoomPhoto;
use App\Services\BookingEngineService;
use App\Services\HotelAmenityService;
use App\Services\HotelIntegrationService;
use App\Services\HotelRoomPhotoStorage;
use App\Services\HotelSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingEngineController extends Controller
{
    public function __construct(
        private BookingEngineService $bookingEngine,
        private HotelIntegrationService $integrations,
        private HotelSettingsService $settingsService,
        private HotelAmenityService $amenityService,
        private HotelRoomPhotoStorage $photoStorage,
    ) {}

    public function liveLink(): View
    {
        $hotel = auth()->user()->hotel()->with('settings')->firstOrFail();
        $bookingEngine = $this->bookingEngine->liveLinkData($hotel);

        return view('hotel.booking-engine.live-link', [
            'hotel' => $hotel,
            'bookingEngine' => $bookingEngine,
            'ui' => $this->bookingEngine->uiConfig(),
        ]);
    }

    public function updateLiveLink(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('settings')->firstOrFail();
        $settings = $this->integrations->ensureSettings($hotel);

        $validated = $request->validate([
            'public_slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'custom_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['enabled'] = $request->boolean('enabled');

        $this->integrations->updateBookingEngine($hotel, $settings, $validated);

        return redirect()
            ->route('hotel.booking-engine.live-link')
            ->with('success', 'Direct booking settings saved.');
    }

    public function coupons(): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        return view('hotel.booking-engine.coupons', [
            'hotel' => $hotel,
            'coupons' => $this->bookingEngine->coupons($hotel),
            'ui' => $this->bookingEngine->uiConfig(),
        ]);
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $validated = $this->validatedCoupon($request);
        $validated['active'] = $request->boolean('active', true);

        $this->bookingEngine->storeCoupon($hotel, $validated);

        return redirect()
            ->route('hotel.booking-engine.coupons')
            ->with('success', __('Coupon added.'));
    }

    public function updateCoupon(Request $request, string $coupon): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $validated = $this->validatedCoupon($request);
        $validated['active'] = $request->boolean('active');

        $this->bookingEngine->updateCoupon($hotel, $coupon, $validated);

        return redirect()
            ->route('hotel.booking-engine.coupons')
            ->with('success', __('Coupon updated.'));
    }

    public function destroyCoupon(string $coupon): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->bookingEngine->deleteCoupon($hotel, $coupon);

        return redirect()
            ->route('hotel.booking-engine.coupons')
            ->with('success', __('Coupon removed.'));
    }

    /** @return array<string, mixed> */
    private function validatedCoupon(Request $request): array
    {
        $type = $request->input('discount_type');
        $maxValue = $type === 'percent' ? 100 : 999999;

        return $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0', 'max:'.$maxValue],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'active' => ['nullable', 'boolean'],
            'min_stay' => ['nullable', 'integer', 'min:0', 'max:365'],
            'max_redemptions' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'guest_type' => ['nullable', 'in:any,local,international'],
        ]);
    }

    public function photos(): View
    {
        $hotel = auth()->user()->hotel()
            ->with([
                'settings',
                'rooms' => fn ($query) => $query->with('photos')->orderBy('rank')->orderBy('name'),
            ])
            ->firstOrFail();

        $liveLink = $this->bookingEngine->liveLinkData($hotel);

        return view('hotel.booking-engine.photos', [
            'hotel' => $hotel,
            'rooms' => $hotel->rooms,
            'publicSlug' => $liveLink['public_slug'] ?? $hotel->slug,
            'ui' => $this->bookingEngine->uiConfig(),
        ]);
    }

    public function uploadPhotos(Request $request, HotelRoom $room): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless((int) $room->hotel_id === (int) $hotel->id, 404);

        $maxPhotos = (int) ($this->bookingEngine->uiConfig()['max_photos_per_room'] ?? 8);
        $maxUploadKb = (int) config('hotel_booking_engine.photos.max_upload_kb', 40960);
        $maxLabel = (string) config('hotel_booking_engine.photos.max_label', '40MB');
        $remaining = max(0, $maxPhotos - $room->photos()->count());

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.$maxPhotos],
            'photos.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:'.$maxUploadKb],
        ], [
            'photos.required' => 'Choose at least one image to upload.',
            'photos.*.image' => 'Each file must be a JPEG, PNG, or WebP image.',
            'photos.*.max' => 'Each image must be under '.$maxLabel.' (4K / 8K supported).',
        ]);

        if ($remaining < 1) {
            return redirect()
                ->route('hotel.booking-engine.photos')
                ->with('error', $room->display_name ?: $room->name.' already has the maximum of '.$maxPhotos.' photos.');
        }

        $existing = $room->photos()->count();
        $uploaded = 0;

        foreach ($request->file('photos', []) as $file) {
            if ($uploaded >= $remaining || ! $file?->isValid()) {
                break;
            }

            $stored = $this->photoStorage->store($file, (int) $hotel->id, (int) $room->id);

            $room->photos()->create([
                'hotel_id' => $hotel->id,
                'path' => $stored['path'],
                'width' => $stored['width'],
                'height' => $stored['height'],
                'bytes' => $stored['bytes'],
                'sort_order' => $existing + $uploaded,
                'is_primary' => $existing === 0 && $uploaded === 0,
            ]);

            $uploaded++;
        }

        if ($uploaded < 1) {
            return redirect()
                ->route('hotel.booking-engine.photos')
                ->with('error', 'No photos were uploaded. Use JPEG, PNG, or WebP up to '.$maxLabel.' (4K / 8K).');
        }

        return redirect()
            ->route('hotel.booking-engine.photos')
            ->with('success', $uploaded.' photo(s) added to '.($room->display_name ?: $room->name).'.');
    }

    public function destroyPhoto(HotelRoom $room, HotelRoomPhoto $photo): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless((int) $room->hotel_id === (int) $hotel->id, 404);
        abort_unless((int) $photo->hotel_room_id === (int) $room->id, 404);

        $wasPrimary = $photo->is_primary;
        $photo->delete();

        if ($wasPrimary) {
            $next = $room->photos()->orderBy('sort_order')->orderBy('id')->first();
            $next?->update(['is_primary' => true]);
        }

        return redirect()
            ->route('hotel.booking-engine.photos')
            ->with('success', 'Photo removed.');
    }

    public function makePrimaryPhoto(HotelRoom $room, HotelRoomPhoto $photo): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless((int) $room->hotel_id === (int) $hotel->id, 404);
        abort_unless((int) $photo->hotel_room_id === (int) $room->id, 404);

        $room->photos()->update(['is_primary' => false]);
        $photo->update(['is_primary' => true]);

        return redirect()
            ->route('hotel.booking-engine.photos')
            ->with('success', 'Primary photo updated.');
    }

    public function websiteConfig(Request $request): View
    {
        $hotel = auth()->user()->hotel()
            ->with(['rooms.ratePlans', 'ratePlans', 'settings', 'plan'])
            ->firstOrFail();

        $settings = $this->settingsService->ensureDefaults($hotel);
        $amenities = $this->amenityService->allForHotel($hotel);

        $beRoomId = (int) $request->query('be_room_id', $hotel->rooms->first()?->id ?? 0);
        $beRateplanId = (int) $request->query('be_rateplan_id', $hotel->ratePlans->first()?->id ?? 0);

        $beRoom = $hotel->rooms->firstWhere('id', $beRoomId) ?? $hotel->rooms->first();
        $beRateplan = $hotel->ratePlans->firstWhere('id', $beRateplanId) ?? $hotel->ratePlans->first();

        return view('hotel.booking-engine.website-config', [
            'hotel' => $hotel,
            'settings' => $settings,
            'amenities' => $amenities,
            'beRoom' => $beRoom,
            'beRateplan' => $beRateplan,
            'ui' => $this->bookingEngine->uiConfig(),
        ]);
    }

}
