<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Companies (Private)', 'companies');
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $postAction = (string) ($_POST['post_action'] ?? 'update_company');

    if ($postAction === 'review_area_request') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? '');
        $reviewNote = trim((string) ($_POST['review_note'] ?? ''));
        if ($reqId > 0 && in_array($decision, ['approved', 'rejected'], true)) {
            $rStmt = $pdo->prepare('SELECT * FROM company_service_area_requests WHERE id = ? AND status = "pending" LIMIT 1');
            $rStmt->execute([$reqId]);
            $reqRow = $rStmt->fetch();
            if ($reqRow) {
                $targetCid = (int) $reqRow['company_id'];
                if ($decision === 'approved') {
                    $cityIds = json_decode((string) $reqRow['requested_city_ids_json'], true) ?: [];
                    $pdo->prepare('DELETE FROM company_cities WHERE company_id = ?')->execute([$targetCid]);
                    $primStmt = $pdo->prepare('SELECT COALESCE(primary_city_id, 0) FROM companies WHERE id = ? LIMIT 1');
                    $primStmt->execute([$targetCid]);
                    $primCity = (int) $primStmt->fetchColumn();
                    $ccIns = $pdo->prepare('INSERT INTO company_cities (company_id, city_id, is_primary, status) VALUES (?, ?, ?, "active")');
                    foreach (array_unique(array_map('intval', $cityIds)) as $cityId) {
                        if ($cityId > 0) {
                            $ccIns->execute([$targetCid, $cityId, $cityId === $primCity ? 1 : 0]);
                        }
                    }
                }
                $pdo->prepare('UPDATE company_service_area_requests SET status = ?, reviewed_by_admin_id = ?, review_note = ?, reviewed_at = NOW() WHERE id = ?')
                    ->execute([$decision, (int) $admin['id'], $reviewNote ?: null, $reqId]);
                NotificationService::notifyCompany(
                    $targetCid,
                    'account_updated',
                    'Service Area Request ' . ucfirst($decision),
                    'Super Admin ' . $decision . ' your service area change request.' . ($reviewNote ? ' Note: ' . $reviewNote : ''),
                    'company',
                    $targetCid,
                    'company/service-areas.php'
                );
                $flash = 'Service area request ' . $decision . '.';
            }
        }
    } else {
    $cid = (int) ($_POST['company_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? 'active');
    $planId = isset($_POST['plan_id']) && $_POST['plan_id'] !== '' ? (int) $_POST['plan_id'] : null;

    if (in_array($newStatus, ['active', 'pending_verification', 'suspended', 'rejected'], true) && $cid > 0) {
        $verified = $newStatus === 'active' ? 1 : 0;
        $pdo->prepare('UPDATE companies SET status = ?, is_verified = ?, current_plan_id = COALESCE(?, current_plan_id) WHERE id = ?')
            ->execute([$newStatus, $verified, $planId, $cid]);

        // Update served cities if submitted
        if (isset($_POST['city_ids']) && is_array($_POST['city_ids'])) {
            $pdo->prepare('DELETE FROM company_cities WHERE company_id = ?')->execute([$cid]);
            $ccIns = $pdo->prepare('INSERT INTO company_cities (company_id, city_id, is_primary, status) VALUES (?, ?, ?, "active")');
            $primStmt = $pdo->prepare('SELECT COALESCE(primary_city_id, 0) FROM companies WHERE id = ? LIMIT 1');
        $primStmt->execute([$cid]);
        $primCity = (int) $primStmt->fetchColumn();
            foreach (array_unique(array_map('intval', $_POST['city_ids'])) as $cityId) {
                if ($cityId > 0) {
                    $ccIns->execute([$cid, $cityId, $cityId === $primCity ? 1 : 0]);
                }
            }
        }

        if ($newStatus === 'active') {
            $compStmt = $pdo->prepare('SELECT current_plan_id FROM companies WHERE id = ? LIMIT 1');
            $compStmt->execute([$cid]);
            $compRow = $compStmt->fetch();
            if ($compRow && !empty($compRow['current_plan_id'])) {
                $pdo->prepare('
                    INSERT INTO membership_subscriptions (company_id, plan_id, status, starts_at, ends_at, activated_via)
                    VALUES (?, ?, "active", NOW(), DATE_ADD(NOW(), INTERVAL 365 DAY), "admin_manual")
                ')->execute([$cid, $compRow['current_plan_id']]);
            }

            NotificationService::notifyCompany(
                $cid,
                'account_approved',
                'Partner Account Activated',
                'Your Sushil Decor partner account has been verified and activated by Super Admin.',
                'company',
                $cid,
                'company/dashboard.php'
            );
        }
        $flash = 'Partner company updated successfully.';
    }
    }
}

$pendingAreaReqs = $pdo->query('
    SELECT r.*, c.company_code, c.company_name
    FROM company_service_area_requests r
    JOIN companies c ON c.id = r.company_id
    WHERE r.status = "pending"
    ORDER BY r.created_at ASC
')->fetchAll();
$cityLookup = [];
foreach (get_active_cities() as $ct) {
    $cityLookup[(int) $ct['id']] = $ct['name'];
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$where = $statusFilter !== '' ? 'WHERE c.status = ?' : '';

$plans = $pdo->query('SELECT id, name FROM membership_plans WHERE status = "active" ORDER BY priority_rank ASC')->fetchAll();
$cities = get_active_cities();

$stmt = $pdo->prepare("
    SELECT c.*, ci.name AS primary_city_name, mp.name AS plan_name,
           GROUP_CONCAT(cc.city_id) AS served_city_ids,
           (SELECT COUNT(*) FROM leads l WHERE l.accepted_company_id = c.id) AS accepted_leads_count
    FROM companies c
    LEFT JOIN cities ci ON ci.id = c.primary_city_id
    LEFT JOIN membership_plans mp ON mp.id = c.current_plan_id
    LEFT JOIN company_cities cc ON cc.company_id = c.id AND cc.status = 'active'
    {$where}
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$companies = $stmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<?php if ($pendingAreaReqs !== []): ?>
    <div class="sd-card p-4 mb-4 border-warning">
        <h2 class="h6 fw-bold mb-3">Pending Service Area Change Requests (<?= count($pendingAreaReqs) ?>)</h2>
        <div class="d-grid gap-2">
            <?php foreach ($pendingAreaReqs as $ar): ?>
                <?php
                $reqIds = json_decode((string) $ar['requested_city_ids_json'], true) ?: [];
                $reqNames = array_map(static fn($id) => $cityLookup[(int) $id] ?? ('#' . $id), $reqIds);
                ?>
                <div class="p-3 bg-light rounded border d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div>
                        <strong><?= e($ar['company_name']) ?></strong> (<?= e($ar['company_code']) ?>) requested:
                        <span class="fw-semibold"><?= e(implode(', ', $reqNames)) ?></span>
                        <?= $ar['request_note'] ? '<div class="text-muted">' . e($ar['request_note']) . '</div>' : '' ?>
                    </div>
                    <form method="post" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_action" value="review_area_request">
                        <input type="hidden" name="request_id" value="<?= (int) $ar['id'] ?>">
                        <input type="text" name="review_note" class="form-control form-control-sm sd-input" placeholder="Review note" style="max-width:160px;">
                        <button type="submit" name="decision" value="approved" class="btn btn-sm sd-btn-dark">Approve</button>
                        <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="sd-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php" class="btn btn-sm <?= $statusFilter === '' ? 'sd-btn-dark' : 'sd-btn-soft' ?>">All Studios</a>
        <?php foreach (['pending_verification', 'active', 'suspended', 'rejected'] as $st): ?>
            <a href="index.php?status=<?= $st ?>" class="btn btn-sm <?= $statusFilter === $st ? 'sd-btn-dark' : 'sd-btn-soft' ?>">
                <?= e(ucfirst(str_replace('_', ' ', $st))) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <input type="search" class="form-control sd-input" style="max-width: 260px;" placeholder="Filter studios..." data-table-filter="#companiesTbody">
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead>
                <tr>
                    <th>Company ID</th>
                    <th>Studio &amp; Contact</th>
                    <th>Primary City &amp; Reach</th>
                    <th>Category &amp; Leads</th>
                    <th>Status</th>
                    <th>Super Admin Controls</th>
                </tr>
            </thead>
            <tbody id="companiesTbody">
                <?php foreach ($companies as $comp): ?>
                    <?php $servedIds = array_map('intval', array_filter(explode(',', (string) ($comp['served_city_ids'] ?? '')))); ?>
                    <tr>
                        <td class="fw-semibold"><?= e($comp['company_code']) ?></td>
                        <td>
                            <strong><?= e($comp['company_name']) ?></strong><br>
                            <span class="text-muted"><?= e($comp['owner_name']) ?> &bull; <?= e($comp['phone']) ?></span><br>
                            <span class="text-muted"><?= e($comp['email']) ?></span>
                        </td>
                        <td>
                            <?= e($comp['primary_city_name'] ?? '—') ?><br>
                            <span class="text-muted"><?= count($servedIds) ?> city coverage</span>
                        </td>
                        <td>
                            <strong><?= e($comp['plan_name'] ?? 'Unassigned') ?></strong><br>
                            <span class="text-muted"><?= (int) $comp['accepted_leads_count'] ?> won lead(s)</span>
                        </td>
                        <td><?= admin_status_pill((string) $comp['status']) ?></td>
                        <td style="min-width: 280px;">
                            <form method="post" class="d-grid gap-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="company_id" value="<?= (int) $comp['id'] ?>">
                                <div class="d-flex gap-1">
                                    <select name="plan_id" class="form-select form-select-sm sd-input">
                                        <?php foreach ($plans as $pl): ?>
                                            <option value="<?= (int) $pl['id'] ?>" <?= (int) $comp['current_plan_id'] === (int) $pl['id'] ? 'selected' : '' ?>><?= e($pl['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="status" class="form-select form-select-sm sd-input">
                                        <?php foreach (['active', 'pending_verification', 'suspended', 'rejected'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $comp['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn sd-btn-dark btn-sm">Save</button>
                                </div>
                                <details class="mt-1">
                                    <summary class="small text-muted" style="cursor:pointer;">Covered Cities (<?= count($servedIds) ?>)</summary>
                                    <div class="d-flex flex-wrap gap-2 p-2 bg-light rounded mt-1">
                                        <?php foreach ($cities as $c): ?>
                                            <label class="form-check form-check-inline m-0 small">
                                                <input class="form-check-input" type="checkbox" name="city_ids[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $servedIds, true) ? 'checked' : '' ?>>
                                                <span class="form-check-label"><?= e($c['name']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_render_footer(); ?>
