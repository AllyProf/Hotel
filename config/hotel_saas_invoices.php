<?php

return [
    'title' => 'Invoices',
    'intro' => 'Subscription invoices for your hotel SaaS plan.',
    'default_per_page' => 20,
    'per_page_options' => [10, 20, 50],
    'statuses' => [
        'paid' => ['label' => 'Paid', 'badge' => 'badge-success'],
        'due' => ['label' => 'Due', 'badge' => 'badge-warning'],
        'overdue' => ['label' => 'Overdue', 'badge' => 'badge-danger'],
        'cancelled' => ['label' => 'Cancelled', 'badge' => 'badge-secondary'],
    ],
    'columns' => [
        ['key' => 'invoice_number', 'label' => 'Invoice #'],
        ['key' => 'invoice_date', 'label' => 'Date'],
        ['key' => 'period', 'label' => 'Billing period'],
        ['key' => 'plan', 'label' => 'Plan'],
        ['key' => 'total', 'label' => 'Amount'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'actions', 'label' => ''],
    ],
];
