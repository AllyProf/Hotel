<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;

class HotelRoleService
{
    /** @return list<string> */
    public function allPermissionKeys(): array
    {
        $keys = [];
        foreach (config('hotel_permissions.groups', []) as $permissions) {
            foreach ($permissions as $key => $label) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /** @return list<string> */
    public function assignablePermissionsFor(User $actor): array
    {
        if ($actor->isHotelAdmin() || $actor->isPlatformOwner()) {
            return $this->allPermissionKeys();
        }

        $permissions = $actor->hotelRole?->permissionList() ?? [];
        if ($actor->hotelRole?->hasPermission('pms.manage')) {
            $permissions = array_merge($permissions, User::pmsActionPermissionKeys());
        }

        return array_values(array_unique($permissions));
    }

    /** @return list<array<string, mixed>> */
    public function defaultRoleDefinitions(): array
    {
        $pmsFrontOffice = [
            'dashboard.view',
            'pms.view',
            'pms.reservations',
            'pms.checkin',
            'pms.checkout',
            'pms.payments',
            'pms.folio',
            'reports.view',
        ];

        return [
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Full operational access except role management.',
                'permissions' => array_values(array_diff($this->allPermissionKeys(), ['roles.manage'])),
                'is_system' => true,
            ],
            [
                'name' => 'Front Desk',
                'slug' => 'front-desk',
                'description' => 'Day reception: reservations, check-in/out, guest payments & folio — not night audit or company AR.',
                'permissions' => array_merge($pmsFrontOffice, [
                    'channel_manager.view',
                    'booking_engine.view',
                    'pms.cashier_shift',
                    'pms.guest_services',
                ]),
                'is_system' => true,
            ],
            [
                'name' => 'Night Auditor',
                'slug' => 'night-auditor',
                'description' => 'Close the business day, mark no-shows, and review reports — limited daytime FO edits.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'pms.night_audit',
                    'pms.checkout',
                    'pms.payments',
                    'reports.view',
                    'audit.view',
                    'analytics.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Cashier',
                'slug' => 'cashier',
                'description' => 'Drawer shift and guest payments / check-out settlement.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'pms.checkout',
                    'pms.payments',
                    'pms.cashier_shift',
                    'reports.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Reservation Agent',
                'slug' => 'reservation-agent',
                'description' => 'Create and edit bookings and guest profiles without taking checkout payments.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'pms.reservations',
                    'booking_engine.view',
                    'channel_manager.view',
                    'reports.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Revenue Manager',
                'slug' => 'revenue-manager',
                'description' => 'Rates, inventory, channel tools, and revenue analytics.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'reports.view',
                    'analytics.view',
                    'crm.view',
                    'crm.manage',
                    'it.tickets.view',
                    'it.tickets.manage',
                    'channel_manager.view',
                    'channel_manager.manage',
                    'booking_engine.view',
                    'booking_engine.manage',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Accountant',
                'slug' => 'accountant',
                'description' => 'Accounts, expenses, company AR (city ledger), and financial reports.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'pms.city_ledger',
                    'reports.view',
                    'expenses.view',
                    'expenses.manage',
                    'expenses.approve',
                    'ops.approvals.view',
                    'ops.approvals.manage',
                    'accounts.view',
                    'accounts.manage',
                    'audit.view',
                    'invoices.view',
                    'analytics.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Waiter',
                'slug' => 'waiter',
                'description' => 'Restaurant / outlet POS and bar selling only.',
                'permissions' => [
                    'dashboard.view',
                    'pos.view',
                    'pos.manage',
                    'pos.kitchen',
                    'bar.view',
                    'bar.manage',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Store Keeper',
                'slug' => 'store-keeper',
                'description' => 'Central stores catalog, purchase orders, and stock issue.',
                'permissions' => [
                    'dashboard.view',
                    'stores.view',
                    'stores.manage',
                    'stores.po.create',
                    'stores.po.edit',
                    'stores.po.approve',
                    'stores.po.invoice',
                    'stores.indent.create',
                    'stores.indent.edit',
                    'stores.indent.approve',
                    'stores.indent.receive',
                    'stores.consumption.create',
                    'dept_stores.dept_stock.view',
                    'dept_stores.store_request.create',
                    'dept_stores.store_request.receive',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Housekeeping',
                'slug' => 'housekeeping',
                'description' => 'Housekeeping, maintenance, and department stock.',
                'permissions' => [
                    'dashboard.view',
                    'pms.view',
                    'hk.view',
                    'hk.manage',
                    'hk.inspect',
                    'hk.store_request.create',
                    'hk.store_request.edit',
                    'hk.store_request.receive',
                    'hk.dept_stock.view',
                    'hk.consumption.view',
                    'hk.consumption.create',
                    'hk.assets.manage',
                    'hk.pm.manage',
                    'linen.manage',
                    'dept_stores.dept_stock.view',
                    'dept_stores.store_request.create',
                    'dept_stores.consumption.view',
                    'dept_stores.consumption.create',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Auditor',
                'slug' => 'auditor',
                'description' => 'Read-only access to system audit, operational logs, and reports.',
                'permissions' => [
                    'dashboard.view',
                    'audit.view',
                    'reports.view',
                    'invoices.view',
                    'analytics.view',
                    'pms.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Security Guard',
                'slug' => 'security-guard',
                'description' => 'Patrols, visitor desk, incident reporting, and on-duty shift attendance.',
                'permissions' => [
                    'dashboard.view',
                    'security.view',
                    'security.shifts.view',
                    'security.patrol',
                    'security.incidents.report',
                    'security.visitors.view',
                    'security.visitors.manage',
                    'security.access.view',
                    'security.alerts.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Security Manager',
                'slug' => 'security-manager',
                'description' => 'Full physical security operations: devices, patrols, investigations, and reports.',
                'permissions' => [
                    'dashboard.view',
                    'security.view',
                    'security.personnel.manage',
                    'security.devices.view',
                    'security.devices.manage',
                    'security.shifts.view',
                    'security.shifts.manage',
                    'security.patrol',
                    'security.patrols.manage',
                    'security.incidents.view',
                    'security.incidents.report',
                    'security.incidents.manage',
                    'security.visitors.view',
                    'security.visitors.manage',
                    'security.access.view',
                    'security.access.manage',
                    'security.alerts.view',
                    'security.alerts.manage',
                    'security.reports.view',
                    'security.lost_found.manage',
                ],
                'is_system' => true,
            ],
        ];
    }

    public function ensureDefaults(Hotel $hotel): void
    {
        $this->migratePosCashierToWaiter($hotel);

        foreach ($this->defaultRoleDefinitions() as $role) {
            $existing = $hotel->roles()->where('slug', $role['slug'])->first();

            if (! $existing) {
                $hotel->roles()->create($role);

                continue;
            }

            // Manager should always pick up newly introduced permission keys
            // without removing anything the hotel already assigned.
            if ($existing->is_system && $role['slug'] === 'manager') {
                $merged = array_values(array_unique(array_merge(
                    $existing->permissionList(),
                    $role['permissions']
                )));

                if ($merged !== $existing->permissionList()) {
                    $existing->update(['permissions' => $merged]);
                }
            }

            // Adopt a pre-existing custom Waiter role as the system template
            // (permissions were often empty placeholders).
            if ($role['slug'] === 'waiter' && ! $existing->is_system) {
                $perms = $existing->permissionList();
                $existing->update([
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'permissions' => $perms !== [] ? $perms : $role['permissions'],
                    'is_system' => true,
                ]);
            }
        }
    }

    /**
     * Older installs may still have the short-lived "POS Cashier" system role.
     * Fold it into Waiter so hotels keep a single outlet-selling template.
     */
    protected function migratePosCashierToWaiter(Hotel $hotel): void
    {
        $legacy = $hotel->roles()->where('slug', 'pos-cashier')->first();
        if (! $legacy) {
            return;
        }

        $waiter = $hotel->roles()->where('slug', 'waiter')->first();

        if (! $waiter) {
            $legacy->update([
                'name' => 'Waiter',
                'slug' => 'waiter',
                'description' => 'Restaurant / outlet POS and bar selling only.',
                'is_system' => true,
            ]);

            return;
        }

        User::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_role_id', $legacy->id)
            ->update(['hotel_role_id' => $waiter->id]);

        $merged = array_values(array_unique(array_merge(
            $waiter->permissionList(),
            $legacy->permissionList()
        )));

        $waiter->update([
            'name' => 'Waiter',
            'description' => 'Restaurant / outlet POS and bar selling only.',
            'permissions' => $merged !== [] ? $merged : [
                'dashboard.view',
                'pos.view',
                'pos.manage',
                'bar.view',
                'bar.manage',
            ],
            'is_system' => true,
        ]);

        $legacy->delete();
    }

    public function resetSystemRole(HotelRole $role): void
    {
        abort_unless($role->is_system, 404);

        $defaults = collect($this->defaultRoleDefinitions())
            ->firstWhere('slug', $role->slug);

        abort_unless($defaults, 404);

        $role->update([
            'name' => $defaults['name'],
            'description' => $defaults['description'],
            'permissions' => $defaults['permissions'],
        ]);
    }

    /** @param  list<string>  $submitted */
    public function sanitizePermissions(array $submitted): array
    {
        $valid = array_flip($this->allPermissionKeys());

        return array_values(array_filter($submitted, fn ($key) => isset($valid[$key])));
    }

    /** @return list<string> */
    public function pmsActionKeys(): array
    {
        return User::pmsActionPermissionKeys();
    }
}
