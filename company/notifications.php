<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$company = company_render_header('Notifications Center', 'notifications');
$companyId = (int) $company['id'];
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        NotificationService::markAllCompanyRead($companyId);
        $flash = 'All partner notifications marked as read.';
    } elseif ($action === 'mark_read') {
        NotificationService::markCompanyRead((int) ($_POST['id'] ?? 0), $companyId);
        $flash = 'Notification marked as read.';
    } elseif ($action === 'clear_read') {
        $pdo->prepare('DELETE FROM company_notifications WHERE company_id = ? AND is_read = 1')->execute([$companyId]);
        $flash = 'Cleared read notifications.';
    }
}

$typeFilter = trim((string) ($_GET['type'] ?? ''));
$unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = ['company_id = ?'];
$params = [$companyId];
if ($typeFilter !== '') {
    $where[] = 'type = ?';
    $params[] = $typeFilter;
}
if ($unreadOnly) {
    $where[] = 'is_read = 0';
}

$whereSql = implode(' AND ', $where);
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM company_notifications WHERE {$whereSql}");
$cntStmt->execute($params);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT * FROM company_notifications WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
$stmt->execute($params);
$notifications = $stmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="sd-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2">
        <select name="type" class="form-select form-select-sm sd-input" onchange="this.form.submit()">
            <option value="">All Notification Types</option>
            <?php foreach (['lead_assigned', 'lead_superseded', 'sla_warning', 'account_approved', 'account_updated', 'system_alert'] as $t): ?>
                <option value="<?= $t ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $t))) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="notifications.php?unread=<?= $unreadOnly ? '0' : '1' ?>" class="btn btn-sm <?= $unreadOnly ? 'sd-btn-dark' : 'sd-btn-soft' ?>">Unread Only</a>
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

<div class="sd-card p-0 overflow-hidden">
    <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Notification History (<?= $totalRows ?>)</h2></div>
    <div class="table-responsive">
        <table class="table sd-table small mb-0">
            <thead><tr><th>Type</th><th>Title &amp; Message</th><th>Status</th><th>Time</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if ($notifications === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No notifications found.</td></tr>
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
<?= company_pagination_html($page, $totalPages, ['type' => $typeFilter, 'unread' => $unreadOnly ? '1' : '']) ?>
<?php company_render_footer(); ?>

