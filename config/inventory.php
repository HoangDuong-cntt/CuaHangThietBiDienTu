<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Atomic Redis Lua Stock Reservation
    |--------------------------------------------------------------------------
    |
    | Ngăn chặn bán âm / tranh chấp tồn kho (overselling) khi nhiều người dùng
    | đặt mua cùng 1 mili-giây bằng Lua Script đơn luồng trên Redis.
    |
    */
    'atomic_stock_enabled' => (bool) env('ATOMIC_STOCK_ENABLED', true),

    'redis_connection' => env('ATOMIC_STOCK_REDIS_CONNECTION', 'default'),

    'key_prefix' => env('ATOMIC_STOCK_KEY_PREFIX', 'stock:'),

    'ttl_seconds' => (int) env('ATOMIC_STOCK_TTL_SECONDS', 3600),

    /*
    |--------------------------------------------------------------------------
    | Atomic Redis Lua Coupon Quota Reservation
    |--------------------------------------------------------------------------
    |
    | Ngăn chặn vượt giới hạn lượt dùng voucher (race condition) khi nhiều
    | khách hàng bấm đặt hàng đồng thời bằng Lua Script nguyên tử trên Redis.
    |
    */
    'atomic_coupon_enabled' => (bool) env('ATOMIC_COUPON_ENABLED', true),

    'coupon_key_prefix' => env('ATOMIC_COUPON_KEY_PREFIX', 'coupon:quota:'),
];
