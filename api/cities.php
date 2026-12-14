<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim((string) ($_GET['q'] ?? ''));
$cityId = isset($_GET['city_id']) ? (int) $_GET['city_id'] : null;

try {
    $pdo = db();
    if ($query !== '') {
        $like = '%' . $query . '%';
        $stmt = $pdo->prepare('
            SELECT id, name, slug, state, tagline, is_popular
            FROM cities
            WHERE status = "active" AND (name LIKE ? OR state LIKE ?)
            ORDER BY is_popular DESC, sort_order ASC, name ASC
        ');
        $stmt->execute([$like, $like]);
        $cities = $stmt->fetchAll();
    } else {
        $cities = get_active_cities();
    }

    $services = [];
    if ($cityId !== null && $cityId > 0) {
        $services = get_services($cityId);
    }

    echo json_encode([
        'ok'       => true,
        'cities'   => $cities,
        'services' => $services,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load cities right now.']);
}

