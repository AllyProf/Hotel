<?php

namespace App\Services\Erp;

use App\Models\Hotel;
use App\Models\HotelAsset;
use App\Models\HotelPmSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class MaintenanceAssetService
{
    /** @param  array<string, mixed>  $data */
    public function createAsset(Hotel $hotel, array $data): HotelAsset
    {
        return HotelAsset::query()->create([
            'hotel_id' => $hotel->id,
            'asset_number' => $data['asset_number'],
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'location' => $data['location'] ?? null,
            'hotel_room_unit_id' => $data['hotel_room_unit_id'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? null,
            'purchase_cost' => $data['purchase_cost'] ?? null,
            'warranty_until' => $data['warranty_until'] ?? null,
            'supplier' => $data['supplier'] ?? null,
            'condition' => $data['condition'] ?? 'good',
            'status' => $data['status'] ?? HotelAsset::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public function updateAsset(Hotel $hotel, HotelAsset $asset, array $data): void
    {
        $this->assertOwns($hotel, $asset);
        $asset->update(collect($data)->only([
            'name', 'category', 'location', 'hotel_room_unit_id', 'purchase_date',
            'purchase_cost', 'warranty_until', 'supplier', 'condition', 'status', 'notes',
        ])->all());
    }

    /** @param  array<string, mixed>  $data */
    public function createPmSchedule(Hotel $hotel, array $data): HotelPmSchedule
    {
        $nextDue = $data['next_due_on'] ?? now()->addDays($this->frequencyDays($data['frequency'] ?? 'monthly', $data['interval_days'] ?? null))->toDateString();

        return HotelPmSchedule::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_asset_id' => $data['hotel_asset_id'] ?? null,
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'frequency' => $data['frequency'] ?? 'monthly',
            'interval_days' => $data['interval_days'] ?? null,
            'next_due_on' => $nextDue,
            'status' => HotelPmSchedule::STATUS_ACTIVE,
            'assigned_to' => $data['assigned_to'] ?? null,
            'instructions' => $data['instructions'] ?? null,
        ]);
    }

    /** @return Collection<int, HotelPmSchedule> */
    public function dueSchedules(Hotel $hotel, ?int $withinDays = 30): Collection
    {
        $cutoff = now()->addDays($withinDays ?? 30)->toDateString();

        return HotelPmSchedule::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelPmSchedule::STATUS_ACTIVE)
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('next_due_on')->orWhere('next_due_on', '<=', $cutoff);
            })
            ->with(['asset', 'assignee'])
            ->orderBy('next_due_on')
            ->get();
    }

    public function completePm(Hotel $hotel, HotelPmSchedule $schedule, ?Carbon $completedOn = null): void
    {
        $this->assertOwnsPm($hotel, $schedule);
        $completedOn ??= now();
        $days = $this->frequencyDays($schedule->frequency, $schedule->interval_days);
        $nextDue = $completedOn->copy()->addDays($days)->toDateString();

        $schedule->update([
            'last_completed_on' => $completedOn->toDateString(),
            'next_due_on' => $nextDue,
        ]);
    }

    /** @return Collection<int, HotelAsset> */
    public function assets(Hotel $hotel): Collection
    {
        return HotelAsset::query()
            ->where('hotel_id', $hotel->id)
            ->with(['roomUnit'])
            ->orderBy('asset_number')
            ->get();
    }

  /** @return Collection<int, HotelPmSchedule> */
    public function pmSchedules(Hotel $hotel): Collection
    {
        return HotelPmSchedule::query()
            ->where('hotel_id', $hotel->id)
            ->with(['asset', 'assignee'])
            ->orderBy('next_due_on')
            ->get();
    }

    private function frequencyDays(string $frequency, ?int $intervalDays): int
    {
        if ($frequency === 'custom' && $intervalDays !== null && $intervalDays > 0) {
            return $intervalDays;
        }

        $map = config('hotel_ops.pm_frequencies', []);
        $days = $map[$frequency]['days'] ?? null;

        return is_int($days) && $days > 0 ? $days : 30;
    }

    private function assertOwns(Hotel $hotel, HotelAsset $asset): void
    {
        abort_unless((int) $hotel->id === (int) $asset->hotel_id, 404);
    }

    private function assertOwnsPm(Hotel $hotel, HotelPmSchedule $schedule): void
    {
        abort_unless((int) $hotel->id === (int) $schedule->hotel_id, 404);
    }
}