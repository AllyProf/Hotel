<?php

return [
    'briefing_periods' => [
        'morning' => ['start_hour' => 5, 'label' => 'Morning briefing'],
        'day' => ['start_hour' => 11, 'label' => 'Day briefing'],
        'evening' => ['start_hour' => 17, 'label' => 'Evening briefing'],
        'night' => ['start_hour' => 21, 'label' => 'Night briefing'],
    ],

    'task_statuses' => [
        'pending' => 'Pending',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'task_priorities' => [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ],

    'approval_types' => [
        'expense' => 'Expense',
        'discount' => 'Discount',
        'refund' => 'Refund',
        'leave' => 'Leave',
        'stock_adjustment' => 'Stock adjustment',
        'purchase' => 'Purchase',
    ],

    'approval_statuses' => [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'expense_approval_threshold' => 0,

    'pm_frequencies' => [
        'daily' => ['days' => 1],
        'weekly' => ['days' => 7],
        'monthly' => ['days' => 30],
        'quarterly' => ['days' => 90],
        'yearly' => ['days' => 365],
        'custom' => ['days' => null],
    ],

    'kitchen_statuses' => [
        'pending' => 'Pending',
        'accepted' => 'Accepted',
        'preparing' => 'Preparing',
        'ready' => 'Ready',
        'served' => 'Served',
    ],

    'linen_batch_statuses' => [
        'collected' => 'Collected',
        'washing' => 'Washing',
        'inspection' => 'Inspection',
        'ready' => 'Ready',
        'distributed' => 'Distributed',
    ],

    'leave_types' => [
        'annual' => 'Annual leave',
        'sick' => 'Sick leave',
        'unpaid' => 'Unpaid leave',
        'other' => 'Other',
    ],

    'notification_audiences' => [
        'front_desk' => ['pms.view', 'pms.checkin', 'pms.checkout', 'pms.manage', 'pms.guest_services'],
        'housekeeping' => ['hk.view', 'hk.manage'],
        'maintenance' => ['hk.view', 'hk.manage'],
        'f_and_b' => ['pos.view', 'pos.kitchen', 'bar.view', 'bar.manage'],
        'stores' => ['stores.view', 'stores.manage'],
        'management' => ['dashboard.view', 'reports.view', 'ops.approvals.manage'],
        'concierge' => ['pms.view', 'pms.guest_services', 'pms.manage'],
    ],

    'department_audiences' => [
        'front_desk' => 'front_desk',
        'housekeeping' => 'housekeeping',
        'maintenance' => 'maintenance',
        'f_and_b' => 'f_and_b',
        'concierge' => 'concierge',
        'stores' => 'stores',
        'procurement' => 'stores',
    ],
];