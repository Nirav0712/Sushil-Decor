<?php
declare(strict_types=1);

/**
 * Sample Application Configuration File
 * Copy to config/app.local.php or use root .env variables.
 */

return [
    'env'          => 'production',
    'debug'        => false,
    'url'          => 'https://yourdomain.com',
    'timezone'     => 'Asia/Kolkata',
    'app_key'      => 'replace-with-random-secret-key',
    'cron_token'   => 'replace-with-cron-token',
    'geocode'      => [
        'provider'   => 'nominatim',
        'user_agent' => 'SushilDecorPlatform/1.0 (concierge@sushildecor.com)',
        'google_key' => '',
    ],
];

