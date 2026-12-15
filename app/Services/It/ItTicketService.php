<?php

namespace App\Services\It;

use App\Models\Hotel;
use App\Models\HotelItTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class ItTicketService
{
    /** @param  array<string, mixed>  $data */
    public function create(Hotel $hotel, array $data, User $reporter): HotelItTicket
    {
        return HotelItTicket::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $this->nextReference($hotel),
            'category' => $data['category'] ?? 'software',
            'priority' => $data['priority'] ?? 'normal',
            'status' => HotelItTicket::STATUS_OPEN,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'device_label' => $data['device_label'] ?? null,
            'reported_by' => $reporter->id,
            'assigned_to' => $data['assigned_to'] ?? null,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public function update(Hotel $hotel, HotelItTicket $ticket, array $data): void
    {
        $this->assertOwns($hotel, $ticket);
        $ticket->update(collect($data)->only([
            'category', 'priority', 'status', 'title', 'description', 'device_label', 'assigned_to',
        ])->all());
    }

    public function resolve(Hotel $hotel, HotelItTicket $ticket, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $ticket);
        if ($ticket->status === HotelItTicket::STATUS_RESOLVED) {
            throw new InvalidArgumentException('Ticket already resolved.');
        }

        $ticket->update([
            'status' => HotelItTicket::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolution_notes' => $notes,
        ]);
    }

    /** @return Collection<int, HotelItTicket> */
    public function list(Hotel $hotel, ?string $status = null): Collection
    {
        $query = HotelItTicket::query()
            ->where('hotel_id', $hotel->id)
            ->with(['reporter', 'assignee'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'IT-'.now()->format('ymd').'-';
        $last = HotelItTicket::query()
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

    private function assertOwns(Hotel $hotel, HotelItTicket $ticket): void
    {
        abort_unless((int) $hotel->id === (int) $ticket->hotel_id, 404);
    }
}