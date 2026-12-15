<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\Staff\StaffInvitationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffInvitationController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(
        private StaffInvitationService $invitations,
        private HotelAccessPolicyService $accessPolicy,
        private HotelAuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->invitations->expireOverdue($hotel);
        $status = (string) $request->input('status', 'pending');

        $query = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->whereNotNull('invitation_sent_at')
            ->orderByDesc('invitation_sent_at');

        $this->applyInvitationStatusFilter($query, $status);

        return view('hotel.invitations.index', [
            'hotel' => $hotel,
            'invitations' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'access' => $this->accessPolicy->invitationConfig($hotel),
        ]);
    }

    public function resend(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $hotel = auth()->user()->hotel;
        $this->invitations->resend($staff, $hotel);
        $this->audit->log($hotel, 'staff.invitation_resent', 'Staff invitation resent', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('Invitation resent.'));
    }

    public function revoke(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $hotel = auth()->user()->hotel;
        $this->invitations->revoke($staff, $hotel);
        $this->audit->log($hotel, 'staff.invitation_revoked', 'Staff invitation revoked', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('Invitation revoked.'));
    }

    public function settings(): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $access = $this->accessPolicy->settings($hotel);

        return view('hotel.invitations.settings', [
            'hotel' => $hotel,
            'access' => $access,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $validated = $request->validate([
            'invitation_ttl_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'invitation_max_resends' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $this->accessPolicy->updateAccess($hotel, [
            'invitation_ttl_minutes' => (int) $validated['invitation_ttl_minutes'],
            'invitation_max_resends' => (int) $validated['invitation_max_resends'],
        ]);

        return redirect()
            ->route('hotel.invitations.settings')
            ->with('success', __('Invitation settings saved.'));
    }

    private function authorizeStaff(User $staff): void
    {
        $this->assertOwns($staff);
        abort_unless($staff->role === User::ROLE_HOTEL_STAFF, 403);
    }

  /** @param  Builder<User>  $query */
    private function applyInvitationStatusFilter(Builder $query, string $status): void
    {
        $status = in_array($status, ['pending', 'accepted', 'expired', 'revoked'], true) ? $status : 'pending';

        match ($status) {
            'accepted' => $query->whereNotNull('invitation_accepted_at'),
            'revoked' => $query->whereNotNull('invitation_revoked_at'),
            'expired' => $query->where('invitation_delivery_status', StaffInvitationService::STATUS_EXPIRED),
            default => $query
                ->where('account_status', User::STATUS_PENDING_ACTIVATION)
                ->whereNull('invitation_revoked_at')
                ->whereNull('invitation_accepted_at')
                ->where(function (Builder $q) {
                    $q->whereNull('invitation_expires_at')
                        ->orWhere('invitation_expires_at', '>=', now());
                }),
        };
    }
}