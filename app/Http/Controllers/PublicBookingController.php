<?php

namespace App\Http\Controllers;

use App\Models\HotelCmReview;
use App\Models\HotelRatePlan;
use App\Models\HotelRoom;
use App\Services\BookingEngineService;
use App\Services\CreateReservationService;
use App\Services\FolioLedgerService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function __construct(
        private BookingEngineService $bookingEngine,
        private CreateReservationService $reservations,
        private FolioLedgerService $folioLedger,
    ) {}

    public function show(Request $request, string $slug): View
    {
        $resolved = $this->bookingEngine->resolvePublicHotel($slug);

        abort_unless($resolved !== null, 404, 'This booking page is not available.');

        $hotel = $resolved['hotel'];
        $beSettings = is_array($hotel->settings?->be) ? $hotel->settings->be : [];
        $checkin = Carbon::parse($request->input('checkin', now()->addDay()->format('Y-m-d')))->startOfDay();
        $checkout = Carbon::parse($request->input('checkout', now()->addDays(2)->format('Y-m-d')))->startOfDay();

        if ($checkout->lte($checkin)) {
            $checkout = $checkin->copy()->addDay();
        }

        $nights = max(1, $checkin->diffInDays($checkout));
        $guestType = $request->boolean('resident') ? 'local' : 'international';
        $offers = $this->bookingEngine->roomOffers($hotel, $checkin, $checkout, $guestType);

        $searchRoomCount = max(1, (int) $request->input('room_count', 1));
        $searchGuestCount = max(1, (int) $request->input('guest_count', $beSettings['default_occupancy'] ?? 2));
        $searchChildCount = max(0, (int) $request->input('child_count', 0));

        $heroPhoto = collect($offers)->pluck('photo_url')->filter()->first();
        $depositPolicy = $this->depositPolicy($hotel);

        return view('book.show', [
            'hotel' => $hotel,
            'bookingEngine' => $resolved['booking_engine'],
            'checkin' => $checkin->format('Y-m-d'),
            'checkout' => $checkout->format('Y-m-d'),
            'checkinLabel' => $checkin->format('D, d M Y'),
            'checkoutLabel' => $checkout->format('D, d M Y'),
            'nights' => $nights,
            'searchRoomCount' => $searchRoomCount,
            'searchGuestCount' => $searchGuestCount,
            'searchChildCount' => $searchChildCount,
            'guestType' => $guestType,
            'isResident' => $guestType === 'local',
            'offers' => $offers,
            'heroPhoto' => $heroPhoto,
            'beSettings' => $beSettings,
            'depositPolicy' => $depositPolicy,
            'reviews' => HotelCmReview::query()
                ->where('hotel_id', $hotel->id)
                ->whereNotNull('body')
                ->where('body', '!=', '')
                ->orderByDesc('review_date')
                ->limit(8)
                ->get(),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $resolved = $this->bookingEngine->resolvePublicHotel($slug);

        abort_unless($resolved !== null, 404, 'This booking page is not available.');

        $hotel = $resolved['hotel'];
        $beSettings = is_array($hotel->settings?->be) ? $hotel->settings->be : [];

        $validated = $request->validate([
            'checkin' => ['required', 'date', 'after_or_equal:today'],
            'checkout' => ['required', 'date', 'after:checkin'],
            'hotel_room_id' => ['required', 'integer'],
            'hotel_rate_plan_id' => ['required', 'integer'],
            'guest_name' => ['required', 'string', 'max:160'],
            'guest_email' => ['nullable', 'email', 'max:160'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'child_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'room_count' => ['required', 'integer', 'min:1', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'special_request' => ['nullable', 'string', 'max:500'],
            'guest_type' => ['nullable', 'in:local,international'],
            'arrival_time' => ['nullable', 'string', 'max:20'],
            'departure_time' => ['nullable', 'string', 'max:20'],
        ]);

        $room = HotelRoom::query()
            ->where('hotel_id', $hotel->id)
            ->where('is_enabled', true)
            ->findOrFail($validated['hotel_room_id']);

        $plan = HotelRatePlan::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_room_id', $room->id)
            ->findOrFail($validated['hotel_rate_plan_id']);

        $checkin = Carbon::parse($validated['checkin'])->startOfDay();
        $checkout = Carbon::parse($validated['checkout'])->startOfDay();
        $guestType = ($validated['guest_type'] ?? 'international') === 'local' ? 'local' : 'international';
        $offers = $this->bookingEngine->roomOffers($hotel, $checkin, $checkout, $guestType);
        $offer = $this->bookingEngine->findOffer($offers, (int) $room->id, (int) $plan->id);

        abort_unless($offer !== null && empty($offer['sold_out']), 422);

        $roomCount = max(1, (int) $validated['room_count']);
        $guestCount = max(1, (int) $validated['guest_count']);
        $childCount = max(0, (int) ($validated['child_count'] ?? 0));
        $maxRooms = (int) ($offer['max_rooms'] ?? 1);
        $maxOccupancy = (int) ($offer['max_occupancy'] ?? 2);

        if ($roomCount > $maxRooms) {
            return back()->withErrors([
                'room_count' => "You can book up to {$maxRooms} room(s) for this type.",
            ])->withInput();
        }

        if ($guestCount > $maxOccupancy * $roomCount) {
            $maxGuestsAllowed = $maxOccupancy * $roomCount;

            return back()->withErrors([
                'guest_count' => "Maximum {$maxOccupancy} guests per room ({$maxGuestsAllowed} for {$roomCount} room(s)).",
            ])->withInput();
        }

        $nights = max(1, $checkin->diffInDays($checkout));
        $dailyRate = (float) $offer['daily_rate'];
        $subtotal = round($dailyRate * $nights * $roomCount, 2);
        $total = $subtotal;
        $coupon = null;
        $discountAmount = 0.0;
        $couponCode = strtoupper(trim((string) ($validated['coupon_code'] ?? '')));

        if ($couponCode !== '') {
            $resolved = $this->bookingEngine->resolveCoupon(
                $hotel,
                $couponCode,
                $checkin,
                $checkout,
                $subtotal,
                $guestType,
                (int) $room->id,
                (int) $plan->id,
            );

            if (! $resolved['valid']) {
                return back()->withErrors([
                    'coupon_code' => $resolved['message'] ?: __('This promo code is not valid.'),
                ])->withInput();
            }

            $coupon = $resolved['coupon'];
            $total = $resolved['total'];
            $discountAmount = $resolved['discount_amount'];
        }

        $adjustedDaily = $roomCount > 0 && $nights > 0
            ? round($total / ($nights * $roomCount), 2)
            : $dailyRate;

        $depositPolicy = $this->depositPolicy($hotel);
        $depositAmount = 0.0;
        if ($depositPolicy['required']) {
            $depositAmount = round($total * ($depositPolicy['percent'] / 100), 2);
            if ($depositAmount > 0.009 && ! $request->boolean('deposit_acknowledged')) {
                return back()->withErrors([
                    'deposit_acknowledged' => __('Please acknowledge the required deposit of :amount :currency (:percent%).', [
                        'amount' => number_format($depositAmount, 2),
                        'currency' => $hotel->currency ?? '',
                        'percent' => $depositPolicy['percent'],
                    ]),
                ])->withInput();
            }
        }

        $booking = $this->reservations->store($hotel, [
            'checkin' => $checkin->format('Y-m-d'),
            'checkout' => $checkout->format('Y-m-d'),
            'hotel_room_id' => $room->id,
            'hotel_rate_plan_id' => $plan->id,
            'guest_count' => $guestCount,
            'room_count' => $roomCount,
            'guest_name' => $validated['guest_name'],
            'guest_email' => $validated['guest_email'] ?? null,
            'guest_phone' => $validated['guest_phone'] ?? null,
            'daily_rate' => $adjustedDaily,
            'tax_inclusive' => true,
            'segment' => 'Direct Web',
            'payment_mode' => 'Prepaid',
            'booked_by' => 'Booking Engine',
            'special_request' => $validated['special_request'] ?? null,
            'advance_amount' => $depositAmount > 0 ? $depositAmount : 0,
        ]);

        $payload = is_array($booking->payload) ? $booking->payload : [];
        $payload['booking_engine'] = array_filter([
            'guest_type' => $guestType,
            'child_count' => $childCount,
            'arrival_time' => $validated['arrival_time'] ?? null,
            'departure_time' => $validated['departure_time'] ?? null,
            'coupon_code' => $coupon ? $couponCode : null,
            'coupon_discount_type' => $coupon['discount_type'] ?? null,
            'coupon_discount_value' => $coupon['discount_value'] ?? null,
            'coupon_discount_amount' => $coupon ? $discountAmount : null,
            'subtotal_before_coupon' => $coupon ? $subtotal : null,
            'deposit_required' => $depositPolicy['required'] ? true : null,
            'deposit_percent' => $depositPolicy['required'] ? $depositPolicy['percent'] : null,
            'deposit_amount' => $depositAmount > 0 ? $depositAmount : null,
            'deposit_acknowledged' => $depositAmount > 0 ? true : null,
            'checkin_time' => $beSettings['checkin_time'] ?? null,
            'checkout_time' => $beSettings['checkout_time'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $booking->update([
            'payload' => $payload,
            'amount_after_tax' => $total,
            'amount_before_tax' => $total,
            'amount_paid' => $depositAmount > 0 ? $depositAmount : (float) ($booking->amount_paid ?? 0),
        ]);

        if ($depositAmount > 0.009) {
            $this->folioLedger->postPayment(
                $hotel,
                $booking->fresh(),
                $depositAmount,
                'be_deposit',
                __('Direct booking deposit (:percent%)', ['percent' => $depositPolicy['percent']]),
                null,
                [
                    'mode' => 'Prepaid',
                    'deposit_percent' => $depositPolicy['percent'],
                ],
            );
        }

        return redirect()
            ->route('book.confirmation', [
                'slug' => $slug,
                'booking' => $booking->booking_id,
            ])
            ->with('success', __('Booking confirmed.'));
    }

    /** @return array{required: bool, percent: float} */
    private function depositPolicy($hotel): array
    {
        if (! $hotel->hasCapability('be.deposits')) {
            return ['required' => false, 'percent' => 0.0];
        }

        $ops = is_array($hotel->settings?->operations) ? $hotel->settings->operations : [];
        $required = (bool) ($ops['deposit_required'] ?? false);
        $percent = max(0, min(100, (float) ($ops['deposit_percent'] ?? 0)));

        return [
            'required' => $required && $percent > 0,
            'percent' => $percent,
        ];
    }

    public function previewCoupon(Request $request, string $slug): JsonResponse
    {
        $resolved = $this->bookingEngine->resolvePublicHotel($slug);
        abort_unless($resolved !== null, 404);

        $hotel = $resolved['hotel'];
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:40'],
            'checkin' => ['required', 'date'],
            'checkout' => ['required', 'date', 'after:checkin'],
            'hotel_room_id' => ['required', 'integer'],
            'hotel_rate_plan_id' => ['required', 'integer'],
            'room_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'guest_type' => ['nullable', 'in:local,international'],
        ]);

        $checkin = Carbon::parse($validated['checkin'])->startOfDay();
        $checkout = Carbon::parse($validated['checkout'])->startOfDay();
        $guestType = ($validated['guest_type'] ?? 'international') === 'local' ? 'local' : 'international';
        $roomCount = max(1, (int) ($validated['room_count'] ?? 1));

        $offers = $this->bookingEngine->roomOffers($hotel, $checkin, $checkout, $guestType);
        $offer = $this->bookingEngine->findOffer(
            $offers,
            (int) $validated['hotel_room_id'],
            (int) $validated['hotel_rate_plan_id']
        );

        if ($offer === null) {
            return response()->json([
                'valid' => false,
                'message' => __('Unable to price this stay for the selected room.'),
            ]);
        }

        $nights = max(1, $checkin->diffInDays($checkout));
        $subtotal = round((float) $offer['daily_rate'] * $nights * $roomCount, 2);
        $result = $this->bookingEngine->resolveCoupon(
            $hotel,
            $validated['coupon_code'],
            $checkin,
            $checkout,
            $subtotal,
            $guestType,
            (int) $validated['hotel_room_id'],
            (int) $validated['hotel_rate_plan_id'],
        );

        return response()->json([
            'valid' => $result['valid'],
            'message' => $result['message'],
            'subtotal' => $result['subtotal'],
            'discount_amount' => $result['discount_amount'],
            'total' => $result['total'],
            'currency' => $offer['currency'] ?? ($hotel->currency ?? ''),
        ]);
    }

    public function confirmation(string $slug, string $booking): View
    {
        $resolved = $this->bookingEngine->resolvePublicHotel($slug);

        abort_unless($resolved !== null, 404, 'This booking page is not available.');

        $hotel = $resolved['hotel'];
        $reservation = $hotel->cmReservations()->where('booking_id', $booking)->firstOrFail();

        return view('book.confirmation', [
            'hotel' => $hotel,
            'bookingEngine' => $resolved['booking_engine'],
            'reservation' => $reservation,
            'beSettings' => $hotel->settings?->be ?? [],
        ]);
    }
}
