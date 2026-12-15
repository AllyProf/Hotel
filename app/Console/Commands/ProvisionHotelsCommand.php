<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\HotelProvisioningService;
use Illuminate\Console\Command;

class ProvisionHotelsCommand extends Command
{
    protected $signature = 'hotels:provision {hotel? : Optional hotel ID}';

    protected $description = 'Ensure each hotel has isolated module defaults (settings, roles, stores, rate plans, invoices)';

    public function handle(HotelProvisioningService $provisioning): int
    {
        $query = Hotel::query()->orderBy('id');

        if ($this->argument('hotel')) {
            $query->whereKey((int) $this->argument('hotel'));
        }

        $hotels = $query->get();

        if ($hotels->isEmpty()) {
            $this->warn('No hotels found.');

            return self::FAILURE;
        }

        foreach ($hotels as $hotel) {
            $provisioning->provision($hotel);
            $this->info("Provisioned #{$hotel->id} {$hotel->name}");
        }

        return self::SUCCESS;
    }
}
