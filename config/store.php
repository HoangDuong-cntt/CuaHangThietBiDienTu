<?php

return [
    'inventory_reservation' => [
        'minutes' => [
            'online' => 15,
            'cod' => 1440,
        ],
    ],

    'origin' => [
        'name' => env('STORE_ORIGIN_NAME', 'SmartTech D&D'),
        'phone' => env('STORE_ORIGIN_PHONE', '0901234567'),
        'province' => env('STORE_ORIGIN_PROVINCE', 'Tỉnh Khánh Hòa'),
        'ward' => env('STORE_ORIGIN_WARD', 'Phường Bắc Nha Trang'),
        'street_address' => env('STORE_ORIGIN_STREET', '02 Nguyễn Đình Chiểu'),
    ],

    'freeship' => [
        'min_subtotal' => (int) env('STORE_FREESHIP_MIN_SUBTOTAL', 5000000),
        'discount_amount' => (int) env('STORE_FREESHIP_DISCOUNT_AMOUNT', 30000),
    ],

    'weight' => [
        'default_item_grams' => 500,
        'free_threshold_grams' => 2000,
        'step_grams' => 1000,
    ],

    'zones' => [
        'same_province' => [
            'label' => 'Nội tỉnh',
            'extra_kg_fee' => 5000,
            'eta' => [
                'standard' => '1 - 2 ngày',
                'express' => 'Trong 24 giờ',
                'same_day' => 'Hỏa tốc 2 - 4 giờ',
            ],
            'fees' => [
                'standard' => 15000,
                'express' => 25000,
                'same_day' => 45000,
            ],
        ],
        'same_region' => [
            'label' => 'Nội miền',
            'extra_kg_fee' => 5000,
            'eta' => [
                'standard' => '2 - 3 ngày',
                'express' => '1 - 2 ngày',
                'same_day' => 'Không hỗ trợ ngoại tỉnh',
            ],
            'fees' => [
                'standard' => 22000,
                'express' => 35000,
                'same_day' => null,
            ],
        ],
        'adjacent_region' => [
            'label' => 'Cận miền',
            'extra_kg_fee' => 7000,
            'eta' => [
                'standard' => '3 - 4 ngày',
                'express' => '2 - 3 ngày',
                'same_day' => 'Không hỗ trợ ngoại tỉnh',
            ],
            'fees' => [
                'standard' => 30000,
                'express' => 45000,
                'same_day' => null,
            ],
        ],
        'cross_region' => [
            'label' => 'Liên miền',
            'extra_kg_fee' => 9000,
            'eta' => [
                'standard' => '4 - 5 ngày',
                'express' => '2 - 3 ngày',
                'same_day' => 'Không hỗ trợ ngoại tỉnh',
            ],
            'fees' => [
                'standard' => 38000,
                'express' => 55000,
                'same_day' => null,
            ],
        ],
    ],

    'shipping_methods' => [
        'standard' => [
            'label' => 'Tiêu chuẩn',
            'fee' => (int) env('STORE_SHIPPING_STANDARD_FEE', 30000),
        ],
        'express' => [
            'label' => 'Nhanh',
            'fee' => (int) env('STORE_SHIPPING_EXPRESS_FEE', 50000),
        ],
        'same_day' => [
            'label' => 'Hỏa tốc',
            'fee' => (int) env('STORE_SHIPPING_SAME_DAY_FEE', 80000),
        ],
    ],

    'loyalty' => [
        'vnd_per_point' => 10000,
        'point_value_vnd' => 100,
        'maximum_redemption_percent' => 5,
        'tiers' => [
            ['name' => 'Thành viên', 'threshold_vnd' => 0, 'multiplier_basis_points' => 10000],
            ['name' => 'Bạc', 'threshold_vnd' => 10000000, 'multiplier_basis_points' => 12000],
            ['name' => 'Vàng', 'threshold_vnd' => 30000000, 'multiplier_basis_points' => 15000],
            ['name' => 'Kim cương', 'threshold_vnd' => 70000000, 'multiplier_basis_points' => 20000],
        ],
    ],

    'review_antispam' => [
        'cooldown_seconds' => (int) env('REVIEW_COOLDOWN_SECONDS', 30),
        'max_violations_before_lock' => (int) env('REVIEW_MAX_VIOLATIONS', 3),
        'violation_lock_minutes' => (int) env('REVIEW_VIOLATION_LOCK_MINUTES', 15),
        'duplicate_window_hours' => (int) env('REVIEW_DUPLICATE_WINDOW_HOURS', 24),
        'duplicate_similarity_percent' => (float) env('REVIEW_DUPLICATE_SIMILARITY_PERCENT', 85.0),
    ],
];
