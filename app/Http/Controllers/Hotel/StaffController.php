<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\Auth\SessionInvalidationService;
use App\Services\HotelRoleService;
use App\Services\Hr\HotelHrService;
use App\Services\Staff\StaffInvitationService;
use App\Services\StaffProfileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StaffController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(
        private HotelRoleService $roles,
        private HotelHrService $hr,
        private StaffProfileService $staffProfile,
        private HotelAuditLogger $audit,
        private StaffInvitationService $invitations,
        private SessionInvalidationService $sessions,
    ) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $this->hr->ensureDefaults($hotel);
        $filters = $this->hr->filtersFromRequest($request);
        $staff = $this->staffQuery($hotel, $filters)->paginate(10)->withQueryString();
        $departments = $this->hr->departments($hotel);
        $roles = $this->visibleRoles($hotel);

        return view('hotel.staff.index', [
            'hotel' => $hotel,
            'staff' => $staff,
            'filters' => $filters,
            'departments' => $departments,
            'roles' => $roles,
            'stats' => $this->hr->teamStats($hotel),
            'isHotelAdmin' => auth()->user()->isHotelAdmin(),
            'canManageStaff' => auth()->user()->hasPermission('staff.manage'),
        ]);
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->hr->ensureDefaults($hotel);
        $staff = $this->staffQuery($hotel, $this->hr->filtersFromRequest($request))->get();
        $rows = $this->exportRows($staff);

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $output = fopen('php://output', 'wb');
                if ($output === false) {
                    throw new \RuntimeException('Unable to open the staff export stream.');
                }

                fwrite($output, "\xEF\xBB\xBF");
                foreach ($rows as $row) {
                    fputcsv($output, $row);
                }
                fclose($output);
            }, 'staff-directory.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'staff-directory.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function create(): View
    {
        return view('hotel.staff.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        if (! $hotel->canAddUser()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', __('This hotel has reached the staff limit for its plan (:max users).', [
                    'max' => $hotel->maxUsers(),
                ]));
        }

        $invite = $request->boolean('send_invitation');
        $validated = $this->validateStaff($request, null, $invite);
        $this->hr->assertCanAccessDepartment(
            $hotel,
            auth()->user(),
            isset($validated['hotel_department_id']) ? (int) $validated['hotel_department_id'] : null,
        );
        $role = $hotel->roles()->findOrFail($validated['hotel_role_id']);
        $this->authorizeAssignableRole($role);

        $accountStatus = $invite ? User::STATUS_PENDING_ACTIVATION : $validated['account_status'];
        $staff = DB::transaction(function () use ($hotel, $validated, $invite, $accountStatus, $role): User {
            $staff = $hotel->users()->make([
                'name' => $this->composeName($validated),
                'employee_id' => $validated['employee_id'] ?? null,
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'] ?? null,
                'job_title' => $validated['job_title'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'phone_country_code' => $validated['phone_country_code'] ?? null,
                'hotel_role_id' => $role->id,
                'hotel_department_id' => $validated['hotel_department_id'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
            ]);
            $staff->password = $invite ? Str::random(64) : $validated['password'];
            $staff->role = User::ROLE_HOTEL_STAFF;
            $staff->account_status = $accountStatus;
            $staff->is_active = $accountStatus === User::STATUS_ACTIVE;
            $staff->invited_at = $invite ? now() : null;
            $staff->failed_login_attempts = 0;
            $staff->save();

            if ($invite) {
                $this->invitations->send($staff, $hotel);
            }

            $this->audit->log(
                $hotel,
                'staff.created',
                'Staff account created',
                $staff,
                [
                    'account_status' => $accountStatus,
                    'department_id' => $staff->hotel_department_id,
                    'role_id' => $staff->hotel_role_id,
                ],
                HotelAuditEvent::CATEGORY_STAFF,
                $staff->name,
            );

            return $staff;
        });

        $this->staffProfile->syncDocuments($hotel, $staff, $request);
        $this->staffProfile->syncAvatar($hotel, $staff, $request);

        return redirect()
            ->route($invite ? 'hotel.invitations.index' : 'hotel.staff.index')
            ->with('success', $invite
                ? __('Staff account created. An activation invitation was sent.')
                : __('Staff member created successfully.'));
    }

    public function show(User $staff): View
    {
        $this->authorizeStaff($staff);
        $staff->load(['hotelRole', 'branch', 'department', 'staffDocuments', 'securityPersonnel']);

        $hotel = auth()->user()->hotel()->with('plan')->first();

        return view('hotel.staff.show', [
            'hotel' => $hotel,
            'staff' => $staff,
            'securityRoles' => \App\Models\HotelSecurityPersonnel::roles(),
            'canManageSecurityPersonnel' => $hotel
                && $hotel->hasFeature('physical_security_management')
                && auth()->user()->hasPermission('security.personnel.manage'),
        ]);
    }

    public function edit(User $staff): View
    {
        $this->authorizeStaff($staff);
        $staff->load('staffDocuments');

        return view('hotel.staff.edit', array_merge($this->formData($staff), compact('staff')));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $validated = $this->validateStaff($request, $staff);
        $this->hr->assertCanAccessDepartment(
            $hotel,
            auth()->user(),
            isset($validated['hotel_department_id']) ? (int) $validated['hotel_department_id'] : null,
        );
        $role = $hotel->roles()->findOrFail($validated['hotel_role_id']);
        $this->authorizeAssignableRole($role);

        $previousStatus = $staff->account_status;
        $previous = [
            'employee_id' => $staff->employee_id,
            'first_name' => $staff->first_name,
            'middle_name' => $staff->middle_name,
            'last_name' => $staff->last_name,
            'name' => $staff->name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'phone_country_code' => $staff->phone_country_code,
            'job_title' => $staff->job_title,
            'gender' => $staff->gender,
            'hotel_role_id' => $staff->hotel_role_id,
            'hotel_department_id' => $staff->hotel_department_id,
            'branch_id' => $staff->branch_id,
            'account_status' => $staff->account_status,
        ];
        $accountStatus = $validated['account_status'];
        $staff->fill([
            'name' => $this->composeName($validated),
            'employee_id' => $validated['employee_id'] ?? null,
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'phone_country_code' => $validated['phone_country_code'] ?? null,
            'hotel_role_id' => $role->id,
            'hotel_department_id' => $validated['hotel_department_id'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
        ]);

        if (! empty($validated['password'])) {
            $staff->password = $validated['password'];
        }

        $staff->account_status = $accountStatus;
        $staff->is_active = $accountStatus === User::STATUS_ACTIVE;
        if ($accountStatus === User::STATUS_ARCHIVED && $staff->archived_at === null) {
            $staff->archived_at = now();
        }
        if ($accountStatus !== User::STATUS_ARCHIVED) {
            $staff->archived_at = null;
        }
        if ($accountStatus === User::STATUS_ACTIVE) {
            $staff->failed_login_attempts = 0;
            $staff->locked_until = null;
        } elseif ($accountStatus !== User::STATUS_LOCKED || $previousStatus !== User::STATUS_LOCKED) {
            $staff->locked_until = null;
        }
        $staff->save();

        $passwordChanged = ! empty($validated['password']);
        $shouldInvalidate = $passwordChanged || in_array($accountStatus, [
            User::STATUS_SUSPENDED,
            User::STATUS_INACTIVE,
            User::STATUS_LOCKED,
            User::STATUS_ARCHIVED,
        ], true) || ($previousStatus !== $accountStatus && in_array($accountStatus, [
            User::STATUS_SUSPENDED,
            User::STATUS_INACTIVE,
            User::STATUS_LOCKED,
            User::STATUS_ARCHIVED,
        ], true));

        if ($shouldInvalidate) {
            $this->sessions->invalidateUser($staff);
        }

        $changed = collect(array_keys($previous))
            ->filter(fn (string $key) => (string) ($previous[$key] ?? '') !== (string) ($staff->{$key} ?? ''))
            ->values()
            ->all();
        if ($request->filled('password')) {
            $changed[] = 'password';
        }
        if ($request->hasFile('avatar')) {
            $changed[] = 'avatar';
        }
        if (is_array($request->file('staff_documents')) && $request->file('staff_documents') !== []) {
            $changed[] = 'documents';
        }
        $changed = array_values(array_unique($changed));
        if ($changed !== []) {
            $this->audit->log(
                $hotel,
                'staff.updated',
                'Staff account updated',
                $staff,
                [
                    'changed_fields' => $changed,
                    'previous_status' => $previousStatus,
                    'account_status' => $accountStatus,
                ],
                HotelAuditEvent::CATEGORY_STAFF,
                $staff->name,
            );
        }

        $this->staffProfile->syncDocuments($hotel, $staff, $request);
        $this->staffProfile->syncAvatar($hotel, $staff, $request);

        return redirect()
            ->route('hotel.staff.index')
            ->with('success', __('Staff member updated successfully.'));
    }

    public function destroy(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        abort_if($staff->is(auth()->user()), 403, __('You cannot remove your own account.'));

        $hotel = auth()->user()->hotel;
        $this->audit->log(
            $hotel,
            'staff.deleted',
            'Staff account removed',
            $staff,
            ['account_status' => $staff->account_status],
            HotelAuditEvent::CATEGORY_STAFF,
            $staff->name,
        );
        $this->sessions->invalidateUser($staff);
        $staff->delete();

        return redirect()
            ->route('hotel.staff.index')
            ->with('success', __('Staff member removed successfully.'));
    }

    public function archive(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        abort_if($staff->is(auth()->user()), 403);

        $hotel = auth()->user()->hotel;
        $staff->forceFill([
            'account_status' => User::STATUS_ARCHIVED,
            'is_active' => false,
            'archived_at' => now(),
        ])->save();
        $this->sessions->invalidateUser($staff);
        $this->audit->log($hotel, 'staff.archived', 'Staff account archived', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('Staff archived.'));
    }

    public function restore(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        $hotel = auth()->user()->hotel;
        $staff->forceFill([
            'account_status' => User::STATUS_INACTIVE,
            'is_active' => false,
            'archived_at' => null,
        ])->save();
        $this->audit->log($hotel, 'staff.restored', 'Staff account restored from archive', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $staff->name);

        return back()->with('success', __('Staff restored from archive.'));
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

    public function gdprExport(User $staff)
    {
        $this->authorizeStaff($staff);
        abort_unless(auth()->user()->hasPermission('staff.gdpr') || auth()->user()->isHotelAdmin(), 403);

        $payload = [
            'id' => $staff->id,
            'employee_id' => $staff->employee_id,
            'name' => $staff->displayName(),
            'first_name' => $staff->first_name,
            'middle_name' => $staff->middle_name,
            'last_name' => $staff->last_name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'phone_country_code' => $staff->phone_country_code,
            'job_title' => $staff->job_title,
            'gender' => $staff->gender,
            'account_status' => $staff->account_status,
            'created_at' => $staff->created_at?->toIso8601String(),
            'last_login_at' => $staff->last_login_at?->toIso8601String(),
            'last_login_ip' => $staff->last_login_ip,
        ];

        return response()->streamDownload(
            fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            'staff-'.$staff->id.'-export.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function gdprErase(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);
        abort_unless(auth()->user()->hasPermission('staff.gdpr') || auth()->user()->isHotelAdmin(), 403);
        abort_if($staff->is(auth()->user()), 403);

        $hotel = auth()->user()->hotel;
        $anonymizedEmail = 'deleted+'.$staff->id.'@invalid.local';

        $this->sessions->invalidateUser($staff);
        $staff->forceFill([
            'email' => $anonymizedEmail,
            'name' => 'Erased user #'.$staff->id,
            'first_name' => null,
            'middle_name' => null,
            'last_name' => null,
            'phone' => null,
            'phone_country_code' => null,
            'employee_id' => null,
            'job_title' => null,
            'gender' => null,
            'avatar_path' => null,
            'account_status' => User::STATUS_ARCHIVED,
            'is_active' => false,
            'archived_at' => now(),
        ])->save();

        $this->audit->log($hotel, 'staff.gdpr_erased', 'Staff personal data erased', $staff, [], HotelAuditEvent::CATEGORY_STAFF, $anonymizedEmail);

        return redirect()->route('hotel.staff.index')->with('success', __('Personal data erased and account archived.'));
    }

    public function resendInvitation(User $staff): RedirectResponse
    {
        $this->authorizeStaff($staff);

        $hotel = auth()->user()->hotel;
        $this->invitations->resend($staff, $hotel);
        $this->audit->log(
            $hotel,
            'staff.invitation_resent',
            'Staff activation invitation resent',
            $staff,
            [],
            HotelAuditEvent::CATEGORY_STAFF,
            $staff->name,
        );

        return redirect()
            ->route('hotel.staff.edit', $staff)
            ->with('success', __('A new activation invitation was sent.'));
    }

    /** @return array<string, mixed> */
    private function formData(?User $staff = null): array
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $this->hr->ensureDefaults($hotel);

        return [
            'hotel' => $hotel,
            'roles' => $this->visibleRoles($hotel),
            'departments' => $this->hr->departments($hotel),
            'branches' => $hotel->supportsMultiBranch() ? $hotel->branches()->orderBy('name')->get() : collect(),
            'hrSettings' => $this->staffProfile->hrSettings($hotel),
            'emailDatalistOptions' => $this->staffProfile->emailDatalistOptions($hotel),
            'emailDomains' => $this->staffProfile->emailSuggestions($hotel),
            'documentTypes' => $this->staffProfile->enabledDocumentTypes($hotel),
            'accountStatuses' => array_filter([
                User::STATUS_ACTIVE => __('Active'),
                User::STATUS_INACTIVE => __('Inactive'),
                User::STATUS_SUSPENDED => __('Suspended'),
                User::STATUS_LOCKED => __('Locked'),
                User::STATUS_ARCHIVED => ($staff?->account_status === User::STATUS_ARCHIVED || $staff?->isArchived())
                    ? __('Archived')
                    : null,
                User::STATUS_PENDING_ACTIVATION => $staff?->account_status === User::STATUS_PENDING_ACTIVATION
                    ? __('Pending activation')
                    : null,
            ], fn ($label) => $label !== null),
            'isHotelAdmin' => auth()->user()->isHotelAdmin(),
        ];
    }

    /** @return Collection<int, HotelRole> */
    private function visibleRoles(Hotel $hotel)
    {
        $actor = auth()->user();
        $allowed = $this->roles->assignablePermissionsFor($actor);

        return $hotel->roles()
            ->orderBy('name')
            ->get()
            ->filter(fn (HotelRole $role) => $actor->isHotelAdmin()
                || array_diff($role->permissionList(), $allowed) === [])
            ->values();
    }

    /** @param  array<string, mixed>  $filters */
    private function staffQuery(Hotel $hotel, array $filters): Builder
    {
        return $this->hr->staffQuery($hotel, $filters);
    }

    /** @return array<string, mixed> */
    private function validateStaff(Request $request, ?User $staff = null, bool $isInvitation = false): array
    {
        $actor = auth()->user();
        $hotelId = $actor->hotel_id;
        $hotel = $actor->hotel;
        $statuses = [
            User::STATUS_ACTIVE,
            User::STATUS_INACTIVE,
            User::STATUS_SUSPENDED,
            User::STATUS_LOCKED,
            User::STATUS_ARCHIVED,
        ];
        if ($staff?->account_status === User::STATUS_PENDING_ACTIVATION) {
            $statuses[] = User::STATUS_PENDING_ACTIVATION;
        }

        return $request->validate(array_merge([
            'employee_id' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('users', 'employee_id')->where('hotel_id', $hotelId)->ignore($staff?->id),
            ],
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:160'],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other', 'prefer_not_to_say'])],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone_country_code' => ['nullable', 'string', 'max:8'],
            'password' => $this->staffProfile->passwordValidationRules($hotel, (bool) $staff, $isInvitation),
            'send_invitation' => ['nullable', 'boolean'],
            'account_status' => ['required', Rule::in($statuses)],
            'hotel_role_id' => [
                'required',
                Rule::exists('hotel_roles', 'id')->where('hotel_id', $hotelId),
            ],
            'hotel_department_id' => [
                Rule::requiredIf(! $actor->isHotelAdmin()),
                'nullable',
                Rule::exists('hotel_departments', 'id')->where('hotel_id', $hotelId),
            ],
            'branch_id' => [
                'nullable',
                Rule::exists('branches', 'id')->where('hotel_id', $hotelId),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $this->staffProfile->validationRulesForDocuments($hotel, (bool) $staff, $staff)));
    }

    private function authorizeStaff(User $staff): void
    {
        $this->assertOwns($staff);
        abort_unless($staff->role === User::ROLE_HOTEL_STAFF, 403);
        $this->hr->assertCanAccessStaff(auth()->user()->hotel, auth()->user(), $staff);
    }

    private function authorizeAssignableRole(HotelRole $role): void
    {
        $actor = auth()->user();
        if ($actor->isHotelAdmin()) {
            return;
        }

        abort_unless(
            array_diff($role->permissionList(), $this->roles->assignablePermissionsFor($actor)) === [],
            403,
            __('You cannot assign a role with permissions beyond your authority.'),
        );
    }

    /** @param  array<string, mixed>  $validated */
    private function composeName(array $validated): string
    {
        return collect([
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'] ?? null,
        ])->filter(fn ($part) => is_string($part) && trim($part) !== '')
            ->map(fn ($part) => trim((string) $part))
            ->implode(' ');
    }

    /**
     * @param  Collection<int, User>  $staff
     * @return list<list<string>>
     */
    private function exportRows($staff): array
    {
        $rows = [[
            'Employee ID',
            'Name',
            'Email',
            'Phone',
            'Job title',
            'Department',
            'Role',
            'Branch',
            'Account status',
            'Last login',
        ]];

        foreach ($staff as $member) {
            $rows[] = array_map(fn ($value) => $this->safeExportValue((string) ($value ?? '')), [
                $member->employee_id,
                $member->displayName(),
                $member->email,
                trim(($member->phone_country_code ?? '').' '.($member->phone ?? '')),
                $member->job_title,
                $member->department?->name,
                $member->hotelRole?->name,
                $member->branch?->name,
                str_replace('_', ' ', (string) $member->account_status),
                $member->last_login_at?->toDateTimeString(),
            ]);
        }

        return $rows;
    }

    private function safeExportValue(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
