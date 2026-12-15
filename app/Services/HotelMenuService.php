<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelDepartment;
use App\Models\User;
use App\Services\Departments\DepartmentOrgService;

class HotelMenuService
{
    public function __construct(
        private PlanFeatureService $features,
        private DepartmentOrgService $departments,
    ) {}

    /** @return list<array<string, mixed>> */
    public function sidebarGroups(Hotel $hotel, ?User $user = null): array
    {
        $user ??= auth()->user();
        $enabled = array_flip($hotel->plan?->enabledFeatureKeys() ?? []);
        $capabilities = array_flip($hotel->plan?->enabledCapabilityKeys() ?? []);
        $groups = [];

        foreach (config('hotel_sidebar.groups', []) as $group) {
            $built = match ($group['dynamic'] ?? null) {
                'departments' => $this->buildDepartmentsGroup($group, $enabled, $hotel, $user),
                'dashboard' => $this->buildDashboardGroup($group, $enabled, $capabilities, $hotel, $user),
                default => (($group['type'] ?? null) === 'link')
                    ? $this->buildLinkGroup($group, $enabled, $hotel, $user)
                    : $this->buildGroup($group, $enabled, $capabilities, $hotel, $user),
            };

            if ($built !== null) {
                $groups[] = $built;
            }
        }

        $account = config('hotel_sidebar.account_group');
        if (is_array($account) && $account !== []) {
            $accountBuilt = $this->buildAccountGroup($account, $enabled, $capabilities, $hotel, $user);
            if ($accountBuilt !== null) {
                $groups[] = $accountBuilt;
            }
        }

        return $groups;
    }

    /** @return list<array{key: string, label: string, icon: string, url: string, route_is: ?string, active: bool, description: string, available: bool, getting_started: int}> */
    public function moduleCards(Hotel $hotel, ?User $user = null): array
    {
        $user ??= auth()->user();
        $modules = config('hotel_modules', []);
        $enabled = array_flip($hotel->plan?->enabledFeatureKeys() ?? []);
        $cards = [];

        foreach ($modules as $key => $module) {
            if (! empty($module['hidden']) || ! empty($module['coming_soon'])) {
                continue;
            }

            if (! isset($enabled[$key])) {
                continue;
            }

            if (! $this->userMayAccess($user, $module['permissions'] ?? [])) {
                continue;
            }

            $routeName = $module['route'] ?? null;
            $routeIs = $module['route_is'] ?? null;

            $cards[] = [
                'key' => $key,
                'label' => __((string) ($module['label'] ?? $this->features->label($key))),
                'icon' => $module['icon'] ?? 'fa fa-circle-o',
                'url' => $routeName ? route($routeName) : '#',
                'route_is' => $routeIs,
                'active' => $routeIs ? request()->routeIs($routeIs) : false,
                'description' => $module['description'] ?? '',
                'available' => ! empty($routeName),
                'getting_started' => $module['getting_started'] ?? 99,
            ];
        }

        return $cards;
    }

    /** @return list<array{title: string, description: string, url: string, icon: string, step: int, available: bool, key: string}> */
    public function gettingStartedSteps(Hotel $hotel, ?User $user = null): array
    {
        $cards = $this->moduleCards($hotel, $user);
        usort($cards, fn ($a, $b) => $a['getting_started'] <=> $b['getting_started']);

        $steps = [];
        $stepNumber = 1;

        foreach ($cards as $card) {
            if ($card['key'] === 'groups_chain_hotels_system' && $hotel->branches()->exists()) {
                continue;
            }

            $url = $card['available'] ? $card['url'] : '#';

            if ($card['key'] === 'groups_chain_hotels_system' && $hotel->canAddBranch()) {
                $url = route('hotel.branches.create');
            }

            $steps[] = [
                'step' => $stepNumber++,
                'key' => $card['key'],
                'title' => $card['key'] === 'groups_chain_hotels_system' && ! $hotel->branches()->exists()
                    ? 'Add your first branch'
                    : 'Set up '.$card['label'],
                'description' => $card['description'],
                'url' => $url,
                'icon' => $card['icon'],
                'available' => $card['available'] || ($card['key'] === 'groups_chain_hotels_system' && $hotel->canAddBranch()),
            ];

            if (count($steps) >= 3) {
                break;
            }
        }

        return $steps;
    }

    /**
     * @param  array<string, bool>  $enabled
     * @param  array<string, bool>  $capabilities
     */
    private function buildGroup(array $group, array $enabled, array $capabilities, Hotel $hotel, ?User $user): ?array
    {
        if (! $this->hasAnyFeature($enabled, $group['features'] ?? [])) {
            return null;
        }

        if (! $this->userMayAccess($user, $group['permissions'] ?? [])) {
            return null;
        }

        $items = [];
        foreach ($group['items'] ?? [] as $item) {
            if (! $this->itemVisible($item, $enabled, $capabilities, $hotel, $user)) {
                continue;
            }

            $items[] = $this->buildItem($item);
        }

        if ($items === []) {
            return null;
        }

        $expanded = collect($items)->contains(fn ($item) => $item['active']);

        return [
            'key' => $group['key'],
            'label' => __((string) $group['label']),
            'icon' => $group['icon'],
            'expanded' => $expanded,
            'active' => $expanded,
            'items' => $items,
        ];
    }

    /**
     * Top-level single link (Dashboard, Notifications).
     *
     * @param  array<string, bool>  $enabled
     */
    private function buildLinkGroup(array $group, array $enabled, Hotel $hotel, ?User $user): ?array
    {
        if (! $this->hasAnyFeature($enabled, $group['features'] ?? [])) {
            return null;
        }

        if (! $this->userMayAccess($user, $group['permissions'] ?? [])) {
            return null;
        }

        $routeName = $group['route'] ?? null;
        if (! $routeName || ! \Illuminate\Support\Facades\Route::has($routeName)) {
            return null;
        }

        $itemPermissions = $group['item_permissions'] ?? ($group['permissions'] ?? []);
        if (! $this->userMayAccess($user, $itemPermissions)) {
            return null;
        }

        $routeIs = $group['route_is'] ?? $routeName;
        $active = $routeIs ? request()->routeIs($routeIs) : false;

        return [
            'key' => $group['key'],
            'label' => __((string) $group['label']),
            'icon' => $group['icon'],
            'type' => 'link',
            'url' => route($routeName, is_array($group['route_params'] ?? null) ? $group['route_params'] : []),
            'route_is' => $routeIs,
            'expanded' => false,
            'active' => $active,
            'items' => [],
        ];
    }

    /**
     * @param  array<string, bool>  $enabled
     * @param  array<string, bool>  $capabilities
     */
    private function buildDashboardGroup(array $group, array $enabled, array $capabilities, Hotel $hotel, ?User $user): ?array
    {
        $built = $this->buildGroup($group, $enabled, $capabilities, $hotel, $user);
        if ($built === null) {
            return null;
        }

        $departmentId = (int) ($user?->hotel_department_id ?? 0);
        if ($departmentId > 0 && $user && (int) $user->hotel_id === (int) $hotel->id) {
            $department = HotelDepartment::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($departmentId)
                ->first();

            if ($department) {
                $routeDept = request()->route('department');
                $routeDeptId = $routeDept instanceof HotelDepartment
                    ? (int) $routeDept->id
                    : (int) $routeDept;
                $active = request()->routeIs('hotel.departments.show')
                    && $routeDeptId === (int) $department->id;

                $built['items'][] = [
                    'label' => __('My department'),
                    'icon' => 'fa fa-building-o',
                    'url' => route('hotel.departments.show', $department),
                    'route_is' => 'hotel.departments.show',
                    'active' => $active,
                    'available' => true,
                    'permissions' => ['dashboard.view'],
                ];

                $built['expanded'] = collect($built['items'])->contains(fn ($item) => $item['active']);
                $built['active'] = $built['expanded'];
            }
        }

        return $built;
    }

    /**
     * Org departments as sidebar submodules under a single Departments parent.
     *
     * @param  array<string, bool>  $enabled
     */
    private function buildDepartmentsGroup(array $group, array $enabled, Hotel $hotel, ?User $user): ?array
    {
        if (! $this->hasAnyFeature($enabled, $group['features'] ?? [])) {
            return null;
        }

        if (! $this->userMayAccess($user, $group['permissions'] ?? [])) {
            return null;
        }

        $icons = config('hotel_departments.sidebar_icons', []);
        $items = [];

        $overviewActive = request()->routeIs('hotel.departments.index');
        $items[] = [
            'label' => __('All departments'),
            'icon' => 'fa fa-th-large',
            'url' => route('hotel.departments.index'),
            'route_is' => 'hotel.departments.index',
            'active' => $overviewActive,
            'available' => true,
            'permissions' => $group['permissions'] ?? [],
        ];

        $currentDepartmentId = null;
        if (request()->routeIs('hotel.departments.*')) {
            $param = request()->route('department');
            $currentDepartmentId = $param instanceof HotelDepartment
                ? (int) $param->id
                : (int) $param;
        }

        foreach ($this->departments->listDepartments($hotel) as $department) {
            $type = (string) ($department->department_type ?: '');
            $active = $currentDepartmentId !== null && $currentDepartmentId === (int) $department->id;

            $items[] = [
                'label' => $department->name,
                'icon' => $icons[$type] ?? ($group['item_icon'] ?? 'fa fa-building-o'),
                'url' => route('hotel.departments.show', $department),
                'route_is' => 'hotel.departments.show',
                'active' => $active,
                'available' => true,
                'permissions' => $group['permissions'] ?? [],
            ];
        }

        if ($items === []) {
            return null;
        }

        $expanded = collect($items)->contains(fn ($item) => $item['active'])
            || request()->routeIs('hotel.departments.*');

        return [
            'key' => $group['key'],
            'label' => __((string) $group['label']),
            'icon' => $group['icon'],
            'expanded' => $expanded,
            'active' => $expanded,
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, bool>  $enabled
     * @param  array<string, bool>  $capabilities
     */
    private function buildAccountGroup(array $group, array $enabled, array $capabilities, Hotel $hotel, ?User $user): ?array
    {
        $items = [];

        foreach ($group['items'] ?? [] as $item) {
            if (! $this->itemVisible($item, $enabled, $capabilities, $hotel, $user)) {
                continue;
            }

            $items[] = $this->buildItem($item);
        }

        if ($items === []) {
            return null;
        }

        $expanded = collect($items)->contains(fn ($item) => $item['active']);

        return [
            'key' => $group['key'],
            'label' => __((string) $group['label']),
            'icon' => $group['icon'],
            'expanded' => $expanded,
            'active' => $expanded,
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, bool>  $enabled
     * @param  array<string, bool>  $capabilities
     */
    private function itemVisible(array $item, array $enabled, array $capabilities, Hotel $hotel, ?User $user): bool
    {
        $routeName = $item['route'] ?? null;
        if ($routeName && ! \Illuminate\Support\Facades\Route::has($routeName)) {
            return false;
        }

        if (! empty($item['features']) && ! $this->hasAnyFeature($enabled, $item['features'])) {
            return false;
        }

        // Capabilities enforce separation of power inside a module
        if (! empty($item['capabilities'])) {
            $ok = false;
            foreach ((array) $item['capabilities'] as $capability) {
                // Prefer live plan check so module+capability both apply
                if ($hotel->hasCapability((string) $capability) || isset($capabilities[$capability])) {
                    // isset alone is not enough — re-check with module gate
                    if ($hotel->hasCapability((string) $capability)) {
                        $ok = true;
                        break;
                    }
                }
            }
            if (! $ok) {
                return false;
            }
        }

        return $this->userMayAccess($user, $item['permissions'] ?? []);
    }

    /** @return array<string, mixed> */
    private function buildItem(array $item): array
    {
        $routeIs = $item['route_is'] ?? null;
        $routeName = $item['route'] ?? null;
        $routeParams = is_array($item['route_params'] ?? null) ? $item['route_params'] : [];
        $active = $routeIs ? request()->routeIs($routeIs) : false;

        if ($active && $routeParams !== []) {
            foreach ($routeParams as $key => $value) {
                if ((string) request()->query((string) $key, '') !== (string) $value) {
                    $active = false;
                    break;
                }
            }
        }

        return [
            'label' => __((string) $item['label']),
            'icon' => $item['icon'] ?? 'fa fa-circle-o',
            'url' => $routeName ? route($routeName, $routeParams) : '#',
            'route_is' => $routeIs,
            'active' => $active,
            'available' => ! empty($routeName),
            'permissions' => $item['permissions'] ?? [],
        ];
    }

    /** @param  list<string>  $permissions */
    private function userMayAccess(?User $user, array $permissions): bool
    {
        if ($permissions === []) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->hasAnyPermission($permissions);
    }

    /** @param  array<string, bool>  $enabled */
    private function hasAnyFeature(array $enabled, array $features): bool
    {
        if ($features === []) {
            return true;
        }

        foreach ($features as $feature) {
            if (isset($enabled[$feature])) {
                return true;
            }
        }

        return false;
    }
}
