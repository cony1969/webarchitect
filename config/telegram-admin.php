<?php

return [
    'enabled' => env('TELEGRAM_ADMIN_ENABLED', env('APP_ENV') === 'production')
        && is_readable(dirname(base_path()).'/fakturky/app/Jobs/SendTelegramAdminNotification.php'),
    'application' => 'webarchitect',
    'service_orders' => false,
    'local_outbox' => true,
    'relay_directory' => dirname(base_path()).'/fakturky',
    'relay_php' => '/www/server/php/85/bin/php',
];
