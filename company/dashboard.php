<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$company = company_render_header('Partner Overview', 'dashboard');
$companyId = (int) $company['id'];
$pdo = db();

// Strictly scoped KPI summary for this authenticated company only
$statsStmt = $pdo->prepare('
    SELECT
        COUNT(*) AS total_assigned,
        SUM(la.status = "pending" AND la.sla_expires_at > NOW() AND la.assigned_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS new_leads,
        SUM(la.status = "pending" AND la.sla_expires_at > NOW()) AS pending_responses,
        SUM(la.status = "accepted" AND l.accepted_company_id = ?) AS accepted_leads,
        SUM(la.status = "rejected") AS rejected_leads,
        SUM(la.status = "expired" OR (la.status = "pending" AND la.sla_expires_at <= NOW())) AS expired_leads,
        SUM(la.status = "accepted" AND l.accepted_company_id = ? AND l.source_type = "booking") AS converted_bookings
    FROM lead_assignments la
    JOIN leads l ON l.id = la.lead_id
    WHERE la.company_id = ?
');
$statsStmt->execute([$companyId, $companyId, $companyId]);
$stats = $statsStmt->fetch() ?: [];

$unreadNotifsStmt = $pdo->prepare('SELECT COUNT(*) FROM company_notifications WHERE company_id = ? AND is_read = 0');
$unreadNotifsStmt->execute([$companyId]);
$unreadNotifs = (int) $unreadNotifsStmt->fetchColumn();

// Monthly lead stats (Last 6 months for this company)
$monthlyStmt = $pdo->prepare('
    SELECT DATE_FORMAT(la.assigned_at, "%Y-%m") AS ym,
           COUNT(*) AS assigned_cnt,
           SUM(la.status = "accepted") AS accepted_cnt
    FROM lead_assignments la
    WHERE la.company_id = ? AND la.assigned_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY DATE_FORMAT(la.assigned_at, "%Y-%m")
    ORDER BY ym ASC
');
$monthlyStmt->execute([$companyId]);
$monthlyMap = [];
foreach ($monthlyStmt->fetchAll() as $mr) {
    $monthlyMap[$mr['ym']] = $mr;
}
$monthLabels = [];
$monthAssigned = [];
$monthAccepted = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $monthLabels[] = date('M Y', strtotime($ym . '-01'));
    $monthAssigned[] = (int) ($monthlyMap[$ym]['assigned_cnt'] ?? 0);
    $monthAccepted[] = (int) ($monthlyMap[$ym]['accepted_cnt'] ?? 0);
}

// Upcoming event dates (accepted leads for this company)
$upcomingStmt = $pdo->prepare('
    SELECT l.id, l.lead_code, l.city_name, l.event_date, l.customer_name, ec.name AS category_name
    FROM leads l
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    WHERE l.accepted_company_id = ? AND l.event_date IS NOT NULL AND l.event_date >= CURDATE()
    ORDER BY l.event_date ASC
    LIMIT 6
');
$upcomingStmt->execute([$companyId]);
$upcomingEvents = $upcomingStmt->fetchAll();

// Recent lead activity for this company
$activityStmt = $pdo->prepare('
    SELECT lr.action, lr.response_note, lr.created_at, l.lead_code, l.id AS lead_id
    FROM lead_responses lr
    JOIN leads l ON l.id = lr.lead_id
    WHERE lr.company_id = ?
    ORDER BY lr.created_at DESC, lr.id DESC
    LIMIT 8
');
$activityStmt->execute([$companyId]);
$recentActivity = $activityStmt->fetchAll();

// Recent assigned leads
$recentStmt = $pdo->prepare('
    SELECT la.*, l.lead_code, l.city_name, l.event_date, l.budget_range, l.status AS lead_status,
           ec.name AS category_name
    FROM lead_assignments la
    JOIN leads l ON l.id = la.lead_id
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    WHERE la.company_id = ?
    ORDER BY la.assigned_at DESC, la.id DESC
    LIMIT 8
');
$recentStmt->execute([$companyId]);
$assignments = $recentStmt->fetchAll();
?>

<?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4" role="status">
        <div class="fw-bold mb-1">Welcome to Sushil Decor! Your Partner Registration Is Recorded.</div>
        <div class="small">Thank you for joining our curated partner network. Your Unique Company ID is <strong><?= e($company['company_code']) ?></strong>. Super Admin will review and activate your studio shortly.</div>
    </div>
<?php endif; ?>

<?php if ($company['status'] !== 'active'): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1">Account Pending Super Admin Verification</div>
        <div class="small">
            Your Unique Company ID is <strong><?= e($company['company_code']) ?></strong>.
            Your studio will receive assigned city leads once Super Admin activates your account.
        </div>
    </div>
<?php endif; ?>

<!-- 8 Company KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Assigned Leads</span>
                <span class="sd-kpi-icon"><i data-lucide="inbox" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= (int) ($stats['total_assigned'] ?? 0) ?></div>
            <div class="small text-muted mt-1"><?= (int) ($stats['new_leads'] ?? 0) ?> new in last 24h</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Pending Responses</span>
                <span class="sd-kpi-icon"><i data-lucide="clock" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= (int) ($stats['pending_responses'] ?? 0) ?></div>
            <div class="small text-muted mt-1"><a href="<?= e(base_url('company/leads.php?status=pending')) ?>" class="text-decoration-none">Respond before SLA &rarr;</a></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Accepted Leads</span>
                <span class="sd-kpi-icon"><i data-lucide="check-circle-2" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= (int) ($stats['accepted_leads'] ?? 0) ?></div>
            <div class="small text-muted mt-1"><?= (int) ($stats['converted_bookings'] ?? 0) ?> converted bookings</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Rejected / Expired / Alerts</span>
                <span class="sd-kpi-icon"><i data-lucide="bell" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= (int) ($stats['rejected_leads'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">/ <?= (int) ($stats['expired_leads'] ?? 0) ?></span></div>
            <div class="small text-muted mt-1"><a href="<?= e(base_url('company/notifications.php')) ?>" class="text-decoration-none"><?= $unreadNotifs ?> unread notification(s) &rarr;</a></div>
        </div>
    </div>
</div>

<!-- Monthly Lead Statistics Chart + Upcoming Event Dates -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="sd-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Monthly Lead Statistics</h2>
                    <span class="small text-muted">Assigned vs. Accepted leads (Last 6 months)</span>
                </div>
            </div>
            <div style="height: 220px;"><canvas id="companyMonthlyChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sd-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3">Upcoming Event Dates</h2>
            <?php if ($upcomingEvents === []): ?>
                <div class="text-muted small py-5 text-center">No upcoming accepted event dates scheduled yet.</div>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($upcomingEvents as $ev): ?>
                        <a href="<?= e(base_url('company/lead-details.php?id=' . (int) $ev['id'])) ?>" class="text-decoration-none text-dark p-2 rounded border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small fw-bold"><?= e($ev['customer_name']) ?> &bull; <?= e($ev['city_name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= e($ev['lead_code']) ?> &bull; <?= e($ev['category_name'] ?? 'Custom') ?></div>
                            </div>
                            <span class="sd-pill sd-pill-accent"><?= e($ev['event_date']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Live Recent Assigned Leads + Recent Activity -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sd-card p-3 p-md-4" id="liveCompanyLeadsContainer">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Assigned Leads</h2>
                <a href="<?= e(base_url('company/leads.php')) ?>" class="btn sd-btn-dark btn-sm">Open My Leads</a>
            </div>
            <div class="table-responsive">
                <table class="table sd-table small mb-0">
                    <thead><tr><th>Lead</th><th>Occasion &amp; City</th><th>Event Date</th><th>SLA Timer</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($assignments === []): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No leads assigned to your studio yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): ?>
                                <?php $expTs = strtotime((string) $a['sla_expires_at']); ?>
                                <tr class="sd-lead-card">
                                    <td class="fw-semibold">
                                        <a href="<?= e(base_url('company/lead-details.php?id=' . (int) $a['lead_id'])) ?>" class="text-decoration-none text-dark"><?= e($a['lead_code']) ?></a>
                                    </td>
                                    <td><?= e($a['category_name'] ?? 'Custom') ?><br><span class="text-muted"><?= e($a['city_name']) ?></span></td>
                                    <td><?= e($a['event_date'] ?: 'Flexible') ?></td>
                                    <td>
                                        <?php if ($a['status'] === 'pending'): ?>
                                            <span class="sd-pill sd-pill-warning" data-sla-expires-ts="<?= (int) $expTs ?>">Calculating...</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= company_status_pill((string) $a['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sd-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3">Recent Lead Activity</h2>
            <?php if ($recentActivity === []): ?>
                <div class="text-muted small py-4 text-center">No lead responses logged yet.</div>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($recentActivity as $act): ?>
                        <div class="border-bottom pb-2">
                            <div class="d-flex justify-content-between small">
                                <a href="<?= e(base_url('company/lead-details.php?id=' . (int) $act['lead_id'])) ?>" class="fw-semibold text-decoration-none text-dark"><?= e($act['lead_code']) ?></a>
                                <span class="text-muted" style="font-size:0.72rem;"><?= e(str_replace('_', ' ', $act['action'])) ?></span>
                            </div>
                            <div class="small text-muted"><?= e($act['response_note'] ?: 'Action recorded') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    const ctx = document.getElementById('companyMonthlyChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthLabels) ?>,
            datasets: [
                { label: 'Assigned', data: <?= json_encode($monthAssigned) ?>, backgroundColor: '#b5945b', borderRadius: 6 },
                { label: 'Accepted', data: <?= json_encode($monthAccepted) ?>, backgroundColor: '#18181b', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>

<?php company_render_footer(); ?>
