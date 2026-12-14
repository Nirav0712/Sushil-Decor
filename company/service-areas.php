<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$company = company_render_header('Service Areas Management', 'service_areas');
$companyId = (int) $company['id'];
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'request_change') {
        $requestedIds = array_values(array_unique(array_filter(array_map('intval', $_POST['city_ids'] ?? []), static fn($id) => $id > 0)));
        $note = trim((string) ($_POST['request_note'] ?? ''));

        if ($requestedIds === []) {
            $error = 'Select at least one city for your service area change request.';
        } else {
            $pdo->prepare('
                INSERT INTO company_service_area_requests (company_id, requested_city_ids_json, request_note, status)
                VALUES (?, ?, ?, "pending")
            ')->execute([$companyId, json_encode($requestedIds), $note ?: null]);
            $reqId = (int) $pdo->lastInsertId();

            NotificationService::notifyAdmin(
                'system_alert',
                'Service Area Request: ' . $company['company_code'],
                sprintf('%s submitted a service area coverage change request (#%d).', $company['company_name'], $reqId),
                'company',
                $companyId,
                'admin/companies/index.php'
            );
            $flash = 'Your service area change request has been submitted for Super Admin approval. Active coverage remains unchanged until approved.';
        }
    }
}

$allCities = get_active_cities();
$cityNameMap = [];
foreach ($allCities as $c) {
    $cityNameMap[(int) $c['id']] = $c['name'];
}

$approvedStmt = $pdo->prepare('
    SELECT ci.id, ci.name, ci.state, cc.is_primary
    FROM company_cities cc
    JOIN cities ci ON ci.id = cc.city_id
    WHERE cc.company_id = ? AND cc.status = "active"
    ORDER BY cc.is_primary DESC, ci.name ASC
');
$approvedStmt->execute([$companyId]);
$approvedCities = $approvedStmt->fetchAll();
$approvedIds = array_map(static fn(array $r) => (int) $r['id'], $approvedCities);

$reqStmt = $pdo->prepare('SELECT * FROM company_service_area_requests WHERE company_id = ? ORDER BY created_at DESC LIMIT 20');
$reqStmt->execute([$companyId]);
$requests = $reqStmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-2">Approved Active Service Areas</h2>
            <p class="small text-muted mb-3">You receive leads only for these Super Admin approved cities.</p>
            <?php if ($approvedCities === []): ?>
                <div class="small text-muted">No active service cities assigned yet.</div>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($approvedCities as $ac): ?>
                        <span class="sd-pill <?= $ac['is_primary'] ? 'sd-pill-accent' : 'sd-pill-success' ?>">
                            <?= e($ac['name']) ?>, <?= e($ac['state']) ?><?= $ac['is_primary'] ? ' (Primary)' : '' ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-2">Request Service Area Update</h2>
            <p class="small text-muted mb-3">Select desired service cities below. Changes take effect only after Super Admin approval.</p>
            <form method="post" class="d-grid gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="request_change">
                <div class="d-flex flex-wrap gap-2 p-3 border rounded bg-light">
                    <?php foreach ($allCities as $c): ?>
                        <label class="form-check form-check-inline small m-0">
                            <input class="form-check-input" type="checkbox" name="city_ids[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $approvedIds, true) ? 'checked' : '' ?>>
                            <span class="form-check-label"><?= e($c['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Justification / Operational Capacity Note</label>
                    <textarea name="request_note" rows="2" class="form-control sd-input" placeholder="Explain team/warehouse coverage in requested cities..."></textarea>
                </div>
                <button type="submit" class="btn sd-btn-dark">Submit Request for Super Admin Approval</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">My Service Area Change Requests</h2></div>
            <div class="table-responsive">
                <table class="table sd-table small mb-0">
                    <thead><tr><th>Requested Cities</th><th>Note</th><th>Status</th><th>Review Note</th><th>Submitted</th></tr></thead>
                    <tbody>
                        <?php if ($requests === []): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No service area change requests submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($requests as $req): ?>
                                <?php
                                $ids = json_decode((string) $req['requested_city_ids_json'], true) ?: [];
                                $names = array_map(static fn($id) => $cityNameMap[(int) $id] ?? ('City #' . $id), $ids);
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= e(implode(', ', $names)) ?></td>
                                    <td class="text-muted"><?= e($req['request_note'] ?: '—') ?></td>
                                    <td><?= company_status_pill((string) $req['status']) ?></td>
                                    <td class="text-muted"><?= e($req['review_note'] ?: '—') ?></td>
                                    <td class="text-muted"><?= e($req['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php company_render_footer(); ?>

