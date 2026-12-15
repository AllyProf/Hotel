<?php

namespace App\Services\Linen;

use App\Models\Hotel;
use App\Models\HotelLinenBatch;
use App\Models\HotelLinenBatchItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class LinenBatchService
{
    /** @param  array<string, mixed>  $data */
    public function collect(Hotel $hotel, array $data, User $handler): HotelLinenBatch
    {
        $items = $data['items'] ?? [];
        $count = collect($items)->sum(fn ($row) => (int) ($row['quantity'] ?? 1));

        $batch = HotelLinenBatch::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $this->nextReference($hotel),
            'batch_type' => $data['batch_type'] ?? 'house',
            'status' => HotelLinenBatch::STATUS_COLLECTED,
            'source_location' => $data['source_location'] ?? null,
            'hotel_room_unit_id' => $data['hotel_room_unit_id'] ?? null,
            'item_count' => $count,
            'handled_by' => $handler->id,
            'notes' => $data['notes'] ?? null,
            'collected_at' => now(),
        ]);

        foreach ($items as $row) {
            $batch->items()->create([
                'item_type' => $row['item_type'],
                'quantity' => (int) ($row['quantity'] ?? 1),
                'condition' => $row['condition'] ?? 'ok',
            ]);
        }

        return $batch->fresh(['items']);
    }

    public function advanceStatus(Hotel $hotel, HotelLinenBatch $batch, string $nextStatus): void
    {
        $this->assertOwns($hotel, $batch);
        $flow = [
            HotelLinenBatch::STATUS_COLLECTED => HotelLinenBatch::STATUS_WASHING,
            HotelLinenBatch::STATUS_WASHING => HotelLinenBatch::STATUS_INSPECTION,
            HotelLinenBatch::STATUS_INSPECTION => HotelLinenBatch::STATUS_READY,
            HotelLinenBatch::STATUS_READY => HotelLinenBatch::STATUS_DISTRIBUTED,
        ];

        $expected = $flow[$batch->status] ?? null;
        if ($expected !== $nextStatus) {
            throw new InvalidArgumentException('Invalid linen batch status transition.');
        }

        $updates = ['status' => $nextStatus];
        if ($nextStatus === HotelLinenBatch::STATUS_WASHING) {
            $updates['washed_at'] = now();
        }
        if ($nextStatus === HotelLinenBatch::STATUS_READY) {
            $updates['ready_at'] = now();
        }
        if ($nextStatus === HotelLinenBatch::STATUS_DISTRIBUTED) {
            $updates['distributed_at'] = now();
        }

        $batch->update($updates);
    }

    /** @return Collection<int, HotelLinenBatch> */
    public function list(Hotel $hotel, ?string $status = null): Collection
    {
        $query = HotelLinenBatch::query()
            ->where('hotel_id', $hotel->id)
            ->with(['items', 'handler'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'LIN-'.now()->format('ymd').'-';
        $last = HotelLinenBatch::query()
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

    private function assertOwns(Hotel $hotel, HotelLinenBatch $batch): void
    {
        abort_unless((int) $hotel->id === (int) $batch->hotel_id, 404);
    }
}