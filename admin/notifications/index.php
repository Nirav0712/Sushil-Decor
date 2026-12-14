<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/NotificationService.php';

$admin = admin_render_header('Notifications Center', 'notifications');
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        NotificationService::markAllAdminRead();
        $flash = 'All notifications marked as read.';
    } elseif ($action === 'mark_read') {
        NotificationService::markAdminRead((int) ($_POST['id'] ?? 0));
        $flash = 'Notification marked as read.';
    } elseif ($action === 'clear_read') {
        $pdo->query('DELETE FROM admin_notifications WHERE is_read = 1');
        $flash = 'Cleared read notification history.';
    }
}

$typeFilter = trim((string) ($_GET['type'] ?? ''));
$unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];
if ($typeFilter !== '') {
    $where[] = 'type = ?';
    $params[] = $typeFilter;
}
if ($unreadOnly) {
    $where[] = 'is_read = 0';
}

$whereSql = implode(' AND ', $where);
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_notifications WHERE {$whereSql}");
$cntStmt->execute($params);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT * FROM admin_notifications WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
$stmt->execute($params);
$notifications = $stmt->fetchAll();
$deliveryLogs = $pdo->query('SELECT * FROM notification_delivery_logs ORDER BY id DESC LIMIT 60')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="sd-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2">
        <select name="type" class="form-select form-select-sm sd-input" onchange="this.form.submit()">
            <option value="">All Notification Types</option>
            <?php foreach (['new_inquiry', 'new_booking', 'company_registration', 'lead_response', 'lead_accepted', 'lead_rejected', 'sla_timeout', 'generalized_approval', 'system_alert'] as $t): ?>
                <option value="<?= $t ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $t))) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="index.php?unread=<?= $unreadOnly ? '0' : '1' ?>" class="btn btn-sm <?= $unreadOnly ? 'sd-btn-dark' : 'sd-btn-soft' ?>">Unread Only</a>
    </form>

    <div class="d-flex gap-2">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn sd-btn-soft btn-sm">Mark All Read</button>
        </form>
        <form method="post" onsubmit="return confirm('Clear all already-read notifications?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear_read">
            <button type="submit" class="btn btn-outline-danger btn-sm">Clear Read</button>
        </form>
    </div>
</div>

<div class="sd-card p-0 overflow-hidden mb-4">
    <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Notification History (<?= count($notifications) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead><tr><th>Type</th><th>Title &amp; Message</th><th>Status</th><th>Time</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if ($notifications === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No notifications match the filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                        <tr>
                            <td><span class="sd-pill sd-pill-accent"><?= e(str_replace('_', ' ', $n['type'])) ?></span></td>
                            <td>
                                <strong><?= e($n['title']) ?></strong><br>
                                <span class="text-muted"><?= e($n['message']) ?></span>
                            </td>
                            <td><?= $n['is_read'] ? '<span class="sd-pill sd-pill-neutral">Read</span>' : '<span class="sd-pill sd-pill-warning">Unread</span>' ?></td>
                            <td class="text-muted"><?= e($n['created_at']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <?php if (!empty($n['link_url'])): ?>
                                        <a href="<?= e(base_url(ltrim((string) $n['link_url'], '/'))) ?>" class="btn btn-sm sd-btn-soft">Open</a>
                                    <?php endif; ?>
                                    <?php if (!$n['is_read']): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                            <button type="submit" class="btn btn-sm sd-btn-dark">Read</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mb-4"><?= admin_pagination_html($page, $totalPages, ['type' => $typeFilter, 'unread' => $unreadOnly ? '1' : '']) ?></div>

<div class="sd-card p-0 overflow-hidden">
    <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Delivery Audit Logs (Dashboard &amp; WhatsApp)</h2></div>
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead><tr><th>Channel</th><th>Recipient</th><th>Event</th><th>Status</th><th>Detail</th><th>Time</th></tr></thead>
            <tbody>
                <?php if ($deliveryLogs === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No delivery logs yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($deliveryLogs as $dl): ?>
                        <tr>
                            <td><span class="sd-pill sd-pill-neutral"><?= e(strtoupper($dl['channel'])) ?></span></td>
                            <td><?= e($dl['recipient_type']) ?><?= $dl['recipient_id'] ? ' #' . (int) $dl['recipient_id'] : '' ?></td>
                            <td><?= e($dl['notification_type']) ?></td>
                            <td><?= admin_status_pill((string) $dl['status']) ?></td>
                            <td class="text-muted"><?= e($dl['detail']) ?></td>
                            <td class="text-muted"><?= e($dl['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_render_footer(); ?>
