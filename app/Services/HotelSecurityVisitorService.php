<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityAccessCredential;
use App\Models\HotelSecurityVisitor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HotelSecurityVisitorService
{
    public function __construct(private HotelAuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function checkIn(Hotel $hotel, User $actor, array $data): HotelSecurityVisitor
    {
        if (! empty($data['host_user_id'])) {
            abort_unless(
                User::query()->whereKey($data['host_user_id'])->where('hotel_id', $hotel->id)->exists(),
                422
            );
        }

        $visitor = DB::transaction(function () use ($hotel, $actor, $data) {
            $visitor = HotelSecurityVisitor::query()->create(array_merge($data, [
                'hotel_id' => $hotel->id,
                'visitor_code' => $this->visitorCode(),
                'status' => HotelSecurityVisitor::STATUS_INSIDE,
                'checked_in_at' => now(),
                'checked_in_by' => $actor->id,
            ]));

            if (! empty($data['badge_number'])) {
                $hash = hash('sha256', trim($data['badge_number']));
                if (HotelSecurityAccessCredential::query()
                    ->where('hotel_id', $hotel->id)
                    ->where('credential_hash', $hash)
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'badge_number' => __('This badge is already assigned.'),
                    ]);
                }
                HotelSecurityAccessCredential::query()->create([
                    'hotel_id' => $hotel->id,
                    'visitor_id' => $visitor->id,
                    'credential_hash' => $hash,
                    'credential_last4' => substr(trim($data['badge_number']), -4),
                    'valid_from' => now(),
                    'status' => 'active',
                    'created_by' => $actor->id,
                ]);
            }

            return $visitor;
        });

        $this->audit->log(
            $hotel,
            'security.visitor.checked_in',
            'Visitor checked in: '.$visitor->visitor_code,
            $visitor,
            [
                'host_user_id' => $visitor->host_user_id,
                'badge_issued' => ! empty($data['badge_number']),
            ],
            HotelAuditEvent::CATEGORY_SECURITY,
            $visitor->visitor_code,
        );

        return $visitor;
    }

    public function checkOut(Hotel $hotel, HotelSecurityVisitor $visitor, User $actor): HotelSecurityVisitor
    {
        abort_unless((int) $visitor->hotel_id === (int) $hotel->id, 404);
        if ($visitor->status !== HotelSecurityVisitor::STATUS_INSIDE) {
            throw ValidationException::withMessages([
                'visitor' => __('This visitor is not currently checked in.'),
            ]);
        }

        DB::transaction(function () use ($visitor, $actor) {
            $visitor->update([
                'status' => HotelSecurityVisitor::STATUS_CHECKED_OUT,
                'checked_out_at' => now(),
                'checked_out_by' => $actor->id,
            ]);
            $visitor->accessCredentials()
                ->where('status', 'active')
                ->update(['status' => 'revoked']);
        });

        $this->audit->log(
            $hotel,
            'security.visitor.checked_out',
            'Visitor checked out: '.$visitor->visitor_code,
            $visitor,
            [],
            HotelAuditEvent::CATEGORY_SECURITY,
            $visitor->visitor_code,
        );

        return $visitor->refresh();
    }

    private function visitorCode(): string
    {
        return 'VIS-'.strtoupper(substr((string) Str::ulid(), -8));
    }
}
