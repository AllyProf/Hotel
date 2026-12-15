<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System auditing
    |--------------------------------------------------------------------------
    |
    | Append-only trails for platform owner actions and per-hotel changes.
    | Operational PMS logs (hotel_logs) remain for front-office history and
    | dual-write into hotel_audit_events for forensic queries.
    |
    */

    'enabled' => (bool) env('AUDITING_ENABLED', true),

    'log_channel' => env('AUDITING_LOG_CHANNEL', 'audit'),

    'mirror_to_file' => (bool) env('AUDITING_MIRROR_TO_FILE', true),

    'retention_days' => (int) env('AUDITING_RETENTION_DAYS', 365),

    /*
    | Schema notes for auditors / engineers (non-breaking conventions):
    | - cm_reservations = hotel reservations (channel-manager origin; hotel_id scoped)
    | - hotel_logs = human PMS ops trail; hotel_audit_events = forensic system trail
    | - platform_activity_logs = platform-owner forensic trail
    | - Prefer created_by_user_id / updated_by_user_id on new tables
    | - Soft deletes: hotel_guests, hotel_companies, hotel_vendors
    */
    'schema_notes' => [
        'reservations_table' => 'cm_reservations',
        'hotel_ops_log' => 'hotel_logs',
        'hotel_audit' => 'hotel_audit_events',
        'platform_audit' => 'platform_activity_logs',
        'soft_deletes' => ['hotel_guests', 'hotel_companies', 'hotel_vendors'],
    ],

    /*
    | Models that auto-record created / updated / deleted via AuditableObserver.
    | Keep attribute whitelists tight — never dump passwords or full CM payloads.
    */
    'models' => [
        App\Models\Hotel::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'slug', 'status', 'plan_id', 'email', 'phone', 'city', 'country', 'currency', 'timezone'],
            'scope' => 'platform',
        ],
        App\Models\Plan::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'slug', 'price', 'billing_cycle', 'is_active', 'max_rooms', 'max_users', 'max_branches', 'features'],
            'scope' => 'platform',
        ],
        App\Models\PlatformSetting::class => [
            'events' => ['updated'],
            'attributes' => ['general', 'branding', 'security', 'communications', 'hotel_defaults', 'backup', 'billing', 'integrations'],
            'scope' => 'platform',
        ],
        App\Models\User::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'email', 'role', 'hotel_id', 'hotel_role_id', 'hotel_department_id', 'branch_id', 'is_active', 'phone'],
            'ignore' => ['password', 'remember_token'],
            'scope' => 'auto',
        ],
        App\Models\HotelSetting::class => [
            'events' => ['created', 'updated'],
            'attributes' => ['pms', 'be', 'rateplan', 'whatsapp', 'laundry', 'reservation', 'operations', 'guest', 'hr', 'bar', 'integrations'],
            'scope' => 'hotel',
        ],
        App\Models\HotelGuest::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'email', 'phone', 'currency', 'previous_stays'],
            'scope' => 'hotel',
        ],
        App\Models\HotelRole::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'slug', 'permissions', 'is_system', 'description'],
            'scope' => 'hotel',
        ],
        App\Models\CmReservation::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => [
                'booking_id', 'channel', 'action', 'status', 'pms_status', 'room_unit_id',
                'checked_in_at', 'checked_out_at', 'checkin', 'checkout',
                'guest_first_name', 'guest_last_name', 'currency', 'amount_paid',
            ],
            'ignore' => ['payload', 'rooms'],
            'scope' => 'hotel',
        ],
        App\Models\HotelPaymentLink::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['cm_reservation_id', 'email', 'phone', 'amount', 'guest_name', 'invoice_id', 'status', 'sent_at'],
            'scope' => 'hotel',
        ],
        App\Models\HotelPosOrder::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => [
                'status', 'order_no', 'invoice_no', 'subtotal', 'tax_total', 'discount', 'total',
                'amount_paid', 'balance', 'payment_mode', 'cm_reservation_id', 'posted_to_folio',
                'is_complimentary', 'billed_at',
            ],
            'scope' => 'hotel',
        ],
        App\Models\HotelPurchaseOrder::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => [
                'hotel_vendor_id', 'po_number', 'pre_tax', 'tax', 'total', 'status',
                'accounts_status', 'invoice_number', 'goods_received',
            ],
            'scope' => 'hotel',
        ],
        App\Models\HotelExpense::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => [
                'hotel_purchase_order_id', 'entry_type', 'paid_type', 'payment_type',
                'amount', 'category', 'expense_date', 'invoice_no', 'vendor',
            ],
            'scope' => 'hotel',
        ],
        App\Models\HotelStoreIndent::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['hotel_department_id', 'indent_number', 'pre_tax', 'status', 'received_at', 'received_by'],
            'scope' => 'hotel',
        ],
        App\Models\HotelCompany::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'contact_person', 'email', 'phone', 'gst_vat'],
            'scope' => 'hotel',
        ],
        App\Models\HotelVendor::class => [
            'events' => ['created', 'updated', 'deleted'],
            'attributes' => ['name', 'contact_person', 'email', 'phone', 'gst_num', 'state'],
            'scope' => 'hotel',
        ],
    ],

    'sensitive_keys' => [
        'password',
        'password_confirmation',
        'remember_token',
        'token',
        'secret',
        'api_key',
        'api_secret',
        'private_key',
        'smtp_password',
        'mail_password',
        'payload',
    ],

];
