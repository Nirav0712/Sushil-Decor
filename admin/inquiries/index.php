<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/LeadDistributionService.php';

$admin = admin_render_header('Customer Inquiries', 'inquiries');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $inqId = (int) ($_POST['id'] ?? 0);

    if ($action === 'convert_to_lead' && $inqId > 0) {
        try {
            $lid = LeadDistributionService::createLeadFromInquiry($inqId);
            $flash = "Inquiry converted/linked to Lead #{$lid}.";
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    } elseif ($action === 'set_status' && $inqId > 0) {
        $st = (string) ($_POST['status'] ?? 'closed');
        if (in_array($st, ['new', 'converted_to_lead', 'closed', 'spam'], true)) {
            $pdo->prepare('UPDATE inquiries SET status = ? WHERE id = ?')->execute([$st, $inqId]);
            $flash = 'Inquiry status updated.';
        }
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$where = $statusFilter !== '' ? 'WHERE i.status = ?' : '';

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM inquiries i {$where}");
$cntStmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "
    SELECT i.*, ec.name AS category_name, dd.title AS design_title, s.name AS service_name, l.id AS lead_id, l.lead_code
    FROM inquiries i
    LEFT JOIN event_categories ec ON ec.id = i.event_category_id
    LEFT JOIN decoration_designs dd ON dd.id = i.design_id
    LEFT JOIN services s ON s.id = i.service_id
    LEFT JOIN leads l ON l.inquiry_id = i.id
    {$where}
    ORDER BY i.created_at DESC, i.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$inquiries = $stmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="sd-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php" class="btn btn-sm <?= $statusFilter === '' ? 'sd-btn-dark' : 'sd-btn-soft' ?>">All</a>
        <?php foreach (['new', 'converted_to_lead', 'closed', 'spam'] as $st): ?>
            <a href="index.php?status=<?= $st ?>" class="btn btn-sm <?= $statusFilter === $st ? 'sd-btn-dark' : 'sd-btn-soft' ?>">
                <?= e(ucfirst(str_replace('_', ' ', $st))) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <input type="search" class="form-control sd-input" style="max-width: 260px;" placeholder="Filter table..." data-table-filter="#inquiriesTbody">
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Customer</th>
                    <th>City &amp; Date</th>
                    <th>Interest</th>
                    <th>Brief</th>
                    <th>Status / Lead</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="inquiriesTbody">
                <?php if ($inquiries === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No inquiries found.</td></tr>
                <?php else: ?>
                    <?php foreach ($inquiries as $inq): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= e($inq['reference_code']) ?>
                                <div class="text-muted" style="font-size:0.72rem;"><?= e($inq['source_page'] ?? 'web') ?></div>
                            </td>
                            <td>
                                <strong><?= e($inq['customer_name']) ?></strong><br>
                                <span class="text-muted"><?= e($inq['customer_phone']) ?></span>
                                <?= $inq['customer_email'] ? '<br><span class="text-muted">' . e($inq['customer_email']) . '</span>' : '' ?>
                            </td>
                            <td>
                                <?= e($inq['city_name']) ?><br>
                                <span class="text-muted"><?= e($inq['event_date'] ?: 'Flexible') ?></span>
                            </td>
                            <td>
                                <?= e($inq['design_title'] ?: ($inq['service_name'] ?: ($inq['category_name'] ?: 'General'))) ?>
                                <?= $inq['estimated_budget'] ? '<br><span class="text-muted">' . e($inq['estimated_budget']) . '</span>' : '' ?>
                            </td>
                            <td style="max-width: 240px;">
                                <span class="text-muted"><?= e($inq['message'] ?: '—') ?></span>
                                <?php if (!empty($inq['attachment_path'])): ?>
                                    <div><a href="<?= e(asset_url($inq['attachment_path'])) ?>" target="_blank" class="text-decoration-none">View Attachment</a></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= admin_status_pill((string) $inq['status']) ?>
                                <?php if (!empty($inq['lead_id'])): ?>
                                    <div class="mt-1">
                                        <a href="<?= e(base_url('admin/leads/index.php?lead_id=' . (int) $inq['lead_id'])) ?>" class="small text-decoration-none fw-semibold">
                                            <?= e($inq['lead_code']) ?> &rarr;
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <?php if (empty($inq['lead_id'])): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="convert_to_lead">
                                            <input type="hidden" name="id" value="<?= (int) $inq['id'] ?>">
                                            <button type="submit" class="btn sd-btn-dark btn-sm w-100">Create Lead</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_status">
                                        <input type="hidden" name="id" value="<?= (int) $inq['id'] ?>">
                                        <select name="status" class="form-select form-select-sm sd-input">
                                            <?php foreach (['new', 'converted_to_lead', 'closed', 'spam'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $inq['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn sd-btn-soft btn-sm">Save</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= admin_pagination_html($page, $totalPages, ['status' => $statusFilter]) ?>
<?php admin_render_footer(); ?>

