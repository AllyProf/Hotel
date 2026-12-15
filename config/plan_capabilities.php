<?php

/**
 * Plan capabilities = separation of power inside modules.
 * Modules (plan_features) turn a product area on/off.
 * Capabilities decide how deep that area goes per subscription tier.
 *
 * Rule: Hotel::hasCapability(key) requires:
 *  1) parent module feature enabled on the plan, AND
 *  2) capability key listed on plan.capabilities
 */
return [
    'catalog' => [
        // —— PMS / Front office ——
        'pms.core' => [
            'label' => 'Front desk core (reservations, check-in/out, stay view)',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.folio_ledger' => [
            'label' => 'Auditable guest folio ledger',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.night_audit' => [
            'label' => 'Night audit & business date close',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.closed_day_lock' => [
            'label' => 'Lock folios/payments on closed business days',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.city_ledger' => [
            'label' => 'City ledger / company receivables rigor',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.shift_handover' => [
            'label' => 'Cashier shift open/close & handover',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],
        'pms.advanced_groups' => [
            'label' => 'Advanced group / company / complimentary flows',
            'module' => 'property_management_system',
            'group' => 'PMS',
        ],

        // —— Booking engine ——
        'be.core' => [
            'label' => 'Direct booking page & live link',
            'module' => 'booking_engine_website',
            'group' => 'Booking Engine',
        ],
        'be.coupons' => [
            'label' => 'BE promo coupons & usage limits',
            'module' => 'booking_engine_website',
            'group' => 'Booking Engine',
        ],
        'be.deposits' => [
            'label' => 'Deposit collection on direct bookings',
            'module' => 'booking_engine_website',
            'group' => 'Booking Engine',
        ],

        // —— Channel manager ——
        'cm.core' => [
            'label' => 'OTA rate/room sync & live bookings',
            'module' => 'channel_manager',
            'group' => 'Channel Manager',
        ],
        'cm.bulk_update' => [
            'label' => 'Bulk rate & inventory updates',
            'module' => 'channel_manager',
            'group' => 'Channel Manager',
        ],
        'cm.ota_content' => [
            'label' => 'OTA content / mapping advanced tools',
            'module' => 'channel_manager',
            'group' => 'Channel Manager',
        ],

        // —— Revenue / analytics ——
        'analytics.performance' => [
            'label' => 'Hotel performance dashboard',
            'module' => 'revenue_management_software',
            'group' => 'Analytics',
        ],
        'analytics.daily_report' => [
            'label' => 'Daily operations report',
            'module' => 'revenue_management_software',
            'group' => 'Analytics',
        ],
        'analytics.trend' => [
            'label' => 'Trend analysis',
            'module' => 'revenue_management_software',
            'group' => 'Analytics',
        ],
        'analytics.pickup' => [
            'label' => 'Pickup report',
            'module' => 'revenue_management_software',
            'group' => 'Analytics',
        ],
        'analytics.dynamic_pricing' => [
            'label' => 'Dynamic pricing recommendations',
            'module' => 'revenue_management_software',
            'group' => 'Analytics',
        ],

        // —— ERP depth ——
        'pos.core' => [
            'label' => 'POS & bar selling',
            'module' => 'point_of_sale_system',
            'group' => 'POS',
        ],
        'pos.folio_posting' => [
            'label' => 'Post POS/bar charges to room folio',
            'module' => 'point_of_sale_system',
            'group' => 'POS',
        ],
        'hk.core' => [
            'label' => 'Housekeeping & maintenance tasks',
            'module' => 'housekeeping_maintenance_system',
            'group' => 'Housekeeping',
        ],
        'stores.core' => [
            'label' => 'Central stores & purchasing',
            'module' => 'purchase_inventory_management',
            'group' => 'Stores',
        ],
        'accounts.core' => [
            'label' => 'Expenses & accounts',
            'module' => 'accounting_expenses_system',
            'group' => 'Accounts',
        ],
        'hr.core' => [
            'label' => 'HR & staff roles',
            'module' => 'hr_employee_management_system',
            'group' => 'HR',
        ],
        'branches.core' => [
            'label' => 'Multi-branch / chain control',
            'module' => 'groups_chain_hotels_system',
            'group' => 'Branches',
        ],
        'reviews.core' => [
            'label' => 'Reviews & reputation inbox',
            'module' => 'reviews_reputation_management',
            'group' => 'Reviews',
        ],
    ],

    /**
     * Default capability packs applied by PlanSeeder for the three product tiers.
     * Admin can still customize per plan after seeding.
     */
    'tier_packs' => [
        'starter' => [
            'pms.core',
            'be.core',
            'hk.core',
        ],
        'professional' => [
            'pms.core',
            'pms.folio_ledger',
            'pms.night_audit',
            'pms.advanced_groups',
            'be.core',
            'be.coupons',
            'hk.core',
            'cm.core',
            'cm.bulk_update',
            'analytics.performance',
            'analytics.daily_report',
            'analytics.trend',
            'analytics.pickup',
            'pos.core',
            'pos.folio_posting',
            'reviews.core',
        ],
        'enterprise' => [
            // filled at runtime with all catalog keys when pack = '*'
            '*',
        ],
    ],
];
