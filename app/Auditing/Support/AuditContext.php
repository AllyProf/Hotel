<?php

namespace App\Auditing\Support;

use App\Models\User;
use App\Services\BranchContextService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditContext
{
    public function __construct(
        public readonly ?int $actorUserId,
        public readonly ?int $impersonatorUserId,
        public readonly ?int $hotelId,
        public readonly ?int $branchId,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly string $requestId,
    ) {}

    public static function capture(?User $actor = null, ?int $hotelId = null, ?int $branchId = null): self
    {
        $actor ??= Auth::user();
        $impersonatorId = null;

        if (session()->has('impersonate_original_user')) {
            $impersonatorId = (int) session('impersonate_original_user') ?: null;
        }

        $resolvedHotelId = $hotelId ?? $actor?->hotel_id;

        $resolvedBranchId = $branchId;
        if ($resolvedBranchId === null && $actor && ! $actor->isPlatformOwner()) {
            try {
                $resolvedBranchId = app(BranchContextService::class)->activeBranch($actor)?->id;
            } catch (\Throwable) {
                $resolvedBranchId = $actor->branch_id;
            }
        }

        $request = app()->bound('request') ? request() : null;
        $requestId = $request?->attributes->get('audit_request_id');
        if (! is_string($requestId) || $requestId === '') {
            $requestId = (string) Str::uuid();
            $request?->attributes->set('audit_request_id', $requestId);
        }

        return new self(
            actorUserId: $actor?->id,
            impersonatorUserId: $impersonatorId,
            hotelId: $resolvedHotelId,
            branchId: $resolvedBranchId,
            ipAddress: $request?->ip(),
            userAgent: substr((string) ($request?->userAgent() ?? ''), 0, 255) ?: null,
            requestId: $requestId,
        );
    }
}
