<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/NotificationService.php';

header('Content-Type: application/json; charset=utf-8');

$admin = current_admin();
if (!$admin) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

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
            NotificationService::markAdminRead($id);
        }
    } elseif ($action === 'mark_all_read') {
        NotificationService::markAllAdminRead();
    }

    $feed = NotificationService::getAdminFeed(15);
    echo json_encode(['ok' => true] + $feed, JSON_UNESCAPED_UNICODE);
    exit;
}

$feed = NotificationService::getAdminFeed(15);
$latestLeadId = (int) db()->query('SELECT COALESCE(MAX(id), 0) FROM leads')->fetchColumn();
$totalLeads = (int) db()->query('SELECT COUNT(*) FROM leads')->fetchColumn();

echo json_encode([
    'ok'             => true,
    'latest_lead_id' => $latestLeadId,
    'total_leads'    => $totalLeads,
] + $feed, JSON_UNESCAPED_UNICODE);

