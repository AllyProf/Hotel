<?php

return [
    'title' => 'Guest Services',

    'request_types' => [
        'inquiry' => 'Inquiry',
        'complaint' => 'Complaint',
        'wake_up' => 'Wake-up call',
        'transport' => 'Transport',
        'extra_bed' => 'Extra bed',
        'room_change' => 'Room change',
        'room_service' => 'Room service',
        'amenity' => 'Amenity request',
        'feedback' => 'Feedback',
        'other' => 'Other',
    ],

    'priorities' => [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ],

    'statuses' => [
        'open' => 'Open',
        'assigned' => 'Assigned',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'departments' => [
        'front_desk' => 'Front desk',
        'housekeeping' => 'Housekeeping',
        'maintenance' => 'Maintenance',
        'f_and_b' => 'Food & beverage',
        'concierge' => 'Concierge',
    ],

    'department_by_type' => [
        'complaint' => 'front_desk',
        'wake_up' => 'front_desk',
        'transport' => 'concierge',
        'extra_bed' => 'housekeeping',
        'room_change' => 'front_desk',
        'room_service' => 'f_and_b',
        'amenity' => 'housekeeping',
        'inquiry' => 'front_desk',
        'feedback' => 'front_desk',
        'other' => 'front_desk',
    ],

    'create_ops_task_for' => [
        'complaint',
        'room_service',
        'amenity',
        'room_change',
        'transport',
        'extra_bed',
    ],
];