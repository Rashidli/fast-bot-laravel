<?php

return [
    /*
    | Bot kodu (https://github.com/Rashidli/fast-bot klonu) — bütün hesablar üçün bir.
    */
    'code_dir' => env('FASTBOT_CODE_DIR', '/var/www/fast-bot'),

    /*
    | Hər hesabın məlumat qovluğu: <data_root>/<hesab id>
    | (.env, auth.json, batch-state.json, price-history.jsonl)
    */
    'data_root' => env('FASTBOT_DATA_ROOT', '/var/www/fast-bot-data'),

    // Birinci hesabın portu; növbəti hesablar +1 (bot yalnız 127.0.0.1-də qulaq asır)
    'base_port' => env('FASTBOT_BASE_PORT', 3100),

    // Node 22+ və pm2 yolları
    'node' => env('FASTBOT_NODE', 'node'),
    'pm2' => env('FASTBOT_PM2', 'pm2'),

    // Bot proseslərinin və logların saat qurşağı
    'timezone' => env('FASTBOT_TIMEZONE', env('APP_TIMEZONE', 'Asia/Baku')),

    // Playwright-ın dəstəkləmədiyi OS-lərdə (məs. Ubuntu 20.04) "ubuntu22.04-x64"; boş = override yoxdur
    'playwright_platform' => env('FASTBOT_PLAYWRIGHT_PLATFORM'),

    // Crontab-dakı gündəlik işin saatı (yalnız admin paneldə göstərmək üçün)
    'daily_time' => env('FASTBOT_DAILY_TIME'),

    /*
    | Açıq səhifə: məhsul kodu ilə tək məhsulun qiymətini azaltmaq.
    */
    'public' => [
        'enabled' => env('FASTBOT_PUBLIC_ENABLED', true),
        'path' => 'fast-bot',
        'middleware' => ['web'],
        'throttle' => 'throttle:10,1', // POST üçün
    ],

    /*
    | Admin panel.
    */
    'admin' => [
        'prefix' => 'admin/fast-bot',
        'middleware' => ['web', 'auth'],
    ],

    // Admin view-larının extend etdiyi layout (@yield('content') olmalıdır)
    'admin_layout' => 'layouts.app',

    /*
    | spatie/laravel-permission icazələri; null = yoxlanmır.
    */
    'permissions' => [
        'view' => 'fast_bot',              // vəziyyət, gündəlik iş, başlat/dayandır
        'accounts' => 'fast_bot_accounts', // hesabların login məlumatları
    ],
];
