<?php

namespace App\Services\Crm;

use App\Models\Hotel;
use App\Models\HotelCrmLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CrmLeadService
{
    /** @param  array<string, mixed>  $data */
    public function create(Hotel $hotel, array $data, User $actor): HotelCrmLead
    {
        return HotelCrmLead::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $this->nextReference($hotel),
            'name' => $data['name'],
            'organization' => $data['organization'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'lead_type' => $data['lead_type'] ?? 'guest',
            'source' => $data['source'] ?? null,
            'status' => $data['status'] ?? HotelCrmLead::STATUS_NEW,
            'estimated_value' => $data['estimated_value'] ?? null,
            'notes' => $data['notes'] ?? null,
            'owner_id' => $data['owner_id'] ?? $actor->id,
            'created_by' => $actor->id,
            'next_follow_up_at' => $data['next_follow_up_at'] ?? null,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public function update(Hotel $hotel, HotelCrmLead $lead, array $data): void
    {
        abort_unless((int) $hotel->id === (int) $lead->hotel_id, 404);
        $lead->update(collect($data)->only([
            'name', 'organization', 'email', 'phone', 'lead_type', 'source',
            'status', 'estimated_value', 'notes', 'owner_id', 'next_follow_up_at',
        ])->all());
    }

    /** @return Collection<int, HotelCrmLead> */
    public function list(Hotel $hotel, ?string $status = null): Collection
    {
        $query = HotelCrmLead::query()
            ->where('hotel_id', $hotel->id)
            ->with(['owner'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'CRM-'.now()->format('ymd').'-';
        $last = HotelCrmLead::query()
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
}