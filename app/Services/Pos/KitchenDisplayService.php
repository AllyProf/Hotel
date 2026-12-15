<?php

namespace App\Services\Pos;

use App\Models\Hotel;
use App\Models\HotelPosOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class KitchenDisplayService
{
    /** @return Collection<int, HotelPosOrder> */
    public function openKitchenOrders(Hotel $hotel): Collection
    {
        return HotelPosOrder::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelPosOrder::STATUS_OPEN)
            ->where(function ($q) {
                $q->whereNull('kitchen_status')
                    ->orWhereIn('kitchen_status', ['pending', 'accepted', 'preparing', 'ready']);
            })
            ->with(['lines', 'service', 'waiter'])
            ->orderBy('ordered_at')
            ->get();
    }

    public function updateKitchenStatus(Hotel $hotel, HotelPosOrder $order, string $status, ?User $stationUser = null): void
    {
        abort_unless((int) $hotel->id === (int) $order->hotel_id, 404);

        $allowed = array_keys(config('hotel_ops.kitchen_statuses', []));
        if (! in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid kitchen status.');
        }

        $updates = ['kitchen_status' => $status];
        if ($status === 'accepted') {
            $updates['kitchen_accepted_at'] = now();
            $updates['kitchen_station_user_id'] = $stationUser?->id;
        }
        if ($status === 'ready') {
            $updates['kitchen_ready_at'] = now();
        }

        $order->update($updates);

        if ($status === 'ready') {
            app(\App\Services\Ops\OpsIntegrationService::class)->afterKitchenReady($hotel, $order->fresh());
        }
    }
}