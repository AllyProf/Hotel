<?php

namespace Database\Seeders;

use App\Models\Hotel;
use App\Models\HotelSecurityCheckpoint;
use App\Models\HotelSecurityDevice;
use App\Models\HotelSecurityPersonnel;
use App\Models\User;
use Illuminate\Database\Seeder;

class HotelSecurityDemoSeeder extends Seeder
{
    public function run(): void
    {
        $hotel = Hotel::query()->orderBy('id')->first();
        if (! $hotel) {
            $this->command?->warn('No hotel found; skip HotelSecurityDemoSeeder.');

            return;
        }

        $admin = User::query()->where('hotel_id', $hotel->id)->where('role', User::ROLE_HOTEL_ADMIN)->first();

        if (! HotelSecurityDevice::query()->where('hotel_id', $hotel->id)->exists()) {
            HotelSecurityDevice::query()->create([
                'hotel_id' => $hotel->id,
                'name' => 'Lobby Camera (demo)',
                'device_type' => 'camera',
                'provider' => 'demo',
                'integration_mode' => HotelSecurityDevice::MODE_SIMULATED,
                'location' => 'Main lobby',
                'connection_status' => HotelSecurityDevice::STATUS_UNKNOWN,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]);
            HotelSecurityDevice::query()->create([
                'hotel_id' => $hotel->id,
                'name' => 'Service Door Access',
                'device_type' => 'access_control',
                'provider' => 'generic',
                'integration_mode' => HotelSecurityDevice::MODE_WEBHOOK,
                'location' => 'Kitchen corridor',
                'connection_status' => HotelSecurityDevice::STATUS_UNKNOWN,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]);
        }

        if (! HotelSecurityCheckpoint::query()->where('hotel_id', $hotel->id)->exists()) {
            foreach (['North wing stair', 'Pool deck', 'Basement generator'] as $index => $label) {
                HotelSecurityCheckpoint::query()->create([
                    'hotel_id' => $hotel->id,
                    'name' => $label,
                    'location' => 'Floor '.($index + 1),
                    'is_active' => true,
                    'created_by' => $admin?->id,
                ]);
            }
        }

        $guard = User::query()->where('hotel_id', $hotel->id)->where('role', User::ROLE_HOTEL_STAFF)->first();
        if ($guard && ! HotelSecurityPersonnel::query()->where('hotel_id', $hotel->id)->where('user_id', $guard->id)->exists()) {
            HotelSecurityPersonnel::query()->create([
                'hotel_id' => $hotel->id,
                'user_id' => $guard->id,
                'security_role' => HotelSecurityPersonnel::ROLE_GUARD,
                'status' => HotelSecurityPersonnel::STATUS_ACTIVE,
                'assigned_by' => $admin?->id,
            ]);
        }
    }
}