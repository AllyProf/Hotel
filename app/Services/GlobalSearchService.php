<?php

namespace App\Services;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelConferenceBooking;
use App\Models\HotelGuest;
use App\Models\HotelLostFoundItem;
use App\Models\HotelRoomUnit;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class GlobalSearchService
{
    public function __construct(
        private HotelMenuService $menu,
    ) {}

    /**
     * Live suggestions for the header search (modules first, then records).
     *
     * @return list<array{title: string, subtitle: string, url: string, icon: string, type: string}>
     */
    public function suggest(User $user, string $query, int $limit = 12): array
    {
        $term = trim($query);
        if ($term === '' || mb_strlen($term) < 1) {
            return [];
        }

        $needle = $this->normalize($term);
        if ($needle === '') {
            return [];
        }

        $ranked = [];
        foreach ($this->moduleCatalog($user) as $module) {
            $score = $this->matchScore($needle, $module['haystack'], $module['title']);
            if ($score <= 0) {
                continue;
            }
            $ranked[] = [
                'score' => $score,
                'item' => [
                    'title' => $module['title'],
                    'subtitle' => $module['subtitle'],
                    'url' => $module['url'],
                    'icon' => $module['icon'],
                    'type' => 'module',
                ],
            ];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);

        $suggestions = [];
        $seen = [];
        foreach ($ranked as $row) {
            $url = $row['item']['url'];
            if (isset($seen[$url.$row['item']['title']])) {
                continue;
            }
            $seen[$url.$row['item']['title']] = true;
            $suggestions[] = $row['item'];
            if (count($suggestions) >= $limit) {
                return $suggestions;
            }
        }

        $remaining = max(0, $limit - count($suggestions));
        if ($remaining === 0) {
            return $suggestions;
        }

        if ($user->isPlatformOwner()) {
            foreach ($this->platformRecords($term, $remaining) as $item) {
                $suggestions[] = $item;
            }

            return $suggestions;
        }

        $hotel = $user->hotel;
        if (! $hotel) {
            return $suggestions;
        }

        foreach ($this->hotelRecords($hotel, $term, $remaining) as $item) {
            $suggestions[] = $item;
        }

        return $suggestions;
    }

    /**
     * @return list<array{title: string, subtitle: string, url: string, icon: string, haystack: string}>
     */
    private function moduleCatalog(User $user): array
    {
        if ($user->isPlatformOwner()) {
            return $this->platformModules();
        }

        $hotel = $user->hotel()->with('plan')->first();
        if (! $hotel) {
            return [];
        }

        $byUrl = [];

        // Accessible sidebar destinations (respects plan + permissions).
        foreach ($this->menu->sidebarGroups($hotel, $user) as $group) {
            $groupLabel = (string) ($group['label'] ?? '');
            $groupIcon = (string) ($group['icon'] ?? 'fa fa-cube');
            $groupKey = (string) ($group['key'] ?? '');

            if (($group['type'] ?? 'tree') === 'link' && ! empty($group['url']) && $group['url'] !== '#') {
                $this->pushModule($byUrl, [
                    'title' => $groupLabel,
                    'subtitle' => __('Module'),
                    'url' => $group['url'],
                    'icon' => $groupIcon,
                    'keywords' => [$groupLabel, $groupKey, 'module', 'menu'],
                ]);
            }

            foreach ($group['items'] ?? [] as $item) {
                $url = (string) ($item['url'] ?? '');
                if ($url === '' || $url === '#') {
                    continue;
                }
                $label = (string) ($item['label'] ?? '');
                $this->pushModule($byUrl, [
                    'title' => $label,
                    'subtitle' => $groupLabel !== '' ? $groupLabel : __('Module'),
                    'url' => $url,
                    'icon' => (string) ($item['icon'] ?? $groupIcon),
                    'keywords' => [$label, $groupLabel, $groupKey],
                ]);
            }
        }

        // Full config catalog: English source labels + translations + feature keys
        // so SW/EN (and any locale) both match, and every configured term is findable.
        foreach ($this->configModuleDefs($hotel, $user) as $def) {
            $this->pushModule($byUrl, $def);
        }

        // Plan module cards (feature names / descriptions).
        try {
            foreach ($this->menu->moduleCards($hotel, $user) as $card) {
                $url = (string) ($card['url'] ?? '');
                if ($url === '' || $url === '#' || empty($card['available'])) {
                    continue;
                }
                $this->pushModule($byUrl, [
                    'title' => (string) $card['label'],
                    'subtitle' => __('Module'),
                    'url' => $url,
                    'icon' => (string) ($card['icon'] ?? 'fa fa-cube'),
                    'keywords' => [
                        (string) $card['label'],
                        (string) ($card['key'] ?? ''),
                        (string) ($card['description'] ?? ''),
                        str_replace('_', ' ', (string) ($card['key'] ?? '')),
                    ],
                ]);
            }
        } catch (\Throwable) {
            // ignore card build failures
        }

        return array_values($byUrl);
    }

    /**
     * @return list<array{title: string, subtitle: string, url: string, icon: string, keywords: list<string>}>
     */
    private function configModuleDefs(Hotel $hotel, User $user): array
    {
        $enabled = array_flip($hotel->plan?->enabledFeatureKeys() ?? []);
        $defs = [];

        $groups = array_merge(
            config('hotel_sidebar.groups', []),
            array_filter([config('hotel_sidebar.account_group')])
        );

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $groupLabelEn = (string) ($group['label'] ?? '');
            $groupLabel = $groupLabelEn !== '' ? __($groupLabelEn) : '';
            $groupKey = (string) ($group['key'] ?? '');
            $groupIcon = (string) ($group['icon'] ?? 'fa fa-cube');

            if (($group['type'] ?? null) === 'link') {
                $routeName = $group['route'] ?? null;
                if ($routeName && Route::has($routeName) && $this->configEntryVisible($group, $enabled, $user)) {
                    $defs[] = $this->makeConfigDef(
                        labelEn: $groupLabelEn,
                        groupEn: 'Module',
                        url: route($routeName, is_array($group['route_params'] ?? null) ? $group['route_params'] : []),
                        icon: $groupIcon,
                        extra: [$groupKey]
                    );
                }
            }

            foreach ($group['items'] ?? [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $routeName = $item['route'] ?? null;
                if (! $routeName || ! Route::has($routeName)) {
                    continue;
                }
                if (! $this->configEntryVisible($item, $enabled, $user, $group)) {
                    continue;
                }

                $labelEn = (string) ($item['label'] ?? '');
                $features = array_map(
                    fn ($f) => str_replace('_', ' ', (string) $f),
                    $item['features'] ?? ($group['features'] ?? [])
                );

                $defs[] = $this->makeConfigDef(
                    labelEn: $labelEn,
                    groupEn: $groupLabelEn !== '' ? $groupLabelEn : 'Module',
                    url: route($routeName, is_array($item['route_params'] ?? null) ? $item['route_params'] : []),
                    icon: (string) ($item['icon'] ?? $groupIcon),
                    extra: array_merge([$groupKey, $routeName], $features)
                );
            }
        }

        foreach (config('hotel_modules', []) as $key => $module) {
            if (! is_array($module) || ! empty($module['hidden']) || ! empty($module['coming_soon'])) {
                continue;
            }
            if (! isset($enabled[$key])) {
                continue;
            }
            $routeName = $module['route'] ?? null;
            if (! $routeName || ! Route::has($routeName)) {
                continue;
            }

            $labelEn = (string) ($module['label'] ?? $key);
            $defs[] = $this->makeConfigDef(
                labelEn: $labelEn,
                groupEn: 'Module',
                url: route($routeName),
                icon: (string) ($module['icon'] ?? 'fa fa-cube'),
                extra: [
                    $key,
                    str_replace('_', ' ', (string) $key),
                    (string) ($module['description'] ?? ''),
                ]
            );
        }

        return $defs;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, bool>  $enabled
     * @param  array<string, mixed>|null  $group
     */
    private function configEntryVisible(array $entry, array $enabled, User $user, ?array $group = null): bool
    {
        $features = $entry['features'] ?? ($group['features'] ?? []);
        if (is_array($features) && $features !== []) {
            $ok = false;
            foreach ($features as $feature) {
                if (isset($enabled[$feature])) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                return false;
            }
        }

        $permissions = $entry['permissions'] ?? [];
        if (! is_array($permissions) || $permissions === []) {
            return true;
        }

        return $user->hasAnyPermission($permissions);
    }

    /**
     * @param  list<string>  $extra
     * @return array{title: string, subtitle: string, url: string, icon: string, keywords: list<string>}
     */
    private function makeConfigDef(string $labelEn, string $groupEn, string $url, string $icon, array $extra = []): array
    {
        $title = $labelEn !== '' ? __($labelEn) : $labelEn;
        $subtitle = $groupEn !== '' ? __($groupEn) : __('Module');

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'url' => $url,
            'icon' => $icon,
            'keywords' => array_values(array_filter(array_merge(
                [$labelEn, $title, $groupEn, $subtitle, $this->aliasesFor($labelEn.' '.$groupEn)],
                $extra
            ))),
        ];
    }

    /**
     * @param  array<string, array{title: string, subtitle: string, url: string, icon: string, haystack: string}>  $byUrl
     * @param  array{title: string, subtitle: string, url: string, icon: string, keywords: list<string>|array}  $def
     */
    private function pushModule(array &$byUrl, array $def): void
    {
        $url = (string) ($def['url'] ?? '');
        if ($url === '' || $url === '#') {
            return;
        }

        $title = (string) ($def['title'] ?? '');
        $subtitle = (string) ($def['subtitle'] ?? __('Module'));
        $keywords = $def['keywords'] ?? [];
        if (! is_array($keywords)) {
            $keywords = [(string) $keywords];
        }

        $haystack = $this->normalize(implode(' ', array_merge(
            [$title, $subtitle, $this->aliasesFor($title.' '.$subtitle)],
            $keywords
        )));

        $key = $url.'|'.$title;
        if (isset($byUrl[$key])) {
            $byUrl[$key]['haystack'] = trim($byUrl[$key]['haystack'].' '.$haystack);

            return;
        }

        $byUrl[$key] = [
            'title' => $title,
            'subtitle' => $subtitle,
            'url' => $url,
            'icon' => (string) ($def['icon'] ?? 'fa fa-cube'),
            'haystack' => $haystack,
        ];
    }

    /** @return list<array{title: string, subtitle: string, url: string, icon: string, haystack: string}> */
    private function platformModules(): array
    {
        $defs = [
            ['title' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'fa fa-dashboard', 'group' => 'Platform', 'keywords' => 'dashboard home overview'],
            ['title' => 'Hotels', 'route' => 'admin.hotels.index', 'icon' => 'fa fa-building', 'group' => 'Hotels', 'keywords' => 'hotels properties all hotels'],
            ['title' => 'All Hotels', 'route' => 'admin.hotels.index', 'icon' => 'fa fa-list', 'group' => 'Hotels', 'keywords' => 'hotels properties list'],
            ['title' => 'Create Hotel', 'route' => 'admin.hotels.create', 'icon' => 'fa fa-plus', 'group' => 'Hotels', 'keywords' => 'create hotel add property'],
            ['title' => 'Subscriptions', 'route' => 'admin.plans.index', 'icon' => 'fa fa-credit-card', 'group' => 'Hotels', 'keywords' => 'plans subscriptions billing'],
            ['title' => 'Billing', 'route' => 'admin.payments.index', 'icon' => 'fa fa-money', 'group' => 'Billing', 'keywords' => 'billing payments'],
            ['title' => 'Payments', 'route' => 'admin.payments.index', 'icon' => 'fa fa-file-text-o', 'group' => 'Billing', 'keywords' => 'payments invoices billing'],
            ['title' => 'Usage Monitor', 'route' => 'admin.usage.index', 'icon' => 'fa fa-heartbeat', 'group' => 'Billing', 'keywords' => 'usage monitor'],
            ['title' => 'Support', 'route' => 'admin.support-tickets.index', 'icon' => 'fa fa-ticket', 'group' => 'Support', 'keywords' => 'support tickets help'],
            ['title' => 'All tickets', 'route' => 'admin.support-tickets.index', 'icon' => 'fa fa-list', 'group' => 'Support', 'keywords' => 'support tickets'],
            ['title' => 'New ticket', 'route' => 'admin.support-tickets.create', 'icon' => 'fa fa-plus', 'group' => 'Support', 'keywords' => 'new ticket support'],
            ['title' => 'Insights', 'route' => 'admin.reports.index', 'icon' => 'fa fa-bar-chart', 'group' => 'Insights', 'keywords' => 'insights reports'],
            ['title' => 'Reports', 'route' => 'admin.reports.index', 'icon' => 'fa fa-bar-chart', 'group' => 'Insights', 'keywords' => 'reports analytics'],
            ['title' => 'Regional Report', 'route' => 'admin.reports.regional', 'icon' => 'fa fa-map-marker', 'group' => 'Insights', 'keywords' => 'regional report'],
            ['title' => 'Registration Funnel', 'route' => 'admin.reports.funnel', 'icon' => 'fa fa-filter', 'group' => 'Insights', 'keywords' => 'funnel registration'],
            ['title' => 'Pipeline', 'route' => 'admin.demo-leads.index', 'icon' => 'fa fa-envelope', 'group' => 'Pipeline', 'keywords' => 'pipeline leads'],
            ['title' => 'Demo Leads', 'route' => 'admin.demo-leads.index', 'icon' => 'fa fa-list', 'group' => 'Pipeline', 'keywords' => 'demo leads'],
            ['title' => 'Add demo lead', 'route' => 'admin.demo-leads.create', 'icon' => 'fa fa-plus', 'group' => 'Pipeline', 'keywords' => 'add demo lead'],
            ['title' => 'System', 'route' => 'admin.settings.index', 'icon' => 'fa fa-cogs', 'group' => 'System', 'keywords' => 'system settings'],
            ['title' => 'Settings', 'route' => 'admin.settings.index', 'icon' => 'fa fa-cog', 'group' => 'System', 'keywords' => 'settings configuration'],
            ['title' => 'Integrations', 'route' => 'admin.settings.index', 'params' => ['tab' => 'integrations'], 'icon' => 'fa fa-plug', 'group' => 'System', 'keywords' => 'integrations api'],
            ['title' => 'Activity Logs', 'route' => 'admin.activity-logs.index', 'icon' => 'fa fa-history', 'group' => 'System', 'keywords' => 'activity logs audit'],
            ['title' => 'Profile', 'route' => 'profile.edit', 'icon' => 'fa fa-user', 'group' => 'Account', 'keywords' => 'profile account'],
        ];

        $byUrl = [];
        foreach ($defs as $def) {
            if (! Route::has($def['route'])) {
                continue;
            }
            $titleEn = $def['title'];
            $groupEn = $def['group'];
            $this->pushModule($byUrl, [
                'title' => __($titleEn),
                'subtitle' => __($groupEn),
                'url' => route($def['route'], $def['params'] ?? []),
                'icon' => $def['icon'],
                'keywords' => [$titleEn, $groupEn, $def['keywords'], __($titleEn), __($groupEn)],
            ]);
        }

        return array_values($byUrl);
    }

    private function aliasesFor(string $text): string
    {
        $map = [
            'reservation' => 'booking reserve bookings reservations uhifadhi',
            'guests' => 'guest guests crm wageni customer customers',
            'settings' => 'setting settings config configuration mipangilio',
            'dashboard' => 'dash home overview dashibodi',
            'rooms' => 'room rooms unit units bed',
            'staff' => 'staff employee employees hr team wafanyakazi',
            'check-in' => 'checkin check in arrival',
            'check-out' => 'checkout check out departure',
            'lost & found' => 'lost found lostfound',
            'mapping setup' => 'ota mapping channel mapping',
            'channel manager' => 'ota channel cm rates inventory',
            'booking engine' => 'website be direct booking',
            'housekeeping' => 'hk housekeeping maintenance',
            'maintenance & hk' => 'hk housekeeping maintenance',
            'point of sale' => 'pos restaurant outlet',
            'pos' => 'point of sale restaurant',
            'accounts' => 'accounting finance ledger',
            'expenses' => 'expense spending accounting',
            'security' => 'guard cctv patrol incident visitor',
            'reports' => 'report analytics insights',
            'companies' => 'company corporate',
            'conference' => 'event events banquet meeting',
            'laundry' => 'wash dry cleaning',
            'notifications' => 'alerts bell notify',
            'invitations' => 'invite invites',
            'branches' => 'branch locations chain',
            'roles & permissions' => 'roles permissions access acl',
            'payment gateway' => 'payments gateway stripe pesapal',
            'website config' => 'website configuration branding',
        ];

        $norm = $this->normalize($text);
        $bits = [];
        foreach ($map as $key => $aliases) {
            if (str_contains($norm, $this->normalize($key))) {
                $bits[] = $aliases;
            }
        }

        return implode(' ', $bits);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value);
        $value = str_replace(['&', '/', '-', '_', '.'], ' ', $value);
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function matchScore(string $needle, string $haystack, string $title): int
    {
        if ($haystack === '' || $needle === '') {
            return 0;
        }

        $titleNorm = $this->normalize($title);
        if ($titleNorm === $needle) {
            return 100;
        }
        if (str_starts_with($titleNorm, $needle)) {
            return 90;
        }
        if (str_contains($titleNorm, $needle)) {
            return 80;
        }
        if (str_contains($haystack, $needle)) {
            return 60;
        }

        // All meaningful query tokens must appear as whole words.
        $tokens = array_values(array_filter(
            explode(' ', $needle),
            fn (string $token) => mb_strlen($token) >= 2
        ));
        if ($tokens === []) {
            return 0;
        }

        $words = array_flip(explode(' ', $haystack));
        foreach ($tokens as $token) {
            if (isset($words[$token])) {
                continue;
            }

            // Short tokens must be exact words ("in" must not match inside "mapping").
            if (mb_strlen($token) <= 2) {
                return 0;
            }

            // Longer tokens may match a word prefix ("reserv" → reservation).
            $prefixHit = false;
            foreach (array_keys($words) as $word) {
                if (str_starts_with((string) $word, $token)) {
                    $prefixHit = true;
                    break;
                }
            }
            if (! $prefixHit) {
                return 0;
            }
        }

        return 40;
    }

    /** @return list<array{title: string, subtitle: string, url: string, icon: string, type: string}> */
    private function platformRecords(string $term, int $limit): array
    {
        $like = '%'.$term.'%';

        return $this->safeItems(function () use ($like, $limit) {
            return Hotel::query()
                ->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('display_name', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->orderBy('name')
                ->limit($limit)
                ->get()
                ->map(fn (Hotel $hotel) => [
                    'title' => $hotel->display_name ?: $hotel->name,
                    'subtitle' => trim(implode(' · ', array_filter([$hotel->city, $hotel->email]))),
                    'url' => route('admin.hotels.index'),
                    'icon' => 'fa fa-building',
                    'type' => 'record',
                ])
                ->all();
        });
    }

    /** @return list<array{title: string, subtitle: string, url: string, icon: string, type: string}> */
    private function hotelRecords(Hotel $hotel, string $term, int $limit): array
    {
        $like = '%'.$term.'%';
        $hotelId = $hotel->id;
        $out = [];

        $chunks = [
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return CmReservation::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('booking_id', 'like', $like)
                            ->orWhere('guest_first_name', 'like', $like)
                            ->orWhere('guest_last_name', 'like', $like);
                    })
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(function (CmReservation $r) {
                        $guest = trim(($r->guest_first_name ?? '').' '.($r->guest_last_name ?? ''));

                        return [
                            'title' => $r->booking_id ?: __('Reservation #:id', ['id' => $r->id]),
                            'subtitle' => $guest !== '' ? $guest : __('Reservation'),
                            'url' => Route::has('hotel.reservations.show') ? route('hotel.reservations.show', $r) : route('hotel.reservations.index'),
                            'icon' => 'fa fa-calendar',
                            'type' => 'record',
                        ];
                    })
                    ->all();
            }),
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return HotelGuest::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(fn (HotelGuest $g) => [
                        'title' => $g->name,
                        'subtitle' => $g->email ?: ($g->phone ?: __('Guest')),
                        'url' => route('hotel.guests.index', ['search' => $g->name]),
                        'icon' => 'fa fa-user',
                        'type' => 'record',
                    ])
                    ->all();
            }),
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return HotelRoomUnit::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('room_number', 'like', $like)
                            ->orWhere('label', 'like', $like);
                    })
                    ->orderBy('room_number')
                    ->limit($limit)
                    ->get()
                    ->map(fn (HotelRoomUnit $u) => [
                        'title' => $u->label ?: $u->room_number,
                        'subtitle' => __('Room'),
                        'url' => route('hotel.room-view'),
                        'icon' => 'fa fa-bed',
                        'type' => 'record',
                    ])
                    ->all();
            }),
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return User::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('employee_id', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(fn (User $u) => [
                        'title' => $u->name,
                        'subtitle' => $u->email ?: __('Staff'),
                        'url' => Route::has('hotel.staff.show') ? route('hotel.staff.show', $u) : route('hotel.staff.index'),
                        'icon' => 'fa fa-id-badge',
                        'type' => 'record',
                    ])
                    ->all();
            }),
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return HotelLostFoundItem::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('item_name', 'like', $like)
                            ->orWhere('guest_name', 'like', $like)
                            ->orWhere('reference_no', 'like', $like);
                    })
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn (HotelLostFoundItem $item) => [
                        'title' => $item->item_name ?: __('Lost & Found'),
                        'subtitle' => $item->reference_no ?: __('Lost & Found'),
                        'url' => route('hotel.lost-found.index'),
                        'icon' => 'fa fa-search',
                        'type' => 'record',
                    ])
                    ->all();
            }),
            $this->safeItems(function () use ($hotelId, $like, $limit) {
                return HotelConferenceBooking::query()
                    ->where('hotel_id', $hotelId)
                    ->where(function ($q) use ($like) {
                        $q->where('event_name', 'like', $like)
                            ->orWhere('booking_no', 'like', $like)
                            ->orWhere('guest_name', 'like', $like);
                    })
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn (HotelConferenceBooking $b) => [
                        'title' => $b->event_name ?: ($b->booking_no ?: __('Event')),
                        'subtitle' => __('Events'),
                        'url' => Route::has('hotel.conference.show') ? route('hotel.conference.show', $b) : route('hotel.conference.index'),
                        'icon' => 'fa fa-users',
                        'type' => 'record',
                    ])
                    ->all();
            }),
        ];

        foreach ($chunks as $chunk) {
            foreach ($chunk as $item) {
                $out[] = $item;
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }

        return $out;
    }

    private function safeItems(callable $callback): array
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return [];
        }
    }
}
