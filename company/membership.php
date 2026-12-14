<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$company = company_render_header('Partner Account Category', 'membership');
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['plan_id'])) {
    $planId = (int) $_POST['plan_id'];
    $planStmt = $pdo->prepare('SELECT id, name FROM membership_plans WHERE id = ? AND status = "active" LIMIT 1');
    $planStmt->execute([$planId]);
    $plan = $planStmt->fetch();
    if ($plan) {
        NotificationService::notifyAdmin(
            'system_alert',
            'Category Change Request: ' . $company['company_code'],
            sprintf('%s requested account category change to %s.', $company['company_name'], $plan['name']),
            'company',
            (int) $company['id'],
            'admin/companies/index.php'
        );
        $flash = 'Your request for ' . $plan['name'] . ' has been sent to Super Admin for review. No online payment is required.';
    }
}

$plans = $pdo->query('SELECT * FROM membership_plans WHERE status = "active" ORDER BY priority_rank ASC')->fetchAll();
$subsStmt = $pdo->prepare('SELECT ms.*, mp.name AS plan_name FROM membership_subscriptions ms JOIN membership_plans mp ON mp.id = ms.plan_id WHERE ms.company_id = ? ORDER BY ms.created_at DESC');
$subsStmt->execute([$company['id']]);
$subscriptions = $subsStmt->fetchAll();
?>

<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="alert alert-light border small mb-4">
    Account categories and activation are managed directly by Super Admin approval. No online payment gateway is required.
</div>

<div class="row g-3 mb-4">
    <?php foreach ($plans as $plan): ?>
        <?php $isCurrent = ($company['plan_name'] ?? '') === $plan['name']; ?>
        <div class="col-md-4">
            <div class="sd-card p-4 h-100 d-flex flex-column justify-content-between <?= $isCurrent ? 'border-dark' : '' ?>">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="sd-pill sd-pill-accent">Priority #<?= (int) $plan['priority_rank'] ?></span>
                        <?php if ($isCurrent): ?><span class="sd-pill sd-pill-success">Current</span><?php endif; ?>
                    </div>
                    <h3 class="h5 fw-bold mb-2"><?= e($plan['name']) ?></h3>
                    <p class="small text-muted mb-3"><?= e($plan['description']) ?></p>
                    <div class="small fw-semibold mb-3">
                        Lead Wave: <?= $plan['allocation_limit'] ? 'First ' . (int) $plan['allocation_limit'] . ' selected partners' : 'Generalized distribution pool' ?>
                    </div>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
                    <button type="submit" class="btn sd-btn-soft btn-sm w-100">Request Category Review</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Admin-Approved Account History</h2></div>
    <div class="table-responsive">
        <table class="table sd-table small mb-0">
            <thead><tr><th>Category</th><th>Status</th><th>Activated Via</th><th>Starts</th><th>Ends</th></tr></thead>
            <tbody>
                <?php if ($subscriptions === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Account category history will appear here once activated by Super Admin.</td></tr>
                <?php else: ?>
                    <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($sub['plan_name']) ?></td>
                            <td><?= company_status_pill((string) $sub['status']) ?></td>
                            <td><?= e($sub['activated_via']) ?></td>
                            <td><?= e($sub['starts_at'] ?? '—') ?></td>
                            <td><?= e($sub['ends_at'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php company_render_footer(); ?>
