<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\HotelLoginAttempt;
use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\Auth\SessionInvalidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccessSecurityController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(
        private HotelAccessPolicyService $accessPolicy,
        private SessionInvalidationService $sessions,
        private HotelAuditLogger $audit,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        $failedAttempts = HotelLoginAttempt::query()
            ->where('hotel_id', $hotel->id)
            ->where('succeeded', false)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $lockedStaff = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('account_status', User::STATUS_LOCKED)
            ->orderBy('name')
            ->get();

        $staffIds = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->pluck('id');

        $activeSessions = DB::table('sessions')
            ->whereIn('user_id', $staffIds)
            ->orderByDesc('last_activity')
            ->limit(100)
            ->get();

        $usersById = User::query()->whereIn('id', $activeSessions->pluck('user_id')->filter())->get()->keyBy('id');

        return view('hotel.access-security.index', [
            'hotel' => $hotel,
            'failedAttempts' => $failedAttempts,
            'lockedStaff' => $lockedStaff,
            'activeSessions' => $activeSessions,
            'usersById' => $usersById,
            'access' => $this->accessPolicy->settings($hotel),
        ]);
    }

    public function unlock(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $hotel = auth()->user()->hotel;

        $staff->forceFill([
            'account_status' => User::STATUS_ACTIVE,
            'is_active' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        $this->audit->log($hotel, 'staff.unlocked', 'Staff account unlocked', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('Account unlocked.'));
    }

    public function revokeSession(Request $request, string $sessionId): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless(auth()->user()->hasAnyPermission(['access.security.manage', 'staff.manage', 'roles.manage']), 403);

        $row = DB::table('sessions')->where('id', $sessionId)->first();
        if ($row && $row->user_id) {
            $user = User::query()->find($row->user_id);
            abort_unless($user && (int) $user->hotel_id === (int) $hotel->id, 404);
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        return back()->with('success', __('Session revoked.'));
    }

    public function revokeAllSessions(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $except = auth()->user()->is($staff) ? request()->session()->getId() : null;
        $this->sessions->invalidateUser($staff, $except);
        $this->audit->log(auth()->user()->hotel, 'staff.sessions_revoked', 'All staff sessions revoked', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('All sessions revoked for this user.'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['access.security.manage', 'staff.manage']), 403);
        $hotel = auth()->user()->hotel()->firstOrFail();

        $validated = $request->validate([
            'lockout_max_attempts' => ['required', 'integer', 'min:1', 'max:50'],
            'lockout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'two_factor_staff' => ['nullable', 'boolean'],
            'allowed_ips' => ['nullable', 'string'],
            'access_days' => ['nullable', 'array'],
            'access_days.*' => [Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
            'access_start' => ['required', 'date_format:H:i'],
            'access_end' => ['required', 'date_format:H:i'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'audit_retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $allowedIps = array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,;]+/', (string) ($validated['allowed_ips'] ?? '')) ?: []
        )));

        $this->accessPolicy->updateAccess($hotel, [
            'lockout_max_attempts' => (int) $validated['lockout_max_attempts'],
            'lockout_minutes' => (int) $validated['lockout_minutes'],
            'two_factor_staff' => $request->boolean('two_factor_staff'),
            'allowed_ips' => $allowedIps,
            'access_days' => $validated['access_days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'access_start' => $validated['access_start'],
            'access_end' => $validated['access_end'],
            'timezone' => $validated['timezone'] ?: null,
            'audit_retention_days' => $validated['audit_retention_days'] ?? null,
        ]);

        return redirect()
            ->route('hotel.access-security.index')
            ->with('success', __('Access security settings saved.'));
    }

    private function authorizeStaff(User $staff): void
    {
        $this->assertOwns($staff);
        abort_unless($staff->role === User::ROLE_HOTEL_STAFF, 403);
        abort_unless(auth()->user()->hasAnyPermission(['access.security.manage', 'staff.manage']), 403);
    }
}