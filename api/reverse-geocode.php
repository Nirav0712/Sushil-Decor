<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/ReverseGeocodingService.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$rate = check_rate_limit('reverse_geocode', 30, 300);
if (!$rate['allowed']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many location requests. Please select your city manually.']);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input) || !isset($input['latitude'], $input['longitude'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Latitude and longitude are required.']);
    exit;
}

$lat = (float) $input['latitude'];
$lng = (float) $input['longitude'];

try {
    $result = ReverseGeocodingService::detectCity($lat, $lng);
    $services = [];

    if ($result['matched'] && !empty($result['city'])) {
        start_secure_session();
        $slug = (string) $result['city']['slug'];
        $_SESSION[SESSION_CITY_KEY] = $slug;
        setcookie('sd_city', $slug, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        $services = get_services((int) $result['city']['id']);
    }

    $result['services'] = $services;
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'matched' => false,
        'message' => 'Location service temporarily unavailable. Please choose your city manually.',
    ]);
}

