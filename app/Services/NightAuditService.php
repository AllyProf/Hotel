<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelBusinessDay;
use App\Models\HotelFolioTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NightAuditService
{
    public function currentBusinessDate(Hotel $hotel): Carbon
    {
        $open = HotelBusinessDay::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelBusinessDay::STATUS_OPEN)
            ->orderByDesc('business_date')
            ->first();

        if ($open) {
            return Carbon::parse($open->business_date)->startOfDay();
        }

        $lastClosed = HotelBusinessDay::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelBusinessDay::STATUS_CLOSED)
            ->orderByDesc('business_date')
            ->first();

        if ($lastClosed) {
            return Carbon::parse($lastClosed->business_date)->addDay()->startOfDay();
        }

        return now()->startOfDay();
    }

    public function isBusinessDateClosed(Hotel $hotel, Carbon $date): bool
    {
        return HotelBusinessDay::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('business_date', $date->toDateString())
            ->where('status', HotelBusinessDay::STATUS_CLOSED)
            ->exists();
    }

    public function ensureOpenDay(Hotel $hotel, ?User $user = null): HotelBusinessDay
    {
        $date = $this->currentBusinessDate($hotel);

        return HotelBusinessDay::query()->firstOrCreate(
            [
                'hotel_id' => $hotel->id,
                'business_date' => $date->toDateString(),
            ],
            [
                'status' => HotelBusinessDay::STATUS_OPEN,
                'opened_at' => now(),
                'opened_by' => $user?->id ?? auth()->id(),
            ]
        );
    }

    /** @return array<string, mixed> */
    public function workspace(Hotel $hotel): array
    {
        $businessDate = $this->currentBusinessDate($hotel);
        $day = $this->ensureOpenDay($hotel);
        $exceptions = $this->collectExceptions($hotel, $businessDate);

        $inHouse = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('pms_status', 'checked_in')
            ->count();

        $arrivals = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('checkin', $businessDate)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->count();

        $departures = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('checkout', $businessDate)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->count();

        $ledgerCharges = 0.0;
        $ledgerPayments = 0.0;
        if ($hotel->hasCapability('pms.folio_ledger')) {
            $ledgerCharges = (float) HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->whereDate('business_date', $businessDate)
                ->active()
                ->where('amount', '>', 0)
                ->sum('amount');
            $ledgerPayments = (float) abs(HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->whereDate('business_date', $businessDate)
                ->active()
                ->where('amount', '<', 0)
                ->sum('amount'));
        }

        $recentCloses = HotelBusinessDay::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelBusinessDay::STATUS_CLOSED)
            ->orderByDesc('business_date')
            ->limit(10)
            ->get();

        return [
            'business_date' => $businessDate->toDateString(),
            'business_date_label' => $businessDate->format('D, d M Y'),
            'day' => $day,
            'in_house' => $inHouse,
            'arrivals' => $arrivals,
            'departures' => $departures,
            'ledger_charges' => round($ledgerCharges, 2),
            'ledger_payments' => round($ledgerPayments, 2),
            'exceptions' => $exceptions,
            'blocking_count' => collect($exceptions)->where('blocking', true)->count(),
            'recent_closes' => $recentCloses,
            'has_folio_ledger' => $hotel->hasCapability('pms.folio_ledger'),
            'has_closed_day_lock' => $hotel->hasCapability('pms.closed_day_lock'),
        ];
    }

    /**
     * @return list<array{code: string, label: string, count: int, blocking: bool, items: list<array<string, mixed>>}>
     */
    public function collectExceptions(Hotel $hotel, Carbon $businessDate): array
    {
        $departuresStillIn = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('checkout', '<=', $businessDate)
            ->where('pms_status', CmReservation::PMS_CHECKED_IN)
            ->orderBy('checkout')
            ->limit(25)
            ->get();

        $arrivalsUnassigned = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('checkin', $businessDate)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->where(function ($q) {
                $q->whereNull('pms_status')
                    ->orWhereIn('pms_status', [
                        CmReservation::PMS_RESERVED,
                        '',
                    ]);
            })
            ->limit(40)
            ->get()
            ->filter(fn (CmReservation $r) => ! $r->isRoomAssigned() && ! $r->isCheckedIn())
            ->take(25)
            ->values();

        $balances = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('pms_status', CmReservation::PMS_CHECKED_IN)
            ->get()
            ->filter(fn (CmReservation $r) => $r->balanceDue() > 0.009)
            ->take(25)
            ->values();

        return [
            [
                'code' => 'departures_still_in',
                'label' => __('Departures still in-house'),
                'count' => $departuresStillIn->count(),
                'blocking' => $departuresStillIn->isNotEmpty(),
                'items' => $departuresStillIn->map(fn ($r) => [
                    'booking_id' => $r->booking_id,
                    'guest' => $r->guestName(),
                    'detail' => __('Checkout :date', ['date' => optional($r->checkout)->format('d/m/Y')]),
                    'url' => route('hotel.reservations.show', $r),
                ])->all(),
            ],
            [
                'code' => 'arrivals_unassigned',
                'label' => __('Arrivals without room assignment'),
                'count' => $arrivalsUnassigned->count(),
                'blocking' => false,
                'items' => $arrivalsUnassigned->map(fn ($r) => [
                    'booking_id' => $r->booking_id,
                    'guest' => $r->guestName(),
                    'detail' => __('Check-in :date', ['date' => optional($r->checkin)->format('d/m/Y')]),
                    'url' => route('hotel.check-in.index'),
                ])->all(),
            ],
            [
                'code' => 'inhouse_balances',
                'label' => __('In-house guests with open balance'),
                'count' => $balances->count(),
                'blocking' => false,
                'items' => $balances->map(fn (CmReservation $r) => [
                    'booking_id' => $r->booking_id,
                    'guest' => $r->guestName(),
                    'detail' => $r->balanceLabel(),
                    'url' => route('hotel.reservations.show', $r),
                ])->all(),
            ],
            $this->noShowException($hotel, $businessDate),
        ];
    }

    /** @return array{code: string, label: string, count: int, blocking: bool, items: list<array<string, mixed>>} */
    private function noShowException(Hotel $hotel, Carbon $businessDate): array
    {
        $noShows = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('checkin', '<=', $businessDate)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->where(function ($q) {
                $q->whereNull('pms_status')
                    ->orWhereIn('pms_status', [CmReservation::PMS_RESERVED, CmReservation::PMS_ASSIGNED, '']);
            })
            ->whereDate('checkin', '<', $businessDate) // past arrival still not checked in
            ->orderBy('checkin')
            ->limit(40)
            ->get()
            ->filter(fn (CmReservation $r) => ! $r->isCheckedIn() && ! $r->isCheckedOut() && ! $r->isNoShow())
            ->take(25)
            ->values();

        return [
            'code' => 'no_shows',
            'label' => __('Likely no-shows (past check-in, not in-house)'),
            'count' => $noShows->count(),
            'blocking' => false,
            'items' => $noShows->map(fn (CmReservation $r) => [
                'booking_id' => $r->booking_id,
                'guest' => $r->guestName(),
                'detail' => __('Check-in was :date', ['date' => optional($r->checkin)->format('d/m/Y')]),
                'url' => route('hotel.reservations.show', $r),
            ])->all(),
        ];
    }

    /**
     * Mark likely no-shows as PMS no-show so inventory/reports stay honest.
     *
     * @param  list<int>|null  $reservationIds  null = all current likely no-shows
     */
    public function markNoShows(Hotel $hotel, ?array $reservationIds = null, ?User $user = null): int
    {
        $businessDate = $this->currentBusinessDate($hotel);
        $query = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->whereDate('checkin', '<', $businessDate)
            ->where(function ($q) {
                $q->whereNull('pms_status')
                    ->orWhereIn('pms_status', [
                        CmReservation::PMS_RESERVED,
                        CmReservation::PMS_ASSIGNED,
                        '',
                    ]);
            });

        if ($reservationIds !== null) {
            $query->whereIn('id', $reservationIds);
        }

        $count = 0;
        foreach ($query->get() as $reservation) {
            if ($reservation->isCheckedIn() || $reservation->isCheckedOut() || $reservation->isNoShow()) {
                continue;
            }

            $payload = is_array($reservation->payload) ? $reservation->payload : [];
            $payload['no_show'] = [
                'marked_at' => now()->toIso8601String(),
                'marked_by' => $user?->id ?? auth()->id(),
                'business_date' => $businessDate->toDateString(),
            ];

            $reservation->update([
                'pms_status' => CmReservation::PMS_NO_SHOW,
                'payload' => $payload,
            ]);
            $count++;
        }

        return $count;
    }

    public function closeDay(Hotel $hotel, ?User $user = null, bool $force = false): HotelBusinessDay
    {
        if (! $hotel->hasCapability('pms.night_audit')) {
            throw ValidationException::withMessages([
                'plan' => __('Night audit requires a Professional or Enterprise plan capability.'),
            ]);
        }

        $businessDate = $this->currentBusinessDate($hotel);
        $exceptions = $this->collectExceptions($hotel, $businessDate);
        $blocking = collect($exceptions)->where('blocking', true);

        if ($blocking->isNotEmpty() && ! $force) {
            throw ValidationException::withMessages([
                'exceptions' => __('Resolve blocking exceptions before closing the business day, or confirm force close.'),
            ]);
        }

        return DB::transaction(function () use ($hotel, $user, $businessDate, $exceptions) {
            $day = $this->ensureOpenDay($hotel, $user);

            if ($day->isClosed()) {
                throw ValidationException::withMessages([
                    'business_date' => __('This business day is already closed.'),
                ]);
            }

            // Post room night revenue lines for in-house when ledger + setting allow
            if ($hotel->hasCapability('pms.folio_ledger')) {
                $this->postRoomNightsForDate($hotel, $businessDate, $user);
            }

            $ledgerCharges = (float) HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->whereDate('business_date', $businessDate)
                ->active()
                ->where('amount', '>', 0)
                ->sum('amount');

            $ledgerPayments = (float) abs(HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->whereDate('business_date', $businessDate)
                ->active()
                ->where('amount', '<', 0)
                ->sum('amount'));

            $inHouse = CmReservation::query()
                ->where('hotel_id', $hotel->id)
                ->where('pms_status', 'checked_in')
                ->count();

            $roomRevenue = (float) HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->whereDate('business_date', $businessDate)
                ->active()
                ->where('type', HotelFolioTransaction::TYPE_ROOM)
                ->sum('amount');

            $day->update([
                'status' => HotelBusinessDay::STATUS_CLOSED,
                'closed_at' => now(),
                'closed_by' => $user?->id ?? auth()->id(),
                'rooms_occupied' => $inHouse,
                'arrivals' => CmReservation::query()
                    ->where('hotel_id', $hotel->id)
                    ->whereDate('checkin', $businessDate)
                    ->where('status', '!=', CmReservation::STATUS_CANCELLED)
                    ->count(),
                'departures' => CmReservation::query()
                    ->where('hotel_id', $hotel->id)
                    ->whereDate('checkout', $businessDate)
                    ->where('status', '!=', CmReservation::STATUS_CANCELLED)
                    ->count(),
                'room_revenue' => round($roomRevenue, 2),
                'folio_charges' => round($ledgerCharges, 2),
                'payments_collected' => round($ledgerPayments, 2),
                'exceptions' => $exceptions,
            ]);

            // Open the next business day immediately
            HotelBusinessDay::query()->firstOrCreate(
                [
                    'hotel_id' => $hotel->id,
                    'business_date' => $businessDate->copy()->addDay()->toDateString(),
                ],
                [
                    'status' => HotelBusinessDay::STATUS_OPEN,
                    'opened_at' => now(),
                    'opened_by' => $user?->id ?? auth()->id(),
                ]
            );

            $closed = $day->fresh();

            app(\App\Services\Ops\OpsIntegrationService::class)
                ->afterNightAuditClosed($hotel, $businessDate->toDateString());

            return $closed;
        });
    }

    private function postRoomNightsForDate(Hotel $hotel, Carbon $businessDate, ?User $user): void
    {
        $ledger = app(FolioLedgerService::class);

        $inHouse = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('pms_status', 'checked_in')
            ->whereDate('checkin', '<=', $businessDate)
            ->whereDate('checkout', '>', $businessDate)
            ->get();

        foreach ($inHouse as $reservation) {
            $exists = HotelFolioTransaction::query()
                ->where('hotel_id', $hotel->id)
                ->where('cm_reservation_id', $reservation->id)
                ->whereDate('business_date', $businessDate)
                ->where('type', HotelFolioTransaction::TYPE_ROOM)
                ->active()
                ->exists();

            if ($exists) {
                continue;
            }

            $nights = max(1, (int) ($reservation->roomNightCount() ?? 1));
            $roomTotal = (float) $reservation->roomAmountAfterTax();
            $nightly = $nights > 0 ? round($roomTotal / $nights, 2) : 0.0;

            if ($nightly <= 0) {
                continue;
            }

            $ledger->post(
                $hotel,
                $reservation,
                HotelFolioTransaction::TYPE_ROOM,
                $nightly,
                'room_night',
                __('Room charge for :date', ['date' => $businessDate->toDateString()]),
                null,
                $user,
                ['auto_night_audit' => true],
                $businessDate,
            );
        }
    }
}
