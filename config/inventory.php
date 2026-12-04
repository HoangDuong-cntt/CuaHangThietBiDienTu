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
];
