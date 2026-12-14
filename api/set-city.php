<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
$slug = trim((string) ($input['slug'] ?? $_POST['slug'] ?? ''));

if ($slug === '') {
    start_secure_session();
    unset($_SESSION[SESSION_CITY_KEY]);
    setcookie('sd_city', '', time() - 3600, '/');
    echo json_encode(['ok' => true, 'city' => null, 'services' => get_services(null)]);
    exit;
}

try {
    $stmt = db()->prepare('SELECT id, name, slug, state, tagline FROM cities WHERE slug = ? AND status = "active" LIMIT 1');
    $stmt->execute([$slug]);
    $city = $stmt->fetch();

    if (!$city) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Selected city was not found.']);
        exit;
    }

    start_secure_session();
    $_SESSION[SESSION_CITY_KEY] = $city['slug'];
    setcookie('sd_city', $city['slug'], [
        'expires'  => time() + (86400 * 30),
        'path'     => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);

    $services = get_services((int) $city['id']);

    echo json_encode([
        'ok'       => true,
        'city'     => $city,
        'services' => $services,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to save selected city.']);
}

