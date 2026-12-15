<?php

namespace App\Services\Hr;

use App\Models\Hotel;
use App\Models\HotelAttendanceEntry;
use App\Models\HotelLeaveRequest;
use App\Models\HotelOpsApproval;
use App\Models\User;
use App\Services\Ops\OpsApprovalService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class LeaveRequestService
{
    public function __construct(private OpsApprovalService $approvals) {}

    /** @param  array<string, mixed>  $data */
    public function apply(Hotel $hotel, User $staff, array $data): HotelLeaveRequest
    {
        $starts = Carbon::parse($data['starts_on'])->startOfDay();
        $ends = Carbon::parse($data['ends_on'])->startOfDay();
        if ($ends->lt($starts)) {
            throw new InvalidArgumentException('End date must be on or after start date.');
        }

        $leave = HotelLeaveRequest::query()->create([
            'hotel_id' => $hotel->id,
            'reference' => $this->nextReference($hotel),
            'user_id' => $staff->id,
            'leave_type' => $data['leave_type'] ?? 'annual',
            'starts_on' => $starts->toDateString(),
            'ends_on' => $ends->toDateString(),
            'reason' => $data['reason'] ?? null,
            'status' => HotelLeaveRequest::STATUS_PENDING,
        ]);

        $this->approvals->request($hotel, [
            'approval_type' => HotelOpsApproval::TYPE_LEAVE,
            'title' => 'Leave request: '.$staff->name,
            'details' => $leave->reason,
            'subject_type' => HotelLeaveRequest::class,
            'subject_id' => $leave->id,
            'payload' => [
                'starts_on' => $leave->starts_on->toDateString(),
                'ends_on' => $leave->ends_on->toDateString(),
                'leave_type' => $leave->leave_type,
            ],
        ], $staff);

        return $leave;
    }

    public function approveDirect(Hotel $hotel, HotelLeaveRequest $leave, User $reviewer, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $leave);
        if ($leave->status !== HotelLeaveRequest::STATUS_PENDING) {
            throw new InvalidArgumentException('Leave request is already reviewed.');
        }

        $leave->update([
            'status' => HotelLeaveRequest::STATUS_APPROVED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ]);

        $this->syncAttendanceLeave($hotel, $leave);
        app(\App\Services\Ops\OpsIntegrationService::class)
            ->closePendingLeaveApprovals($hotel, $leave->fresh(), 'approved');
    }

    public function rejectDirect(Hotel $hotel, HotelLeaveRequest $leave, User $reviewer, ?string $notes = null): void
    {
        $this->assertOwns($hotel, $leave);
        $leave->update([
            'status' => HotelLeaveRequest::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ]);

        app(\App\Services\Ops\OpsIntegrationService::class)
            ->closePendingLeaveApprovals($hotel, $leave->fresh(), 'rejected');
    }

    public function markApprovedFromApproval(Hotel $hotel, int $leaveId, int $reviewerId): void
    {
        $leave = HotelLeaveRequest::query()
            ->where('hotel_id', $hotel->id)
            ->whereKey($leaveId)
            ->firstOrFail();

        $leave->update([
            'status' => HotelLeaveRequest::STATUS_APPROVED,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
        ]);

        $this->syncAttendanceLeave($hotel, $leave);
    }

    /** @return Collection<int, HotelLeaveRequest> */
    public function listForHotel(Hotel $hotel, ?string $status = null): Collection
    {
        $query = HotelLeaveRequest::query()
            ->where('hotel_id', $hotel->id)
            ->with(['user', 'reviewer'])
            ->orderByDesc('created_at');

        if ($status !== null && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    private function syncAttendanceLeave(Hotel $hotel, HotelLeaveRequest $leave): void
    {
        $period = CarbonPeriod::create($leave->starts_on, $leave->ends_on);
        foreach ($period as $day) {
            HotelAttendanceEntry::query()->updateOrCreate(
                [
                    'hotel_id' => $hotel->id,
                    'user_id' => $leave->user_id,
                    'work_date' => $day->toDateString(),
                ],
                ['status' => 'leave'],
            );
        }
    }

    public function nextReference(Hotel $hotel): string
    {
        $prefix = 'LV-'.now()->format('ymd').'-';
        $last = HotelLeaveRequest::query()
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

    private function assertOwns(Hotel $hotel, HotelLeaveRequest $leave): void
    {
        abort_unless((int) $hotel->id === (int) $leave->hotel_id, 404);
    }
}