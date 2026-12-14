<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Authenticate an Admin user using password_verify().
 *
 * @return array{ok: bool, error?: string, admin?: array}
 */
function attempt_admin_login(string $email, string $password): array
{
    $rate = check_rate_limit('admin_login', LOGIN_MAX_ATTEMPTS, LOGIN_WINDOW_SECONDS);
    if (!$rate['allowed']) {
        return ['ok' => false, 'error' => 'Too many login attempts. Please wait a few minutes.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, status FROM admin_users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    if ($admin['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Your administrator account is currently ' . $admin['status'] . '.'];
    }

    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([$newHash, $admin['id']]);
    }

    $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
    clear_rate_limit('admin_login');

    start_secure_session();
    session_regenerate_id(true);
    $_SESSION[SESSION_ADMIN_KEY] = [
        'id'        => (int) $admin['id'],
        'full_name' => $admin['full_name'],
        'email'     => $admin['email'],
        'role'      => $admin['role'],
        'login_at'  => time(),
    ];

    return ['ok' => true, 'admin' => $_SESSION[SESSION_ADMIN_KEY]];
}

function current_admin(): ?array
{
    start_secure_session();
    $admin = $_SESSION[SESSION_ADMIN_KEY] ?? null;
    return is_array($admin) && !empty($admin['id']) ? $admin : null;
}

function require_admin(array $allowedRoles = []): array
{
    $admin = current_admin();
    if (!$admin) {
        header('Location: ' . (function_exists('base_url') ? base_url('admin/login.php') : '/admin/login.php'));
        exit;
    }

    // Re-verify live DB status & role to prevent stale-session privilege use
    try {
        $stmt = db()->prepare('SELECT id, full_name, email, role, status FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $admin['id']]);
        $fresh = $stmt->fetch();
        if (!$fresh || $fresh['status'] !== 'active') {
            logout_admin();
            header('Location: ' . (function_exists('base_url') ? base_url('admin/login.php') : '/admin/login.php'));
            exit;
        }
        $admin['role'] = $fresh['role'];
        $admin['full_name'] = $fresh['full_name'];
        $_SESSION[SESSION_ADMIN_KEY]['role'] = $fresh['role'];
        $_SESSION[SESSION_ADMIN_KEY]['full_name'] = $fresh['full_name'];
    } catch (Throwable $e) {
        // Keep fail-closed if DB unreachable
        http_response_code(503);
        exit('Authentication service unavailable.');
    }

    if ($allowedRoles !== [] && !in_array($admin['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('Access denied for your role.');
    }
    return $admin;
}

function logout_admin(): void
{
    start_secure_session();
    unset($_SESSION[SESSION_ADMIN_KEY]);
    session_regenerate_id(true);
}

/**
 * Authenticate a private Partner Company using password_verify().
 *
 * @return array{ok: bool, error?: string, company?: array}
 */
function attempt_company_login(string $email, string $password): array
{
    $rate = check_rate_limit('company_login', LOGIN_MAX_ATTEMPTS, LOGIN_WINDOW_SECONDS);
    if (!$rate['allowed']) {
        return ['ok' => false, 'error' => 'Too many login attempts. Please wait a few minutes.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare('
        SELECT c.id, c.company_code, c.company_name, c.owner_name, c.email, c.password_hash,
               c.status, c.is_verified, c.current_plan_id, mp.tier AS plan_tier, mp.name AS plan_name
        FROM companies c
        LEFT JOIN membership_plans mp ON mp.id = c.current_plan_id
        WHERE c.email = ? LIMIT 1
    ');
    $stmt->execute([strtolower(trim($email))]);
    $company = $stmt->fetch();

    if (!$company || !password_verify($password, $company['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid partner email or password.'];
    }

    if (in_array($company['status'], ['suspended', 'rejected'], true)) {
        return ['ok' => false, 'error' => 'This partner account is currently ' . $company['status'] . '.'];
    }

    $pdo->prepare('UPDATE companies SET last_login_at = NOW() WHERE id = ?')->execute([$company['id']]);
    clear_rate_limit('company_login');

    start_secure_session();
    session_regenerate_id(true);
    $_SESSION[SESSION_COMPANY_KEY] = [
        'id'           => (int) $company['id'],
        'company_code' => $company['company_code'],
        'company_name' => $company['company_name'],
        'owner_name'   => $company['owner_name'],
        'email'        => $company['email'],
        'status'       => $company['status'],
        'plan_tier'    => $company['plan_tier'],
        'plan_name'    => $company['plan_name'],
    ];

    return ['ok' => true, 'company' => $_SESSION[SESSION_COMPANY_KEY]];
}

function current_company(): ?array
{
    start_secure_session();
    $company = $_SESSION[SESSION_COMPANY_KEY] ?? null;
    return is_array($company) && !empty($company['id']) ? $company : null;
}

function require_company(): array
{
    $company = current_company();
    if (!$company) {
        header('Location: ' . (function_exists('base_url') ? base_url('company/login.php') : '/company/login.php'));
        exit;
    }

    try {
        $stmt = db()->prepare('
            SELECT c.status, c.company_name, c.current_plan_id, mp.tier AS plan_tier, mp.name AS plan_name
            FROM companies c
            LEFT JOIN membership_plans mp ON mp.id = c.current_plan_id
            WHERE c.id = ? LIMIT 1
        ');
        $stmt->execute([(int) $company['id']]);
        $fresh = $stmt->fetch();
        if (!$fresh || in_array($fresh['status'], ['suspended', 'rejected'], true)) {
            logout_company();
            header('Location: ' . (function_exists('base_url') ? base_url('company/login.php') : '/company/login.php'));
            exit;
        }
        $company['status'] = $fresh['status'];
        $company['company_name'] = $fresh['company_name'];
        $company['plan_tier'] = $fresh['plan_tier'];
        $company['plan_name'] = $fresh['plan_name'];
        $_SESSION[SESSION_COMPANY_KEY]['status'] = $fresh['status'];
        $_SESSION[SESSION_COMPANY_KEY]['plan_tier'] = $fresh['plan_tier'];
        $_SESSION[SESSION_COMPANY_KEY]['plan_name'] = $fresh['plan_name'];
    } catch (Throwable $e) {
        http_response_code(503);
        exit('Partner authentication service unavailable.');
    }

    return $company;
}

function logout_company(): void
{
    start_secure_session();
    unset($_SESSION[SESSION_COMPANY_KEY]);
    session_regenerate_id(true);
}

