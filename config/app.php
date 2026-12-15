<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';

/**
 * Load environment key-value pairs from project root ".env" without overriding real env vars.
 */
function load_env_file(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $idx => $line) {
        if ($idx === 0 && str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }

        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $pos));
        if ($key === '') {
            continue;
        }

        $val = trim(substr($trimmed, $pos + 1));
        if (strlen($val) >= 2) {
            if (str_starts_with($val, '"') && str_ends_with($val, '"')) {
                $val = strtr(substr($val, 1, -1), ['\\"' => '"', '\\\\' => '\\']);
            } elseif (str_starts_with($val, "'") && str_ends_with($val, "'")) {
                $val = substr($val, 1, -1);
            }
        }

        $existingEnv = $_ENV[$key] ?? null;
        $existingGetenv = getenv($key);
        $hasServerOverride = ($existingEnv !== null && $existingEnv !== '')
            || ($existingGetenv !== false && $existingGetenv !== '');

        if (!$hasServerOverride) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

load_env_file(APP_ROOT . DIRECTORY_SEPARATOR . '.env');

/**
 * Retrieve environment variable with optional default.
 */
function env_val(string $key, ?string $default = null): ?string
{
    $val = $_ENV[$key] ?? null;
    if ($val === null || $val === '') {
        $gv = getenv($key);
        if ($gv === false || $gv === '') {
            return $default;
        }
        $val = $gv;
    }
    return (string) $val;
}

/**
 * Load application configuration (supports config/app.local.php override or .env).
 */
function app_config(bool $refresh = false): array
{
    static $config = null;
    if ($config !== null && !$refresh) {
        return $config;
    }

    $localFile = __DIR__ . DIRECTORY_SEPARATOR . 'app.local.php';
    if (is_file($localFile)) {
        $loaded = require $localFile;
        if (is_array($loaded)) {
            $config = $loaded;
            date_default_timezone_set($config['timezone'] ?? 'Asia/Kolkata');
            return $config;
        }
    }

    $config = [
        'env'        => env_val('APP_ENV', 'production'),
        'debug'      => filter_var(env_val('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'url'        => rtrim((string) env_val('APP_URL', ''), '/'),
        'timezone'   => env_val('APP_TIMEZONE', 'Asia/Kolkata'),
        'app_key'    => env_val('APP_KEY', ''),
        'cron_token' => env_val('CRON_SECRET_TOKEN', ''),
        'geocode'    => [
            'provider'   => env_val('GEOCODE_PROVIDER', 'nominatim'),
            'user_agent' => env_val('GEOCODE_USER_AGENT', 'SushilDecorPlatform/1.0'),
            'google_key' => env_val('GOOGLE_MAPS_API_KEY', ''),
        ],
    ];

    date_default_timezone_set($config['timezone']);
    if (!$config['debug']) {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', '1');
    }
    return $config;
}

app_config();
