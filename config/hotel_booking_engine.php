<?php

return [
    'title' => 'Booking Engine',
    'max_coupons' => 50,
    'max_photos_per_room' => 8,
    /*
     | Room photos for the public booking site.
     | max_edge 7680 ≈ 8K UHD longest side; uploads under that keep original bytes.
     */
    'photos' => [
        'max_upload_kb' => 40960, // 40 MB — enough for 4K/8K JPEG/WebP
        'max_edge' => 7680,
        'jpeg_quality' => 95,
        'webp_quality' => 92,
        'max_label' => '40MB',
        // Home hero prefers photos at least this wide (falls back to largest available).
        'hero_min_width' => 1600,
    ],
    'nav' => [
        [
            'label' => 'Live Link',
            'route' => 'hotel.booking-engine.live-link',
            'route_is' => 'hotel.booking-engine.live-link',
        ],
        [
            'label' => 'BE Coupons',
            'route' => 'hotel.booking-engine.coupons',
            'route_is' => 'hotel.booking-engine.coupons*',
        ],
        [
            'label' => 'Photos',
            'route' => 'hotel.booking-engine.photos',
            'route_is' => 'hotel.booking-engine.photos*',
        ],
        [
            'label' => 'Website Config',
            'route' => 'hotel.booking-engine.website-config',
            'route_is' => 'hotel.booking-engine.website-config*',
        ],
    ],
];
