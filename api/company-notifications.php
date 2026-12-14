<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/NotificationService.php';

header('Content-Type: application/json; charset=utf-8');

$company = current_company();
if (!$company) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$companyId = (int) $company['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    $input = json_decode((string) file_get_contents('php://input'), true);
    $action = (string) ($input['action'] ?? $_POST['action'] ?? '');

    if ($action === 'mark_read') {
        $id = (int) ($input['id'] ?? $_POST['id'] ?? 0);
        if ($id > 0) {
            NotificationService::markCompanyRead($id, $companyId);
        }
    } elseif ($action === 'mark_all_read') {
        NotificationService::markAllCompanyRead($companyId);
    }

    $feed = NotificationService::getCompanyFeed($companyId, 15);
    echo json_encode(['ok' => true] + $feed, JSON_UNESCAPED_UNICODE);
    exit;
}

$feed = NotificationService::getCompanyFeed($companyId, 15);
$stmt = db()->prepare('SELECT COUNT(*) AS cnt, COALESCE(MAX(id), 0) AS max_id FROM lead_assignments WHERE company_id = ?');
$stmt->execute([$companyId]);
$assignMeta = $stmt->fetch() ?: ['cnt' => 0, 'max_id' => 0];

echo json_encode([
    'ok'                   => true,
    'assignments_count'    => (int) $assignMeta['cnt'],
    'latest_assignment_id' => (int) $assignMeta['max_id'],
] + $feed, JSON_UNESCAPED_UNICODE);

