<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\Erp\HousekeepingMaintenanceService;
use App\Services\Ops\OpsIntegrationService;
use Illuminate\Console\Command;

class HotelOpsSyncCommand extends Command
{
    protected $signature = 'hotel:ops-sync {hotel_id? : Limit sync to one hotel ID}';

    protected $description = 'Sync overdue PM work orders, prioritize arrival rooms, and dirty-room HK tasks';

    public function handle(OpsIntegrationService $integration, HousekeepingMaintenanceService $hk): int
    {
        $hotelId = $this->argument('hotel_id');
        $query = Hotel::query()->where('status', Hotel::STATUS_ACTIVE);

        if ($hotelId !== null && $hotelId !== '') {
            $query->whereKey((int) $hotelId);
        }

        $hotels = $query->get();
        if ($hotels->isEmpty()) {
            $this->warn('No matching hotels.');

            return self::SUCCESS;
        }

        foreach ($hotels as $hotel) {
            $pm = $integration->syncOverduePmToWorkOrders($hotel);
            $integration->prioritizeArrivalRooms($hotel);
            $hk->syncDirtyRoomTasks($hotel);
            $this->line(sprintf('Hotel #%d: %d PM work order(s) created', $hotel->id, $pm));
        }

        return self::SUCCESS;
    }
}