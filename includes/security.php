<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Initialize secure PHP session settings.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) === '443')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * HTML-escape output safely (XSS protection).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the active session CSRF token.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION[SESSION_CSRF_KEY])) {
        $_SESSION[SESSION_CSRF_KEY] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION[SESSION_CSRF_KEY];
}

/**
 * Render a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate submitted CSRF token using timing-safe comparison.
 */
function verify_csrf(?string $submittedToken = null): bool
{
    start_secure_session();
    $token = $submittedToken ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sessionToken = $_SESSION[SESSION_CSRF_KEY] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Abort with 403 if CSRF validation fails.
 */
function require_valid_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid or expired security token. Please refresh and try again.');
    }
}

/**
 * Retrieve best-effort client IP address.
 */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * Database-backed rate limiter with graceful session fallback if DB is unreachable.
 *
 * @return array{allowed: bool, remaining: int, retry_after: int}
 */
function check_rate_limit(string $actionKey, int $maxAttempts, int $windowSeconds): array
{
    $scopedKey = hash('sha256', $actionKey . '|' . client_ip());
    $now = time();

    try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, attempts, window_starts_at, blocked_until FROM rate_limits WHERE rate_key = ? LIMIT 1');
        $stmt->execute([$scopedKey]);
        $row = $stmt->fetch();

        if ($row) {
            $blockedUntil = $row['blocked_until'] ? strtotime($row['blocked_until']) : 0;
            if ($blockedUntil > $now) {
                return ['allowed' => false, 'remaining' => 0, 'retry_after' => $blockedUntil - $now];
            }

            $windowStart = strtotime($row['window_starts_at']);
            if (($now - $windowStart) >= $windowSeconds) {
                $upd = $pdo->prepare('UPDATE rate_limits SET attempts = 1, window_starts_at = NOW(), blocked_until = NULL, status = "active" WHERE id = ?');
                $upd->execute([$row['id']]);
                return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0];
            }

            $newAttempts = ((int) $row['attempts']) + 1;
            if ($newAttempts > $maxAttempts) {
                $blockExpr = date('Y-m-d H:i:s', $now + $windowSeconds);
                $upd = $pdo->prepare('UPDATE rate_limits SET attempts = ?, blocked_until = ?, status = "blocked" WHERE id = ?');
                $upd->execute([$newAttempts, $blockExpr, $row['id']]);
                return ['allowed' => false, 'remaining' => 0, 'retry_after' => $windowSeconds];
            }

            $upd = $pdo->prepare('UPDATE rate_limits SET attempts = ? WHERE id = ?');
            $upd->execute([$newAttempts, $row['id']]);
            return ['allowed' => true, 'remaining' => max(0, $maxAttempts - $newAttempts), 'retry_after' => 0];
        }

        $ins = $pdo->prepare('INSERT INTO rate_limits (rate_key, attempts, window_starts_at, status) VALUES (?, 1, NOW(), "active")');
        $ins->execute([$scopedKey]);
        return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0];
    } catch (Throwable $e) {
        // Fallback to session rate limit if DB is unavailable
        start_secure_session();
        $_SESSION['sd_rate'][$actionKey] ??= ['count' => 0, 'start' => $now];
        $bucket = &$_SESSION['sd_rate'][$actionKey];
        if (($now - $bucket['start']) >= $windowSeconds) {
            $bucket = ['count' => 1, 'start' => $now];
            return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0];
        }
        $bucket['count']++;
        $allowed = $bucket['count'] <= $maxAttempts;
        return [
            'allowed'     => $allowed,
            'remaining'   => $allowed ? max(0, $maxAttempts - $bucket['count']) : 0,
            'retry_after' => $allowed ? 0 : max(1, $windowSeconds - ($now - $bucket['start'])),
        ];
    }
}

/**
 * Clear rate limit counter after a legitimate authentication succeeds.
 */
function clear_rate_limit(string $actionKey): void
{
    $scopedKey = hash('sha256', $actionKey . '|' . client_ip());
    try {
        db()->prepare('DELETE FROM rate_limits WHERE rate_key = ?')->execute([$scopedKey]);
    } catch (Throwable $e) {
        // Ignore if DB unavailable
    }
    start_secure_session();
    unset($_SESSION['sd_rate'][$actionKey]);
}

/**
 * Optimize uploaded JPG/PNG/WebP images cleanly with GD when available.
 * Never alters original file if GD cannot read/write a given format cleanly.
 */
function optimize_uploaded_image(string $filePath, string $mime, int $maxWidth = 1600): void
{
    if (!extension_loaded('gd') || !is_file($filePath)) {
        return;
    }

    $info = @getimagesize($filePath);
    if ($info === false || empty($info[0]) || empty($info[1])) {
        return;
    }

    [$origW, $origH] = [(int) $info[0], (int) $info[1]];
    $src = match ($mime) {
        'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($filePath) : false,
        'image/png'  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($filePath) : false,
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
        default      => false,
    };

    if (!$src) {
        return;
    }

    $target = $src;
    if ($origW > $maxWidth && $maxWidth > 0) {
        $newW = $maxWidth;
        $newH = max(1, (int) round(($origH / $origW) * $newW));
        $resized = imagecreatetruecolor($newW, $newH);
        if ($resized) {
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
            }
            if (imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH)) {
                $target = $resized;
            } else {
                imagedestroy($resized);
            }
        }
    }

    if ($mime === 'image/jpeg' && function_exists('imagejpeg')) {
        @imagejpeg($target, $filePath, 84);
    } elseif ($mime === 'image/png' && function_exists('imagepng')) {
        imagealphablending($target, false);
        imagesavealpha($target, true);
        @imagepng($target, $filePath, 6);
    } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
        @imagewebp($target, $filePath, 82);
    }

    if ($target !== $src) {
        imagedestroy($target);
    }
    imagedestroy($src);
}

/**
 * Sanitize and validate uploaded image file strictly via finfo MIME check.
 *
 * @return array{ok: bool, path?: string, error?: string}
 */
function handle_secure_image_upload(array $file, string $subDir, int $maxBytes = MAX_UPLOAD_SIZE_BYTES): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid upload payload.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'No file uploaded.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (code ' . (int) $file['error'] . ').'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Image must be smaller than ' . round($maxBytes / 1048576, 1) . ' MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!is_string($mime) || !array_key_exists($mime, ALLOWED_IMAGE_MIMES)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are permitted.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid raster image.'];
    }

    $ext = ALLOWED_IMAGE_MIMES[$mime];
    $safeSubDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir);
    $targetDir = UPLOADS_PATH . DIRECTORY_SEPARATOR . $safeSubDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => 'Failed to create upload directory.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'error' => 'Failed to store uploaded file safely.'];
    }

    optimize_uploaded_image($targetPath, $mime);

    return ['ok' => true, 'path' => 'uploads/' . $safeSubDir . '/' . $filename];
}

/**
 * Validate standard Indian/International phone number format.
 */
function clean_phone(string $phone): string
{
    $digits = preg_replace('/[^\d+]/', '', trim($phone));
    return (string) $digits;
}

function is_valid_phone(string $phone): bool
{
    $digits = preg_replace('/\D/', '', $phone);
    $len = strlen($digits);
    return $len >= 10 && $len <= 15;
}

