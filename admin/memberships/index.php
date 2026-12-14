<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Membership Management', 'memberships');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_plan') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $priorityRank = max(1, (int) ($_POST['priority_rank'] ?? 1));
        $allocLimit = $_POST['allocation_limit'] !== '' ? max(1, (int) $_POST['allocation_limit']) : null;
        $cycleDays = max(1, (int) ($_POST['billing_cycle_days'] ?? 365));
        $description = trim((string) ($_POST['description'] ?? ''));
        $featuresRaw = trim((string) ($_POST['features_lines'] ?? ''));
        $featuresArr = array_values(array_filter(array_map('trim', explode("\n", $featuresRaw))));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($id > 0 && $name !== '') {
            $pdo->prepare('
                UPDATE membership_plans
                SET name = ?, priority_rank = ?, allocation_limit = ?, billing_cycle_days = ?,
                    description = ?, features_json = ?, status = ?
                WHERE id = ?
            ')->execute([
                $name, $priorityRank, $allocLimit, $cycleDays,
                $description ?: null, json_encode($featuresArr, JSON_UNESCAPED_UNICODE), $status, $id,
            ]);
            $flash = "Account category '{$name}' updated.";
        }
    } elseif ($action === 'cancel_sub') {
        $subId = (int) ($_POST['sub_id'] ?? 0);
        $pdo->prepare('UPDATE membership_subscriptions SET status = "cancelled" WHERE id = ?')->execute([$subId]);
        $flash = 'Subscription record marked cancelled.';
    }
}

$editingPlan = null;
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM membership_plans WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editingPlan = $stmt->fetch() ?: null;
}

$plans = $pdo->query('
    SELECT mp.*, (SELECT COUNT(*) FROM companies c WHERE c.current_plan_id = mp.id AND c.status = "active") AS active_companies_count
    FROM membership_plans mp
    ORDER BY mp.priority_rank ASC
')->fetchAll();

$subscriptions = $pdo->query('
    SELECT ms.*, c.company_code, c.company_name, mp.name AS plan_name
    FROM membership_subscriptions ms
    JOIN companies c ON c.id = ms.company_id
    JOIN membership_plans mp ON mp.id = ms.plan_id
    ORDER BY ms.created_at DESC
    LIMIT 50
')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="alert alert-light border small mb-4">
    Membership tiers define partner priority waves (Platinum &rarr; Gold &rarr; Premium) and are assigned/activated by Super Admin without online payment.
</div>

<?php if ($editingPlan): ?>
    <?php $featLines = implode("\n", json_decode((string) ($editingPlan['features_json'] ?? '[]'), true) ?: []); ?>
    <div class="sd-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">Edit Account Category: <?= e($editingPlan['name']) ?></h2>
            <a href="index.php" class="btn sd-btn-soft btn-sm">Cancel</a>
        </div>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_plan">
            <input type="hidden" name="id" value="<?= (int) $editingPlan['id'] ?>">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Category Name</label>
                <input type="text" name="name" value="<?= e($editingPlan['name']) ?>" class="form-control sd-input" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Priority Rank</label>
                <input type="number" name="priority_rank" min="1" value="<?= (int) $editingPlan['priority_rank'] ?>" class="form-control sd-input">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Lead Allocation Limit</label>
                <input type="number" name="allocation_limit" min="1" value="<?= e((string) ($editingPlan['allocation_limit'] ?? '')) ?>" class="form-control sd-input" placeholder="Blank = Pool">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Cycle Days</label>
                <input type="number" name="billing_cycle_days" min="1" value="<?= (int) $editingPlan['billing_cycle_days'] ?>" class="form-control sd-input">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select sd-input">
                    <option value="active" <?= $editingPlan['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $editingPlan['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Description</label>
                <textarea name="description" rows="3" class="form-control sd-input"><?= e($editingPlan['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Category Benefits (one per line)</label>
                <textarea name="features_lines" rows="3" class="form-control sd-input"><?= e($featLines) ?></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn sd-btn-dark">Save Category Changes</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($plans as $plan): ?>
        <?php $features = json_decode((string) ($plan['features_json'] ?? '[]'), true) ?: []; ?>
        <div class="col-md-4">
            <div class="sd-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="sd-pill sd-pill-accent">Priority #<?= (int) $plan['priority_rank'] ?></span>
                        <?= admin_status_pill((string) $plan['status']) ?>
                    </div>
                    <h3 class="h5 fw-bold mb-1"><?= e($plan['name']) ?></h3>
                    <div class="small text-muted mb-3"><?= (int) $plan['active_companies_count'] ?> active partner(s) &bull; <?= $plan['allocation_limit'] ? 'Max ' . (int) $plan['allocation_limit'] . ' per wave' : 'Generalized Pool' ?></div>
                    <p class="small text-muted mb-3"><?= e($plan['description']) ?></p>
                    <?php if ($features !== []): ?>
                        <ul class="list-unstyled small text-muted mb-3 d-grid gap-1">
                            <?php foreach ($features as $feat): ?>
                                <li>&bull; <?= e((string) $feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <a href="index.php?edit=<?= (int) $plan['id'] ?>" class="btn sd-btn-soft btn-sm w-100">Edit Category Rules</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Partner Category Activations</h2>
        <span class="small text-muted"><?= count($subscriptions) ?> record(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead><tr><th>Partner</th><th>Category</th><th>Activated Via</th><th>Period</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php if ($subscriptions === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No manual activations recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td><strong><?= e($sub['company_name']) ?></strong><br><span class="text-muted"><?= e($sub['company_code']) ?></span></td>
                            <td><?= e($sub['plan_name']) ?></td>
                            <td><?= e($sub['activated_via']) ?></td>
                            <td><?= e($sub['starts_at'] ?? '—') ?> &rarr; <?= e($sub['ends_at'] ?? '—') ?></td>
                            <td><?= admin_status_pill((string) $sub['status']) ?></td>
                            <td>
                                <?php if ($sub['status'] === 'active'): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_sub">
                                        <input type="hidden" name="sub_id" value="<?= (int) $sub['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_render_footer(); ?>
