<?php

namespace App\Services\Ops;

use App\Models\Hotel;
use App\Models\HotelOpsTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class OpsTaskService
{
    /** @param  array<string, mixed>  $data */
    public function create(Hotel $hotel, array $data, ?User $actor = null): HotelOpsTask
    {
        return HotelOpsTask::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $data['reference'] ?? $this->nextReference($hotel),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'department' => $data['department'] ?? null,
            'priority' => $data['priority'] ?? 'normal',
            'status' => $data['status'] ?? HotelOpsTask::STATUS_PENDING,
            'assigned_to' => $data['assigned_to'] ?? null,
            'assigned_by' => $actor?->id,
            'starts_at' => $data['starts_at'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
        ]);
    }

    public function assign(Hotel $hotel, HotelOpsTask $task, ?int $assignedTo, ?User $actor = null): void
    {
        $this->assertOwns($hotel, $task);
        if ($task->status === HotelOpsTask::STATUS_COMPLETED) {
            throw new InvalidArgumentException('Completed tasks cannot be reassigned.');
        }

        $task->update([
            'assigned_to' => $assignedTo,
            'assigned_by' => $actor?->id ?? $task->assigned_by,
            'status' => $assignedTo ? HotelOpsTask::STATUS_IN_PROGRESS : HotelOpsTask::STATUS_PENDING,
        ]);
    }

    public function complete(Hotel $hotel, HotelOpsTask $task, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $task);
        $task->update([
            'status' => HotelOpsTask::STATUS_COMPLETED,
            'completed_at' => now(),
            'completion_notes' => $notes,
        ]);
    }

    /** @return Collection<int, HotelOpsTask> */
    public function list(Hotel $hotel, ?string $status = null): Collection
    {
        $query = HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->with(['assignee'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'OPT-'.now()->format('ymd').'-';
        $last = HotelOpsTask::query()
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

    private function assertOwns(Hotel $hotel, HotelOpsTask $task): void
    {
        abort_unless((int) $hotel->id === (int) $task->hotel_id, 404);
    }
}