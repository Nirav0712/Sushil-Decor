<?php
declare(strict_types=1);

/**
 * Application-wide constants for Sushil Decor.
 */

define('APP_ROOT', dirname(__DIR__));
define('CONFIG_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'config');
define('INCLUDES_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'includes');
define('UPLOADS_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');

define('APP_NAME', 'Sushil Decor');
define('APP_VERSION', '1.0.0');

// Lead SLA & Priority Tiers
define('LEAD_SLA_MINUTES', 60);
define('PLATINUM_ALLOCATION_LIMIT', 3);
define('GOLD_ALLOCATION_LIMIT', 5);

// Membership Tiers
define('TIER_PLATINUM', 'platinum');
define('TIER_GOLD', 'gold');
define('TIER_PREMIUM', 'premium');

// Upload constraints
define('MAX_UPLOAD_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// Rate limit windows
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_SECONDS', 900); // 15 minutes
define('FORM_MAX_ATTEMPTS', 8);
define('FORM_WINDOW_SECONDS', 600);  // 10 minutes

// Session keys
define('SESSION_ADMIN_KEY', 'sd_admin_auth');
define('SESSION_COMPANY_KEY', 'sd_company_auth');
define('SESSION_CITY_KEY', 'sd_selected_city');
define('SESSION_CSRF_KEY', 'sd_csrf_token');

