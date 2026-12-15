<?php

/**
 * Org-chart department types that overlay product modules.
 * Modules listed here are navigation shortcuts — they are not replaced.
 */
return [
    'types' => [
        'front_office' => [
            'label' => 'Front Office & Reception',
            'modules' => ['pms', 'operations'],
            'links' => [
                ['label' => 'Dashboard', 'route' => 'hotel.dashboard'],
                ['label' => 'Stay View', 'route' => 'hotel.stay-view'],
                ['label' => 'Rooms View', 'route' => 'hotel.room-view'],
                ['label' => 'Reservations', 'route' => 'hotel.reservations.index'],
                ['label' => 'Check-in', 'route' => 'hotel.check-in.index'],
                ['label' => 'Check-out', 'route' => 'hotel.check-out.index'],
                ['label' => 'Guests', 'route' => 'hotel.guests.index'],
                ['label' => 'Companies', 'route' => 'hotel.companies.index'],
                ['label' => 'Cashier Shifts', 'route' => 'hotel.cashier-shifts.index'],
                ['label' => 'Guest Requests', 'route' => 'hotel.guest-services.index'],
                ['label' => 'Hotel Services', 'route' => 'hotel.services.index'],
                ['label' => 'Conference', 'route' => 'hotel.conference.index'],
                ['label' => 'Swimming Pool', 'route' => 'hotel.swimming.index'],
                ['label' => 'Lost & Found', 'route' => 'hotel.lost-found.index'],
                ['label' => 'Front Desk Reports', 'route' => 'hotel.reports.index'],
            ],
        ],
        'housekeeping' => [
            'label' => 'Housekeeping',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'Housekeeping & Maintenance', 'route' => 'hotel.maintenance-hk.index'],
                ['label' => 'Linen Plant', 'route' => 'hotel.linen.index'],
                ['label' => 'Lost & Found', 'route' => 'hotel.lost-found.index'],
            ],
        ],
        'food_beverage' => [
            'label' => 'Food & Beverage',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'POS', 'route' => 'hotel.pos.index'],
                ['label' => 'Kitchen', 'route' => 'hotel.pos.kitchen'],
                ['label' => 'Bar', 'route' => 'hotel.bar.index'],
            ],
        ],
        'finance' => [
            'label' => 'Finance & Accounting',
            'modules' => ['erp', 'pms'],
            'links' => [
                ['label' => 'Accounts', 'route' => 'hotel.accounts.index'],
                ['label' => 'Expenses', 'route' => 'hotel.expenses.index'],
                ['label' => 'Night Audit', 'route' => 'hotel.night-audit.index'],
                ['label' => 'City Ledger', 'route' => 'hotel.city-ledger.index'],
                ['label' => 'Cashier Shifts', 'route' => 'hotel.cashier-shifts.index'],
            ],
        ],
        'security' => [
            'label' => 'Security & Surveillance',
            'modules' => ['physical_security'],
            'links' => [
                ['label' => 'Security Dashboard', 'route' => 'hotel.security.dashboard'],
                ['label' => 'Personnel', 'route' => 'hotel.security.personnel.index'],
                ['label' => 'Guard Shifts', 'route' => 'hotel.security.shifts.index'],
                ['label' => 'Patrols & Checkpoints', 'route' => 'hotel.security.patrols.index'],
                ['label' => 'Visitors', 'route' => 'hotel.security.visitors.index'],
                ['label' => 'Access Control', 'route' => 'hotel.security.access.index'],
                ['label' => 'CCTV & Devices', 'route' => 'hotel.security.devices.index'],
                ['label' => 'Incidents', 'route' => 'hotel.security.incidents.index'],
                ['label' => 'Emergency Alerts', 'route' => 'hotel.security.alerts.index'],
                ['label' => 'Lost & Found', 'route' => 'hotel.lost-found.index'],
                ['label' => 'Security Reports', 'route' => 'hotel.security.reports.index'],
            ],
        ],
        'human_resources' => [
            'label' => 'Human Resources',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'HR', 'route' => 'hotel.hr.index'],
                ['label' => 'Staff', 'route' => 'hotel.staff.index'],
                ['label' => 'Roles', 'route' => 'hotel.roles.index'],
            ],
        ],
        'maintenance' => [
            'label' => 'Maintenance & Engineering',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'Housekeeping & Maintenance', 'route' => 'hotel.maintenance-hk.index'],
                ['label' => 'IT Tickets', 'route' => 'hotel.it.tickets.index'],
            ],
        ],
        'procurement' => [
            'label' => 'Procurement & Stores',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'Central Stores', 'route' => 'hotel.stores.index'],
                ['label' => 'Department Stores', 'route' => 'hotel.department-stores.index'],
                ['label' => 'Reception Procurement', 'route' => 'hotel.reception.index'],
            ],
        ],
        'sales_marketing' => [
            'label' => 'Sales & Marketing',
            'modules' => ['analytics', 'booking_engine'],
            'links' => [
                ['label' => 'CRM', 'route' => 'hotel.crm.index'],
                ['label' => 'Hotel Performance', 'route' => 'hotel.analytics.hotel-performance'],
                ['label' => 'Booking Engine', 'route' => 'hotel.booking-engine.live-link'],
                ['label' => 'Channel Live Bookings', 'route' => 'hotel.channel-manager.live-bookings'],
            ],
        ],
        'laundry' => [
            'label' => 'Laundry Operations',
            'modules' => ['operations', 'erp'],
            'links' => [
                ['label' => 'Guest Laundry', 'route' => 'hotel.laundry.index'],
                ['label' => 'Linen Plant', 'route' => 'hotel.linen.index'],
            ],
        ],
        'general_management' => [
            'label' => 'General Management',
            'modules' => ['pms', 'operations'],
            'links' => [
                ['label' => 'Dashboard', 'route' => 'hotel.dashboard'],
                ['label' => 'Approvals', 'route' => 'hotel.ops.approvals.index'],
                ['label' => 'Ops Tasks', 'route' => 'hotel.ops.tasks.index'],
                ['label' => 'Departments', 'route' => 'hotel.departments.index'],
            ],
        ],
        'it_systems' => [
            'label' => 'IT & Systems',
            'modules' => ['erp'],
            'links' => [
                ['label' => 'IT Tickets', 'route' => 'hotel.it.tickets.index'],
                ['label' => 'Settings', 'route' => 'hotel.settings.index'],
            ],
        ],
    ],

    /** Sidebar icons for dynamic department submodules (Font Awesome 4). */
    'sidebar_icons' => [
        'front_office' => 'fa fa-desktop',
        'housekeeping' => 'fa fa-home',
        'food_beverage' => 'fa fa-cutlery',
        'finance' => 'fa fa-calculator',
        'security' => 'fa fa-shield',
        'human_resources' => 'fa fa-users',
        'maintenance' => 'fa fa-wrench',
        'procurement' => 'fa fa-archive',
        'sales_marketing' => 'fa fa-line-chart',
        'laundry' => 'fa fa-shirtsinbulk',
        'general_management' => 'fa fa-briefcase',
        'it_systems' => 'fa fa-laptop',
    ],

    /**
     * Optional starter names only. Never auto-created.
     * Hotel owners build their own org chart; they may import these once if useful.
     * `type` optionally maps module shortcuts when chosen.
     */
    'suggested_templates' => [
        ['code' => 'FO', 'name' => 'Front desk', 'type' => 'front_office'],
        ['code' => 'HK', 'name' => 'Housekeeping', 'type' => 'housekeeping'],
        ['code' => 'FB', 'name' => 'Food & beverage', 'type' => 'food_beverage'],
        ['code' => 'FIN', 'name' => 'Finance', 'type' => 'finance'],
        ['code' => 'SEC', 'name' => 'Security', 'type' => 'security'],
        ['code' => 'HR', 'name' => 'Human resources', 'type' => 'human_resources'],
        ['code' => 'ENG', 'name' => 'Maintenance', 'type' => 'maintenance'],
        ['code' => 'STO', 'name' => 'Procurement & stores', 'type' => 'procurement'],
        ['code' => 'SAL', 'name' => 'Sales & marketing', 'type' => 'sales_marketing'],
        ['code' => 'LAU', 'name' => 'Laundry', 'type' => 'laundry'],
        ['code' => 'GM', 'name' => 'Management', 'type' => 'general_management'],
        ['code' => 'IT', 'name' => 'IT & systems', 'type' => 'it_systems'],
    ],

    /** @deprecated Use suggested_templates */
    'default_catalog' => [
        ['code' => 'FO', 'name' => 'Front desk', 'type' => 'front_office'],
        ['code' => 'HK', 'name' => 'Housekeeping', 'type' => 'housekeeping'],
        ['code' => 'FB', 'name' => 'Food & beverage', 'type' => 'food_beverage'],
        ['code' => 'FIN', 'name' => 'Finance', 'type' => 'finance'],
        ['code' => 'SEC', 'name' => 'Security', 'type' => 'security'],
        ['code' => 'HR', 'name' => 'Human resources', 'type' => 'human_resources'],
        ['code' => 'ENG', 'name' => 'Maintenance', 'type' => 'maintenance'],
        ['code' => 'STO', 'name' => 'Procurement & stores', 'type' => 'procurement'],
        ['code' => 'SAL', 'name' => 'Sales & marketing', 'type' => 'sales_marketing'],
        ['code' => 'LAU', 'name' => 'Laundry', 'type' => 'laundry'],
        ['code' => 'GM', 'name' => 'Management', 'type' => 'general_management'],
        ['code' => 'IT', 'name' => 'IT & systems', 'type' => 'it_systems'],
    ],

    /** Maps ops/guest-service department keys → department type */
    'ops_department_aliases' => [
        'front_desk' => 'front_office',
        'housekeeping' => 'housekeeping',
        'maintenance' => 'maintenance',
        'f_and_b' => 'food_beverage',
        'concierge' => 'front_office',
        'security' => 'security',
        'stores' => 'procurement',
        'procurement' => 'procurement',
        'management' => 'general_management',
    ],
];
