<?php

namespace App\Services\Pms;

use App\Models\Hotel;
use App\Models\HotelGuestServiceRequest;
use App\Models\HotelRoomUnit;
use App\Services\Ops\OpsIntegrationService;
use App\Models\User;
use App\Services\HotelLogService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GuestServiceRequestService
{
    public function __construct(
        private HotelLogService $logs,
    ) {}

    /** @return list<array{value: int, label: string}> */
    public function staffOptions(Hotel $hotel): array
    {
        return User::query()
            ->where('hotel_id', $hotel->id)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['value' => $user->id, 'label' => $user->name ?: 'User #'.$user->id])
            ->all();
    }

    /** @return list<array{value: int, label: string, room_type: string}> */
    public function roomUnitOptions(Hotel $hotel): array
    {
        return HotelRoomUnit::query()
            ->where('hotel_id', $hotel->id)
            ->with('roomType')
            ->orderBy('room_number')
            ->get()
            ->map(fn (HotelRoomUnit $unit) => [
                'value' => $unit->id,
                'label' => $unit->displayLabel(),
                'room_type' => $unit->roomType?->display_name ?: $unit->roomType?->name ?: '—',
            ])
            ->all();
    }

    /** @return Collection<int, HotelGuestServiceRequest> */
    public function listForHotel(Hotel $hotel, string $filter = 'open'): Collection
    {
        $query = HotelGuestServiceRequest::query()
            ->where('hotel_id', $hotel->id)
            ->with(['assignee', 'roomUnit', 'creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filter === 'open') {
            $query->whereNotIn('status', [
                HotelGuestServiceRequest::STATUS_COMPLETED,
                HotelGuestServiceRequest::STATUS_CANCELLED,
            ]);
        } elseif ($filter === 'done') {
            $query->whereIn('status', [
                HotelGuestServiceRequest::STATUS_COMPLETED,
                HotelGuestServiceRequest::STATUS_CANCELLED,
            ]);
        }

        return $query->limit(300)->get();
    }

    public function openCount(Hotel $hotel): int
    {
        return HotelGuestServiceRequest::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('status', [
                HotelGuestServiceRequest::STATUS_COMPLETED,
                HotelGuestServiceRequest::STATUS_CANCELLED,
            ])
            ->count();
    }

    /** @param  array<string, mixed>  $data */
    public function create(Hotel $hotel, array $data): HotelGuestServiceRequest
    {
        $unitId = ! empty($data['hotel_room_unit_id']) ? (int) $data['hotel_room_unit_id'] : null;
        $unit = $unitId
            ? HotelRoomUnit::query()->where('hotel_id', $hotel->id)->find($unitId)
            : null;

        return DB::transaction(function () use ($hotel, $data, $unit) {
            $request = HotelGuestServiceRequest::query()->create([
                'hotel_id' => $hotel->id,
                'reference' => $this->nextReference($hotel),
                'request_type' => $data['request_type'] ?? HotelGuestServiceRequest::TYPE_OTHER,
                'priority' => $data['priority'] ?? 'normal',
                'status' => HotelGuestServiceRequest::STATUS_OPEN,
                'title' => trim((string) $data['title']),
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'hotel_room_unit_id' => $unit?->id,
                'room_no' => $unit?->displayLabel() ?: trim((string) ($data['room_no'] ?? '')) ?: null,
                'department' => $data['department'] ?? null,
                'created_by' => auth()->id(),
                'due_at' => ! empty($data['due_at']) ? $data['due_at'] : null,
            ]);

            app(OpsIntegrationService::class)->afterGuestServiceCreated($hotel, $request);

            $this->logs->record($hotel, [
                'action_type' => 'Guest service request',
                'room_no' => $request->room_no,
                'details' => $request->reference.' — '.$request->title,
            ]);

            return $request;
        });
    }

    public function assign(Hotel $hotel, HotelGuestServiceRequest $request, ?int $assignedTo): void
    {
        $this->assertHotelOwns($hotel, (int) $request->hotel_id);

        if (! $request->isOpen()) {
            throw new \InvalidArgumentException('Request is already closed.');
        }

        $request->update([
            'assigned_to' => $assignedTo,
            'status' => $assignedTo ? HotelGuestServiceRequest::STATUS_ASSIGNED : HotelGuestServiceRequest::STATUS_OPEN,
        ]);

        app(\App\Services\Ops\OpsIntegrationService::class)
            ->afterGuestServiceAssigned($hotel, $request->fresh());
    }

    public function complete(Hotel $hotel, HotelGuestServiceRequest $request, ?string $notes = null): void
    {
        $this->assertHotelOwns($hotel, (int) $request->hotel_id);

        if (! $request->isOpen()) {
            throw new \InvalidArgumentException('Request is already closed.');
        }

        $request->update([
            'status' => HotelGuestServiceRequest::STATUS_COMPLETED,
            'completed_at' => now(),
            'completion_notes' => $notes ? trim($notes) : null,
        ]);

        app(OpsIntegrationService::class)->afterGuestServiceCompleted($hotel, $request->fresh());

        $this->logs->record($hotel, [
            'action_type' => 'Guest service completed',
            'room_no' => $request->room_no,
            'details' => $request->reference,
        ]);
    }

    private function nextReference(Hotel $hotel): string
    {
        $prefix = 'GSR-'.now()->format('Ymd').'-';
        $last = HotelGuestServiceRequest::query()
            ->where('hotel_id', $hotel->id)
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $seq = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }


    private function assertHotelOwns(Hotel $hotel, int $ownerHotelId): void
    {
        if ($hotel->id !== $ownerHotelId) {
            abort(404);
        }
    }
}