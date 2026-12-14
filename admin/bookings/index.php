<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/LeadDistributionService.php';

$admin = admin_render_header('Booking Requests', 'bookings');
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $bkId = (int) ($_POST['id'] ?? 0);

    if ($action === 'set_status' && $bkId > 0) {
        $st = (string) ($_POST['status'] ?? 'pending');
        if (in_array($st, ['pending', 'under_review', 'confirmed', 'cancelled'], true)) {
            $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$st, $bkId]);
            $flash = 'Booking request status updated.';
        }
    } elseif ($action === 'create_lead' && $bkId > 0) {
        $lid = LeadDistributionService::createLeadFromBooking($bkId);
        $flash = "Booking linked to Lead #{$lid}.";
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$where = $statusFilter !== '' ? 'WHERE b.status = ?' : '';

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b {$where}");
$cntStmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "
    SELECT b.*, ec.name AS category_name, dd.title AS design_title, l.id AS lead_id, l.lead_code
    FROM bookings b
    LEFT JOIN event_categories ec ON ec.id = b.event_category_id
    LEFT JOIN decoration_designs dd ON dd.id = b.design_id
    LEFT JOIN leads l ON l.booking_id = b.id
    {$where}
    ORDER BY b.created_at DESC, b.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$bookings = $stmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="sd-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php" class="btn btn-sm <?= $statusFilter === '' ? 'sd-btn-dark' : 'sd-btn-soft' ?>">All</a>
        <?php foreach (['pending', 'under_review', 'confirmed', 'cancelled'] as $st): ?>
            <a href="index.php?status=<?= $st ?>" class="btn btn-sm <?= $statusFilter === $st ? 'sd-btn-dark' : 'sd-btn-soft' ?>">
                <?= e(ucfirst(str_replace('_', ' ', $st))) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <input type="search" class="form-control sd-input" style="max-width: 260px;" placeholder="Filter bookings..." data-table-filter="#bookingsTbody">
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead>
                <tr>
                    <th>Booking Code</th>
                    <th>Host</th>
                    <th>Event Date &amp; Venue</th>
                    <th>Design / Occasion</th>
                    <th>Budget &amp; Guests</th>
                    <th>Status / Lead</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="bookingsTbody">
                <?php if ($bookings === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No booking requests yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $bk): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($bk['booking_code']) ?></td>
                            <td>
                                <strong><?= e($bk['customer_name']) ?></strong><br>
                                <span class="text-muted"><?= e($bk['customer_phone']) ?></span>
                            </td>
                            <td>
                                <strong><?= e($bk['event_date']) ?></strong> (<?= e($bk['event_time_slot'] ?: 'Flexible') ?>)<br>
                                <span class="text-muted"><?= e($bk['city_name']) ?><?= $bk['venue_name'] ? ' &bull; ' . e($bk['venue_name']) : '' ?></span>
                            </td>
                            <td>
                                <?= e($bk['design_title'] ?: ($bk['category_name'] ?: 'Custom Consultation')) ?>
                            </td>
                            <td>
                                <?= e($bk['budget_range'] ?: '—') ?><br>
                                <span class="text-muted"><?= $bk['guest_count'] ? (int) $bk['guest_count'] . ' guests' : 'Guests N/A' ?></span>
                            </td>
                            <td>
                                <?= admin_status_pill((string) $bk['status']) ?>
                                <?php if (!empty($bk['lead_id'])): ?>
                                    <div class="mt-1">
                                        <a href="<?= e(base_url('admin/leads/index.php?lead_id=' . (int) $bk['lead_id'])) ?>" class="small text-decoration-none fw-semibold">
                                            <?= e($bk['lead_code']) ?> &rarr;
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <?php if (empty($bk['lead_id'])): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="create_lead">
                                            <input type="hidden" name="id" value="<?= (int) $bk['id'] ?>">
                                            <button type="submit" class="btn sd-btn-dark btn-sm w-100">Create Lead</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_status">
                                        <input type="hidden" name="id" value="<?= (int) $bk['id'] ?>">
                                        <select name="status" class="form-select form-select-sm sd-input">
                                            <?php foreach (['pending', 'under_review', 'confirmed', 'cancelled'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $bk['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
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

