<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityCheckpoint;
use App\Models\HotelSecurityCheckpointVisit;
use App\Models\HotelSecurityPatrol;
use App\Models\HotelSecurityPersonnel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class HotelSecurityPatrolService
{
    public function __construct(
        private HotelAuditLogger $audit,
        private HotelSecurityAlertService $alerts,
    ) {}

    /**
     * @param  list<array{checkpoint: HotelSecurityCheckpoint, offset_minutes: int, grace_minutes: int}>  $route
     */
    public function schedule(
        Hotel $hotel,
        HotelSecurityPersonnel $personnel,
        string $name,
        \DateTimeInterface $startsAt,
        \DateTimeInterface $endsAt,
        array $route,
        ?string $notes,
        User $actor,
    ): HotelSecurityPatrol {
        abort_unless((int) $personnel->hotel_id === (int) $hotel->id, 404);
        abort_unless($personnel->status === HotelSecurityPersonnel::STATUS_ACTIVE, 422);
        if ($route === []) {
            throw ValidationException::withMessages(['checkpoint_ids' => __('Add at least one active checkpoint to the patrol.')]);
        }

        foreach ($route as $stop) {
            abort_unless(
                (int) $stop['checkpoint']->hotel_id === (int) $hotel->id && $stop['checkpoint']->is_active,
                422,
                __('Every patrol checkpoint must be active and belong to this hotel.')
            );
        }

        $patrol = DB::transaction(function () use ($hotel, $personnel, $name, $startsAt, $endsAt, $route, $notes, $actor) {
            $patrol = HotelSecurityPatrol::query()->create([
                'hotel_id' => $hotel->id,
                'reference_no' => $this->reference('PAT'),
                'name' => trim($name),
                'assigned_personnel_id' => $personnel->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => HotelSecurityPatrol::STATUS_SCHEDULED,
                'notes' => $notes,
                'scheduled_by' => $actor->id,
            ]);

            foreach (array_values($route) as $index => $stop) {
                $patrol->checkpoints()->attach($stop['checkpoint']->id, [
                    'hotel_id' => $hotel->id,
                    'sequence' => $index + 1,
                    'offset_minutes' => $stop['offset_minutes'],
                    'grace_minutes' => $stop['grace_minutes'],
                ]);
            }

            return $patrol->load(['assignedPersonnel.user', 'checkpoints']);
        });

        $this->audit->log(
            $hotel,
            'security.patrol.scheduled',
            'Security patrol scheduled: '.$patrol->reference_no,
            $patrol,
            [
                'assigned_personnel_id' => $personnel->id,
                'checkpoint_count' => count($route),
            ],
            HotelAuditEvent::CATEGORY_SECURITY,
            $patrol->reference_no,
        );

        return $patrol;
    }

    public function scanCheckpoint(
        Hotel $hotel,
        HotelSecurityCheckpoint $checkpoint,
        HotelSecurityPersonnel $personnel,
        User $actor,
        ?string $notes = null,
    ): HotelSecurityCheckpointVisit {
        abort_unless((int) $checkpoint->hotel_id === (int) $hotel->id && $checkpoint->is_active, 404);
        abort_unless((int) $personnel->hotel_id === (int) $hotel->id && $personnel->status === HotelSecurityPersonnel::STATUS_ACTIVE, 403);
        abort_unless((int) $personnel->user_id === (int) $actor->id, 403);

        $now = now();
        $patrol = HotelSecurityPatrol::query()
            ->where('hotel_id', $hotel->id)
            ->where('assigned_personnel_id', $personnel->id)
            ->whereIn('status', [HotelSecurityPatrol::STATUS_SCHEDULED, HotelSecurityPatrol::STATUS_IN_PROGRESS])
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now->copy()->subMinutes(15))
            ->whereHas('checkpoints', fn ($query) => $query->whereKey($checkpoint->id))
            ->orderBy('starts_at')
            ->first();

        if (! $patrol) {
            throw ValidationException::withMessages([
                'checkpoint' => __('No active patrol assigned to you includes this checkpoint.'),
            ]);
        }

        if (HotelSecurityCheckpointVisit::query()
            ->where('hotel_id', $hotel->id)
            ->where('patrol_id', $patrol->id)
            ->where('checkpoint_id', $checkpoint->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'checkpoint' => __('This checkpoint has already been verified for the patrol.'),
            ]);
        }

        [$visit, $completed] = DB::transaction(function () use ($hotel, $checkpoint, $personnel, $actor, $patrol, $notes, $now) {
            $visit = HotelSecurityCheckpointVisit::query()->create([
                'hotel_id' => $hotel->id,
                'patrol_id' => $patrol->id,
                'checkpoint_id' => $checkpoint->id,
                'personnel_id' => $personnel->id,
                'scanned_by' => $actor->id,
                'verification_method' => 'qr',
                'scanned_at' => $now,
                'notes' => $notes,
            ]);
            $patrol->started_at ??= $now;
            $patrol->status = HotelSecurityPatrol::STATUS_IN_PROGRESS;
            $completed = $patrol->visits()->count() >= $patrol->checkpoints()->count();
            if ($completed) {
                $patrol->status = HotelSecurityPatrol::STATUS_COMPLETED;
                $patrol->completed_at = $now;
            }
            $patrol->save();

            return [$visit, $completed];
        });

        $this->audit->log(
            $hotel,
            'security.patrol.checkpoint_scanned',
            'Patrol checkpoint verified: '.$checkpoint->name,
            $visit,
            [
                'patrol_id' => $patrol->id,
                'verification_method' => 'qr',
            ],
            HotelAuditEvent::CATEGORY_SECURITY,
            $checkpoint->name,
        );

        if ($completed) {
            $this->audit->log(
                $hotel,
                'security.patrol.completed',
                'Security patrol completed: '.$patrol->reference_no,
                $patrol,
                ['checkpoint_count' => $patrol->checkpoints()->count()],
                HotelAuditEvent::CATEGORY_SECURITY,
                $patrol->reference_no,
            );
        }

        return $visit;
    }

    public function monitor(Hotel $hotel): int
    {
        $created = 0;
        $patrols = HotelSecurityPatrol::query()
            ->where('hotel_id', $hotel->id)
            ->whereIn('status', [HotelSecurityPatrol::STATUS_SCHEDULED, HotelSecurityPatrol::STATUS_IN_PROGRESS])
            ->with(['checkpoints', 'visits'])
            ->get();

        foreach ($patrols as $patrol) {
            foreach ($patrol->checkpoints as $checkpoint) {
                $visited = $patrol->visits->contains('checkpoint_id', $checkpoint->id);
                $dueAt = $patrol->starts_at->copy()->addMinutes(
                    (int) $checkpoint->pivot->offset_minutes + (int) $checkpoint->pivot->grace_minutes
                );
                if (! $visited && $dueAt->isPast()) {
                    $alert = $this->alerts->create($hotel, [
                        'alert_key' => 'missed-checkpoint:'.$patrol->id.':'.$checkpoint->id,
                        'alert_type' => 'missed_checkpoint',
                        'severity' => 'high',
                        'title' => __('Patrol checkpoint missed'),
                        'message' => __(':checkpoint on patrol :patrol was not scanned by its expected time.', [
                            'checkpoint' => $checkpoint->name,
                            'patrol' => $patrol->reference_no,
                        ]),
                        'patrol_id' => $patrol->id,
                        'occurred_at' => $dueAt,
                        'details' => ['checkpoint_id' => $checkpoint->id],
                    ]);
                    $created += (int) $alert->wasRecentlyCreated;
                }
            }

            $checkpointCount = $patrol->checkpoints->count();
            $visitCount = $patrol->visits->count();
            if ($checkpointCount > 0 && $visitCount >= $checkpointCount) {
                $patrol->update([
                    'status' => HotelSecurityPatrol::STATUS_COMPLETED,
                    'completed_at' => $patrol->completed_at ?? now(),
                ]);
            } elseif ($patrol->ends_at->copy()->addMinutes(15)->isPast()) {
                $patrol->update(['status' => HotelSecurityPatrol::STATUS_MISSED]);
                $alert = $this->alerts->create($hotel, [
                    'alert_key' => 'missed-patrol:'.$patrol->id,
                    'alert_type' => 'missed_patrol',
                    'severity' => 'critical',
                    'title' => __('Patrol not completed'),
                    'message' => __('Patrol :patrol ended with :visited of :required checkpoints verified.', [
                        'patrol' => $patrol->reference_no,
                        'visited' => $visitCount,
                        'required' => $checkpointCount,
                    ]),
                    'patrol_id' => $patrol->id,
                    'occurred_at' => $patrol->ends_at,
                    'details' => ['visited' => $visitCount, 'required' => $checkpointCount],
                ]);
                $created += (int) $alert->wasRecentlyCreated;
            }
        }

        return $created;
    }

    private function reference(string $prefix): string
    {
        return $prefix.'-'.strtoupper(substr((string) Str::ulid(), -8));
    }
}
