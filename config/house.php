<?php

return [

    'base_url' => env('HOUSE_BASE_URL', 'https://www.house.kg'),
    'search_path' => '/snyat-kvartiru',
    'user_agent' => env(
        'HOUSE_USER_AGENT',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
    ),
    'delay_sec' => (float) env('HOUSE_DELAY_SEC', 1.0),
    'timeout_sec' => (float) env('HOUSE_TIMEOUT_SEC', 30),
    'fetch_details' => filter_var(env('HOUSE_FETCH_DETAILS', true), FILTER_VALIDATE_BOOLEAN),
    'skip_daily' => true,

    'default_districts' => ['150', '116', '171'],
    'default_rooms' => ['2', '3', '5', '6', '7'],
    'default_price_from' => 20000,
    'default_price_to' => 50000,

    'excel_path' => env('EXCEL_PATH', 'house_kg_rent.xlsx'),
    'excel_sheet' => 'квартиры',

    'telegram_enabled' => filter_var(env('TELEGRAM_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),

    'admin_password' => env('ADMIN_PASSWORD'),

    'stale_after_sec' => 25 * 60,
    'cron_log' => storage_path('logs/cron.log'),

];
