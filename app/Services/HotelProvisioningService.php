<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelRatePlan;
use App\Models\HotelRoom;
use App\Services\Hr\HotelHrService;
use App\Services\Stores\StoreCatalogService;
use Illuminate\Support\Facades\DB;

class HotelProvisioningService
{
    public function __construct(
        private HotelSettingsService $settings,
        private HotelIntegrationService $integrations,
        private HotelRoleService $roles,
        private HotelHrService $hr,
        private StoreCatalogService $storeCatalog,
        private HotelSaasInvoiceService $saasInvoices,
    ) {}

    /**
     * Ensure every hotel gets the same module baseline, scoped only to that hotel.
     */
    public function provision(Hotel $hotel): void
    {
        DB::transaction(function () use ($hotel) {
            $hotel->ensureMainBranch();
            $this->settings->ensureDefaults($hotel);
            $this->integrations->ensureSettings($hotel);
            $this->roles->ensureDefaults($hotel);
            $this->hr->ensureDefaults($hotel);
            $this->storeCatalog->ensureDefaults($hotel);
            $this->ensureMasterRatePlans($hotel);
            $this->saasInvoices->ensureForHotel($hotel);
        });
    }

    /**
     * Every enabled room type should have a hotel-owned master rate plan.
     */
    public function ensureMasterRatePlans(Hotel $hotel): void
    {
        $rooms = $hotel->rooms()->with('ratePlans')->orderBy('id')->get();

        foreach ($rooms as $room) {
            if ($room->ratePlans->isNotEmpty()) {
                continue;
            }

            $this->createDefaultMasterPlan($hotel, $room);
        }
    }

    private function createDefaultMasterPlan(Hotel $hotel, HotelRoom $room): HotelRatePlan
    {
        return $hotel->ratePlans()->create([
            'hotel_room_id' => $room->id,
            'code' => 'R'.$room->id,
            'occupancy' => 'Standard',
            'meal_plan' => 'EP',
            'colour_code' => '#940000',
            'meals' => 0,
            'is_master' => true,
            'base_rate' => 50,
            'ratio' => 1,
            'be_ratio' => 1,
            'extra_adult' => 0,
            'extra_child' => 0,
            'description' => $room->display_name ?: $room->name,
            'amenities' => [],
        ]);
    }
}
