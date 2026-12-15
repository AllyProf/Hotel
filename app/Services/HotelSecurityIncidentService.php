<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityEvidence;
use App\Models\HotelSecurityIncident;
use App\Models\HotelSecurityIncidentUpdate;
use App\Models\HotelSecurityPersonnel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HotelSecurityIncidentService
{
    private const TRANSITIONS = [
        HotelSecurityIncident::STATUS_OPEN => [
            HotelSecurityIncident::STATUS_INVESTIGATING,
            HotelSecurityIncident::STATUS_RESOLVED,
        ],
        HotelSecurityIncident::STATUS_INVESTIGATING => [
            HotelSecurityIncident::STATUS_RESOLVED,
        ],
        HotelSecurityIncident::STATUS_RESOLVED => [
            HotelSecurityIncident::STATUS_CLOSED,
        ],
        HotelSecurityIncident::STATUS_CLOSED => [],
    ];

    public function __construct(
        private HotelAuditLogger $audit,
        private HotelSecurityAlertService $alerts,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function report(Hotel $hotel, User $actor, array $data): HotelSecurityIncident
    {
        $incident = DB::transaction(function () use ($hotel, $actor, $data) {
            $incident = HotelSecurityIncident::query()->create(array_merge($data, [
                'hotel_id' => $hotel->id,
                'incident_no' => $this->reference(),
                'status' => HotelSecurityIncident::STATUS_OPEN,
                'reported_at' => now(),
                'reported_by' => $actor->id,
            ]));

            $incident->updates()->create([
                'hotel_id' => $hotel->id,
                'user_id' => $actor->id,
                'event_type' => 'reported',
                'to_status' => HotelSecurityIncident::STATUS_OPEN,
                'body' => __('Incident reported.'),
            ]);

            return $incident;
        });

        $this->audit->log(
            $hotel,
            'security.incident.reported',
            'Security incident reported: '.$incident->incident_no,
            $incident,
            [
                'incident_type' => $incident->incident_type,
                'severity' => $incident->severity,
            ],
            HotelAuditEvent::CATEGORY_SECURITY,
            $incident->incident_no,
        );

        app(\App\Services\Ops\OpsIntegrationService::class)
            ->afterSecurityIncident($hotel, $incident);

        if ($incident->severity === 'critical') {
            $this->alerts->create($hotel, [
                'alert_key' => 'critical-incident:'.$incident->id,
                'alert_type' => 'critical_incident',
                'severity' => 'critical',
                'title' => __('Critical security incident'),
                'message' => $incident->title,
                'incident_id' => $incident->id,
                'occurred_at' => $incident->occurred_at,
            ]);
        }

        return $incident;
    }

    public function update(
        Hotel $hotel,
        HotelSecurityIncident $incident,
        User $actor,
        ?string $status,
        ?HotelSecurityPersonnel $assignee,
        ?string $comment,
        ?string $resolutionNotes,
    ): HotelSecurityIncident {
        abort_unless((int) $incident->hotel_id === (int) $hotel->id, 404);
        if ($assignee) {
            abort_unless((int) $assignee->hotel_id === (int) $hotel->id, 422);
        }

        $fromStatus = $incident->status;
        if ($status && $status !== $fromStatus
            && ! in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => __('This incident cannot transition from :from to :to.', [
                    'from' => $fromStatus,
                    'to' => $status,
                ]),
            ]);
        }

        if ($status === HotelSecurityIncident::STATUS_CLOSED && trim((string) $resolutionNotes) === '') {
            throw ValidationException::withMessages([
                'resolution_notes' => __('Resolution notes are required before closing an incident.'),
            ]);
        }

        DB::transaction(function () use ($hotel, $incident, $actor, $status, $assignee, $comment, $resolutionNotes, $fromStatus) {
            $incident->assigned_personnel_id = $assignee?->id ?? $incident->assigned_personnel_id;
            if ($status && $status !== $fromStatus) {
                $incident->status = $status;
                if ($status === HotelSecurityIncident::STATUS_RESOLVED) {
                    $incident->resolved_at = now();
                }
            }
            if ($resolutionNotes !== null) {
                $incident->resolution_notes = $resolutionNotes;
            }
            $incident->save();

            if ($comment !== null || ($status && $status !== $fromStatus) || $assignee) {
                $incident->updates()->create([
                    'hotel_id' => $hotel->id,
                    'user_id' => $actor->id,
                    'event_type' => $status && $status !== $fromStatus ? 'status_changed' : 'investigation_note',
                    'from_status' => $status && $status !== $fromStatus ? $fromStatus : null,
                    'to_status' => $status && $status !== $fromStatus ? $status : null,
                    'body' => trim((string) $comment) !== ''
                        ? $comment
                        : __('Incident updated.'),
                ]);
            }
        });

        $this->audit->log(
            $hotel,
            'security.incident.updated',
            'Security incident updated: '.$incident->incident_no,
            $incident,
            ['from_status' => $fromStatus, 'to_status' => $incident->status],
            HotelAuditEvent::CATEGORY_SECURITY,
            $incident->incident_no,
        );

        return $incident->refresh();
    }

    public function attachEvidence(
        Hotel $hotel,
        HotelSecurityIncident $incident,
        User $actor,
        UploadedFile $file,
    ): HotelSecurityEvidence {
        abort_unless((int) $incident->hotel_id === (int) $hotel->id, 404);
        $path = $file->store('hotel-security/'.$hotel->id.'/incidents/'.$incident->id, 'local');
        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('The evidence file could not be stored.');
        }

        $evidence = HotelSecurityEvidence::query()->create([
            'hotel_id' => $hotel->id,
            'incident_id' => $incident->id,
            'uploaded_by' => $actor->id,
            'original_name' => basename($file->getClientOriginalName()),
            'storage_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize() ?? 0,
            'sha256' => hash_file('sha256', Storage::disk('local')->path($path)),
        ]);

        $this->audit->log(
            $hotel,
            'security.incident.evidence_uploaded',
            'Evidence attached to security incident: '.$incident->incident_no,
            $evidence,
            [
                'incident_id' => $incident->id,
                'sha256' => $evidence->sha256,
            ],
            HotelAuditEvent::CATEGORY_SECURITY,
            $incident->incident_no,
        );

        return $evidence;
    }

    private function reference(): string
    {
        return 'SEC-'.strtoupper(substr((string) Str::ulid(), -10));
    }
}
