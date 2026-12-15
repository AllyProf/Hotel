<?php

namespace App\Services\Ops;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelExpense;
use App\Models\HotelLeaveRequest;
use App\Models\HotelOpsApproval;
use App\Models\User;
use App\Services\Hr\LeaveRequestService;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class OpsApprovalService
{
    /** @param  array<string, mixed>  $data */
    public function request(Hotel $hotel, array $data, User $requester): HotelOpsApproval
    {
        $type = (string) ($data['approval_type'] ?? '');
        $allowed = array_keys(config('hotel_ops.approval_types', []));
        if (! in_array($type, $allowed, true)) {
            throw new InvalidArgumentException('Invalid approval type.');
        }

        return HotelOpsApproval::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $data['reference'] ?? $this->nextReference($hotel),
            'approval_type' => $type,
            'status' => HotelOpsApproval::STATUS_PENDING,
            'title' => $data['title'],
            'details' => $data['details'] ?? null,
            'amount' => $data['amount'] ?? null,
            'currency' => $data['currency'] ?? strtoupper($hotel->currency ?: 'USD'),
            'subject_type' => $data['subject_type'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'payload' => $data['payload'] ?? null,
            'requested_by' => $requester->id,
        ]);
    }

    public function approve(Hotel $hotel, HotelOpsApproval $approval, User $reviewer, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $approval);
        if (! $approval->isPending()) {
            throw new InvalidArgumentException('Only pending approvals can be approved.');
        }

        $payload = $approval->payload ?? [];
        $payload['finalized_at'] = now()->toIso8601String();

        $approval->update([
            'status' => HotelOpsApproval::STATUS_APPROVED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
            'payload' => $payload,
        ]);

        $this->applyApprovalOutcome($hotel, $approval->fresh());
    }

    public function reject(Hotel $hotel, HotelOpsApproval $approval, User $reviewer, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $approval);
        if (! $approval->isPending()) {
            throw new InvalidArgumentException('Only pending approvals can be rejected.');
        }

        $approval->update([
            'status' => HotelOpsApproval::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ]);

        if ($approval->approval_type === HotelOpsApproval::TYPE_EXPENSE
            && $approval->subject_type === HotelExpense::class
            && $approval->subject_id) {
            HotelExpense::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($approval->subject_id)
                ->update(['approval_status' => 'rejected']);
        }

        if ($approval->approval_type === HotelOpsApproval::TYPE_LEAVE
            && $approval->subject_type === HotelLeaveRequest::class
            && $approval->subject_id) {
            HotelLeaveRequest::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($approval->subject_id)
                ->update([
                    'status' => HotelLeaveRequest::STATUS_REJECTED,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'review_notes' => $notes,
                ]);
        }
    }

    /** @return Collection<int, HotelOpsApproval> */
    public function list(Hotel $hotel, ?string $status = 'pending', ?string $type = null): Collection
    {
        $query = HotelOpsApproval::query()
            ->where('hotel_id', $hotel->id)
            ->with(['requester', 'reviewer'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($type !== null && $type !== '') {
            $query->where('approval_type', $type);
        }

        return $query->get();
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'APR-'.now()->format('ymd').'-';
        $last = HotelOpsApproval::query()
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

    private function applyApprovalOutcome(Hotel $hotel, HotelOpsApproval $approval): void
    {
        if ($approval->approval_type === HotelOpsApproval::TYPE_EXPENSE
            && $approval->subject_type === HotelExpense::class
            && $approval->subject_id) {
            $payload = $approval->payload ?? [];
            $payload['expense_posted'] = true;
            HotelExpense::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($approval->subject_id)
                ->update(['approval_status' => 'approved']);
            $approval->update(['payload' => $payload]);
        }

        if ($approval->approval_type === HotelOpsApproval::TYPE_LEAVE
            && $approval->subject_type === HotelLeaveRequest::class
            && $approval->subject_id) {
            app(LeaveRequestService::class)->markApprovedFromApproval($hotel, (int) $approval->subject_id, (int) $approval->reviewed_by);
        }

        if ($approval->approval_type === HotelOpsApproval::TYPE_DISCOUNT
            && $approval->subject_type === CmReservation::class
            && $approval->subject_id) {
            $reservation = CmReservation::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($approval->subject_id)
                ->first();
            if ($reservation) {
                $payload = is_array($reservation->payload) ? $reservation->payload : [];
                $payload['discount_authorized'] = true;
                $reservation->update(['payload' => $payload]);
            }
        }
    }

    private function assertOwns(Hotel $hotel, HotelOpsApproval $approval): void
    {
        abort_unless((int) $hotel->id === (int) $approval->hotel_id, 404);
    }
}