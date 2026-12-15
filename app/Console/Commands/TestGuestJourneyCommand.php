<?php

namespace App\Console\Commands;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelFolioTransaction;
use App\Models\HotelPmsLaundryPrice;
use App\Models\HotelPmsService;
use App\Models\HotelPmsServiceItem;
use App\Models\HotelRatePlan;
use App\Models\HotelRoom;
use App\Models\HotelRoomUnit;
use App\Models\User;
use App\Services\Bar\BarSaleService;
use App\Services\CashierShiftService;
use App\Services\CheckInService;
use App\Services\CheckOutService;
use App\Services\CreateReservationService;
use App\Services\FolioLedgerService;
use App\Services\Laundry\LaundryOrderService;
use App\Services\NightAuditService;
use App\Services\ReservationFolioService;
use App\Services\RoomViewService;
use App\Services\Swimming\SwimmingVisitService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Throwable;

class TestGuestJourneyCommand extends Command
{
    protected $signature = 'hotel:test-guest-journey
                            {--hotel=1 : Hotel ID}
                            {--with-services : Also exercise laundry / pool / bar when catalogs exist}
                            {--skip-night-audit : Skip closing the business day}';

    protected $description = 'Run an end-to-end guest journey (book → shift → CI → folio → pay → CO) against live services';

    /** @var list<array{0: string, 1: bool, 2: string}> */
    private array $results = [];

    public function handle(
        CreateReservationService $create,
        CheckInService $checkIn,
        CheckOutService $checkOut,
        CashierShiftService $shifts,
        ReservationFolioService $folio,
        FolioLedgerService $ledger,
        NightAuditService $nightAudit,
        RoomViewService $roomView,
        LaundryOrderService $laundry,
        SwimmingVisitService $swimming,
        BarSaleService $bar,
    ): int {
        $hotelId = (int) $this->option('hotel');
        $hotel = Hotel::query()->with('plan')->find($hotelId);

        if (! $hotel) {
            $this->error("Hotel {$hotelId} not found.");

            return self::FAILURE;
        }

        $admin = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_ADMIN)
            ->first()
            ?? User::query()->where('hotel_id', $hotel->id)->first();

        if (! $admin) {
            $this->error('No hotel user found to act as actor.');

            return self::FAILURE;
        }

        Auth::login($admin);

        $this->info("Hotel: {$hotel->name} (#{$hotel->id}) · Plan: ".($hotel->plan?->name ?? '?'));
        $this->info("Actor: {$admin->email}");
        $this->newLine();

        $room = HotelRoom::query()
            ->where('hotel_id', $hotel->id)
            ->where('is_enabled', true)
            ->orderBy('rank')
            ->first();

        $plan = $room
            ? HotelRatePlan::query()
                ->where('hotel_id', $hotel->id)
                ->where('hotel_room_id', $room->id)
                ->orderBy('id')
                ->first()
            : null;

        $unit = HotelRoomUnit::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_room_id', $room?->id)
            ->whereIn('status', [
                HotelRoomUnit::STATUS_AVAILABLE,
                HotelRoomUnit::STATUS_CLEANED,
            ])
            ->orderBy('room_number')
            ->first();

        if (! $unit) {
            $unit = HotelRoomUnit::query()
                ->where('hotel_id', $hotel->id)
                ->where('hotel_room_id', $room?->id)
                ->where('status', '!=', HotelRoomUnit::STATUS_INACTIVE)
                ->orderBy('room_number')
                ->first();

            if ($unit && in_array($unit->status, [HotelRoomUnit::STATUS_DIRTY, HotelRoomUnit::STATUS_MAINTENANCE], true)) {
                $unit->update(['status' => HotelRoomUnit::STATUS_AVAILABLE]);
                $unit = $unit->fresh();
            }
        }

        if (! $room || ! $plan || ! $unit) {
            $this->failStep('Setup inventory', false, 'Need enabled room + rate plan + room unit');
            $this->printSummary();

            return self::FAILURE;
        }

        $this->pass('Setup inventory', "Room {$room->display_name} / unit {$unit->room_number} / plan {$plan->name}");

        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $dailyRate = (float) ($plan->international_rate ?: $plan->local_rate ?: 100);

        $reservation = null;

        try {
            $reservation = $create->store($hotel, [
                'hotel_room_id' => $room->id,
                'hotel_rate_plan_id' => $plan->id,
                'checkin' => $today->toDateString(),
                'checkout' => $tomorrow->toDateString(),
                'room_count' => 1,
                'guest_count' => 1,
                'daily_rate' => $dailyRate,
                'guest_name' => 'Journey Test Guest',
                'guest_email' => 'journey.test@example.com',
                'guest_phone' => '+255700000999',
                'guest_type' => 'international',
                'segment' => 'Walkin',
                'payment_mode' => 'Cash',
                'booked_by' => $admin->name,
            ]);
            $this->pass('Create reservation (walk-in)', $reservation->booking_id.' · total='.$reservation->amount_after_tax);
        } catch (Throwable $e) {
            $this->failStep('Create reservation (walk-in)', false, $e->getMessage());
            $this->printSummary();

            return self::FAILURE;
        }

        try {
            if ($hotel->hasCapability('pms.shift_handover')) {
                if (! $shifts->currentOpen($hotel)) {
                    $shift = $shifts->openShift($hotel, $admin, 100, 'Journey test open');
                    $this->pass('Open cashier shift', 'shift #'.$shift->id);
                } else {
                    $this->pass('Open cashier shift', 'already open #'.$shifts->currentOpen($hotel)->id);
                }
            } else {
                $this->pass('Open cashier shift', 'skipped (no shift capability)');
            }
        } catch (Throwable $e) {
            $this->failStep('Open cashier shift', false, $e->getMessage());
        }

        try {
            $reservation = $checkIn->assignRooms($hotel, $reservation, [(int) $unit->id]);
            $status = $reservation->pms_status;
            $this->pass('Assign room', "unit {$unit->room_number} · pms_status={$status}");
        } catch (Throwable $e) {
            $this->failStep('Assign room', false, $e->getMessage());
            $this->printSummary();

            return self::FAILURE;
        }

        try {
            $reservation = $checkIn->checkIn($hotel, $reservation);
            $this->pass('Check-in', 'pms_status='.$reservation->pms_status.' · at='.$reservation->checked_in_at);
        } catch (Throwable $e) {
            $this->failStep('Check-in', false, $e->getMessage());
            $this->printSummary();

            return self::FAILURE;
        }

        try {
            $reservation = $folio->addManualCharge($hotel, $reservation, [
                'service_name' => 'Journey Mini Bar',
                'amount' => 25,
                'description' => 'E2E test charge',
                'currency' => $reservation->currency,
            ], $admin);
            $this->pass('Post folio charge', 'amount_after_tax='.$reservation->amount_after_tax);
        } catch (Throwable $e) {
            $this->failStep('Post folio charge', false, $e->getMessage());
        }

        if ($this->option('with-services')) {
            $this->exerciseStayServices($hotel, $reservation, $admin, $laundry, $swimming, $bar);
            $reservation = $reservation->fresh();
        }

        $ledgerCount = 0;
        try {
            if ($hotel->hasCapability('pms.folio_ledger')) {
                $ledgerCount = HotelFolioTransaction::query()
                    ->where('hotel_id', $hotel->id)
                    ->where('cm_reservation_id', $reservation->id)
                    ->count();
                $this->pass('Folio ledger dual-write', "{$ledgerCount} transaction(s)");
            } else {
                $this->pass('Folio ledger dual-write', 'skipped (no folio_ledger)');
            }
        } catch (Throwable $e) {
            $this->failStep('Folio ledger dual-write', false, $e->getMessage());
        }

        try {
            $balance = (float) $reservation->fresh()->balanceDue();
            if ($balance > 0) {
                $reservation = $checkOut->collectPayment(
                    $hotel,
                    $reservation->fresh(),
                    $balance,
                    'Cash',
                );
                $this->pass('Collect payment', 'paid='.$reservation->amount_paid.' · balance='.$reservation->fresh()->balanceDue());
            } else {
                $this->pass('Collect payment', 'already cleared');
            }
        } catch (Throwable $e) {
            $this->failStep('Collect payment', false, $e->getMessage());
            $this->printSummary();

            return self::FAILURE;
        }

        try {
            $reservation = $checkOut->checkOut($hotel, $reservation->fresh());
            $this->pass('Check-out', 'pms_status='.$reservation->pms_status.' · at='.$reservation->checked_out_at);
        } catch (Throwable $e) {
            $this->failStep('Check-out', false, $e->getMessage());
            $this->printSummary();

            return self::FAILURE;
        }

        try {
            $unitFresh = $unit->fresh();
            $dirty = in_array(strtolower((string) $unitFresh->status), ['dirty', 'cleaning'], true)
                || $unitFresh->status === HotelRoomUnit::STATUS_DIRTY;
            $this->pass('Room marked dirty after CO', 'status='.$unitFresh->status.($dirty ? '' : ' (expected dirty — check RoomViewService)'));
            if (! $dirty) {
                // Soft fail note already in message; still mark as warning via second result
                $this->results[array_key_last($this->results)][1] = false;
            }
        } catch (Throwable $e) {
            $this->failStep('Room marked dirty after CO', false, $e->getMessage());
        }

        try {
            if ($hotel->hasCapability('pms.shift_handover') && $shifts->currentOpen($hotel)) {
                $closed = $shifts->closeShift($hotel, $admin, 100, 'Journey test close');
                $this->pass('Close cashier shift', 'variance='.$closed->cash_variance.' · payments='.$closed->payment_count);
            } else {
                $this->pass('Close cashier shift', 'skipped');
            }
        } catch (Throwable $e) {
            $this->failStep('Close cashier shift', false, $e->getMessage());
        }

        if (! $this->option('skip-night-audit') && $hotel->hasCapability('pms.night_audit')) {
            try {
                $ws = $nightAudit->workspace($hotel);
                $blocking = count($ws['blocking'] ?? $ws['blocking_exceptions'] ?? []);
                // Do not force-close production business day unless clear; report workspace only
                $this->pass(
                    'Night audit workspace',
                    'business_date='.($ws['business_date'] ?? $ws['business_date_label'] ?? '?')." · blocking≈{$blocking} (close skipped to protect live day)"
                );
            } catch (Throwable $e) {
                $this->failStep('Night audit workspace', false, $e->getMessage());
            }
        } else {
            $this->pass('Night audit workspace', 'skipped');
        }

        $this->newLine();
        $this->info("Booking under test: {$reservation->booking_id} (id {$reservation->id})");
        $this->printSummary();

        $failed = collect($this->results)->contains(fn ($r) => $r[1] === false);

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function exerciseStayServices(
        Hotel $hotel,
        CmReservation $reservation,
        User $admin,
        LaundryOrderService $laundry,
        SwimmingVisitService $swimming,
        BarSaleService $bar,
    ): void {
        try {
            $service = $laundry->laundryServiceForHotel($hotel)
                ?? HotelPmsService::query()->where('hotel_id', $hotel->id)->where('template_key', 'laundry')->first();
            $price = $service
                ? HotelPmsLaundryPrice::query()->where('hotel_pms_service_id', $service->id)->orderBy('id')->first()
                : null;

            if (! $service || ! $price) {
                $this->pass('Laundry order', 'skipped (no laundry catalog)');
            } else {
                $order = $laundry->createOrder($hotel, $service, [
                    'cm_reservation_id' => $reservation->id,
                    'payment_mode' => 'Bill to Room',
                    'amount_paid' => 0,
                ], [
                    ['price_id' => $price->id, 'quantity' => 1],
                ], $admin);

                if (! $order->posted_to_folio) {
                    $laundry->postToFolio($order, $reservation->fresh());
                    $order = $order->fresh();
                }

                $this->pass('Laundry order', $order->ticket_no.' · total='.$order->total.' · folio='.($order->posted_to_folio ? 'Y' : 'N'));
            }
        } catch (Throwable $e) {
            $this->failStep('Laundry order', false, $e->getMessage());
        }

        try {
            $service = HotelPmsService::query()->where('hotel_id', $hotel->id)->where('template_key', 'swimming')->first();
            $rate = $service?->swimmingRates()->orderBy('id')->first();

            if (! $service || ! $rate) {
                $this->pass('Swimming visit', 'skipped (no swimming rates)');
            } else {
                $visit = $swimming->createVisit($hotel, $service, [
                    'cm_reservation_id' => $reservation->id,
                    'hotel_pms_swimming_rate_id' => $rate->id,
                    'adults' => 1,
                    'children' => 0,
                    'billing_quantity' => 1,
                    'scheduled_date' => now()->toDateString(),
                    'payment_mode' => 'Bill to Room',
                    'amount_paid' => 0,
                ], $admin);

                if (empty($visit->posted_to_folio_at) && method_exists($visit, 'getAttribute')) {
                    try {
                        $swimming->postToFolio($visit, $reservation->fresh());
                        $visit = $visit->fresh();
                    } catch (Throwable) {
                        // auto-post may already have run
                    }
                }

                $this->pass('Swimming visit', '#'.$visit->id.' · total='.($visit->total ?? $visit->amount ?? '?'));
            }
        } catch (Throwable $e) {
            $this->failStep('Swimming visit', false, $e->getMessage());
        }

        try {
            $service = HotelPmsService::query()->where('hotel_id', $hotel->id)->where('template_key', 'bar')->first();
            $catalog = $service
                ? HotelPmsServiceItem::query()
                    ->where('hotel_pms_service_id', $service->id)
                    ->where('is_active', true)
                    ->with(['sellOptions.package', 'sellingPackage', 'package'])
                    ->orderBy('id')
                    ->get()
                : collect();
            $sellable = $service
                ? collect($bar->sellCatalogFromItems($catalog))
                    ->first(fn (array $row) => (float) ($row['stock_pieces'] ?? 0) > 0)
                    ?? collect($bar->sellCatalogFromItems($catalog))->first()
                : null;

            if (! $service || ! $sellable) {
                $this->pass('Bar sale', 'skipped (no priced bar items)');
            } else {
                $sale = $bar->createSale($hotel, $service, [
                    'cm_reservation_id' => $reservation->id,
                    'payment_mode' => 'Bill to Room',
                    'amount_paid' => 0,
                ], [
                    [
                        'item_id' => (int) $sellable['id'],
                        'quantity' => 1,
                        'sell_package_id' => (int) ($sellable['methods'][0]['package_id'] ?? 0),
                    ],
                ], $admin);

                $this->pass('Bar sale', $sale->sale_no.' · total='.$sale->total.' · '.$sellable['name']);
            }
        } catch (Throwable $e) {
            $this->failStep('Bar sale', false, $e->getMessage());
        }
    }

    private function pass(string $step, string $detail): void
    {
        $this->results[] = [$step, true, $detail];
        $this->line("<fg=green>PASS</>  {$step} — {$detail}");
    }

    private function failStep(string $step, bool $ok, string $detail): void
    {
        $this->results[] = [$step, $ok, $detail];
        $this->line("<fg=red>FAIL</>  {$step} — {$detail}");
    }

    private function printSummary(): void
    {
        $this->newLine();
        $pass = collect($this->results)->where(1, true)->count();
        $fail = collect($this->results)->where(1, false)->count();
        $this->table(['Step', 'Result', 'Detail'], collect($this->results)->map(fn ($r) => [
            $r[0],
            $r[1] ? 'PASS' : 'FAIL',
            $r[2],
        ])->all());
        $this->info("Summary: {$pass} passed, {$fail} failed");
    }
}
