<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$admin = admin_render_header('Overview', 'overview');

$pdo = db();

$kpi = [
    'total_leads'       => (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn(),
    'actionable_leads'  => (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status IN ("new", "sla_expired")')->fetchColumn(),
    'accepted_leads'    => (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status = "accepted"')->fetchColumn(),
    'inquiries_new'     => (int) $pdo->query('SELECT COUNT(*) FROM inquiries WHERE status = "new"')->fetchColumn(),
    'bookings_pending'  => (int) $pdo->query('SELECT COUNT(*) FROM bookings WHERE status = "pending"')->fetchColumn(),
    'active_companies'  => (int) $pdo->query('SELECT COUNT(*) FROM companies WHERE status = "active"')->fetchColumn(),
    'pending_companies' => (int) $pdo->query('SELECT COUNT(*) FROM companies WHERE status = "pending_verification"')->fetchColumn(),
    'active_services'   => (int) $pdo->query('SELECT COUNT(*) FROM services WHERE status = "active"')->fetchColumn(),
    'active_designs'    => (int) $pdo->query('SELECT COUNT(*) FROM decoration_designs WHERE status = "active"')->fetchColumn(),
];

// Chart 1: Leads over last 14 days
$trendRows = $pdo->query('
    SELECT DATE(created_at) AS day, COUNT(*) AS cnt
    FROM leads
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
')->fetchAll();
$trendMap = [];
foreach ($trendRows as $r) {
    $trendMap[$r['day']] = (int) $r['cnt'];
}
$trendLabels = [];
$trendValues = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $trendLabels[] = date('d M', strtotime($d));
    $trendValues[] = $trendMap[$d] ?? 0;
}

// Chart 2: Lead Status Breakdown
$statusRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM leads GROUP BY status')->fetchAll();
$statusLabels = [];
$statusValues = [];
foreach ($statusRows as $sr) {
    $statusLabels[] = ucfirst(str_replace('_', ' ', (string) $sr['status']));
    $statusValues[] = (int) $sr['cnt'];
}

// Chart 3: Top Cities Demand
$cityRows = $pdo->query('SELECT city_name, COUNT(*) AS cnt FROM leads GROUP BY city_name ORDER BY cnt DESC LIMIT 6')->fetchAll();
$cityLabels = array_column($cityRows, 'city_name');
$cityValues = array_map('intval', array_column($cityRows, 'cnt'));

$recentLeads = $pdo->query('
    SELECT l.*, ec.name AS category_name, c.company_name AS accepted_company_name
    FROM leads l
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    LEFT JOIN companies c ON c.id = l.accepted_company_id
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 8
')->fetchAll();

$recentActivity = $pdo->query('
    SELECT lal.*, l.lead_code
    FROM lead_activity_logs lal
    JOIN leads l ON l.id = lal.lead_id
    ORDER BY lal.created_at DESC, lal.id DESC
    LIMIT 8
')->fetchAll();
?>

<!-- Top KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Actionable Leads</span>
                <span class="sd-kpi-icon"><i data-lucide="git-branch" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= $kpi['actionable_leads'] ?></div>
            <div class="small text-muted mt-1"><?= $kpi['total_leads'] ?> total &bull; <a href="<?= e(base_url('admin/leads/index.php')) ?>" class="text-decoration-none">Open Queue &rarr;</a></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Accepted Leads</span>
                <span class="sd-kpi-icon"><i data-lucide="check-circle-2" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= $kpi['accepted_leads'] ?></div>
            <div class="small text-muted mt-1"><?= $kpi['bookings_pending'] ?> pending bookings</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Partner Studios</span>
                <span class="sd-kpi-icon"><i data-lucide="building-2" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= $kpi['active_companies'] ?></div>
            <div class="small text-muted mt-1">
                <a href="<?= e(base_url('admin/companies/index.php')) ?>" class="text-decoration-none"><?= $kpi['pending_companies'] ?> pending verification &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sd-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Catalog &amp; Services</span>
                <span class="sd-kpi-icon"><i data-lucide="sparkles" class="sd-icon-sm"></i></span>
            </div>
            <div class="sd-kpi-value"><?= $kpi['active_services'] ?> <span class="fs-6 fw-normal text-muted">services</span></div>
            <div class="small text-muted mt-1"><?= $kpi['active_designs'] ?> active decoration designs</div>
        </div>
    </div>
</div>

<!-- Analytics Row (Chart.js) -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="sd-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Lead Inflow (Last 14 Days)</h2>
                    <span class="small text-muted">Inquiries &amp; bookings converted to leads</span>
                </div>
                <a href="<?= e(base_url('admin/reports/index.php')) ?>" class="btn sd-btn-soft btn-sm">Full Reports</a>
            </div>
            <div style="height: 220px;"><canvas id="leadTrendChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="sd-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-1">Lead Status Split</h2>
            <span class="small text-muted d-block mb-3">Pipeline distribution</span>
            <?php if ($statusValues === []): ?>
                <div class="text-muted small py-5 text-center">No lead records yet.</div>
            <?php else: ?>
                <div style="height: 200px;"><canvas id="leadStatusChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="sd-card p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-1">Top Cities Demand</h2>
            <span class="small text-muted d-block mb-3">Leads by city</span>
            <?php if ($cityValues === []): ?>
                <div class="text-muted small py-5 text-center">No city lead volume yet.</div>
            <?php else: ?>
                <div style="height: 200px;"><canvas id="cityDemandChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Inbound Leads (Live Polling) + Activity Feed -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="sd-card p-3 p-md-4" id="liveLeadsContainer">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Inbound Leads</h2>
                <a href="<?= e(base_url('admin/leads/index.php')) ?>" class="btn sd-btn-dark btn-sm">Manage Leads</a>
            </div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Customer</th>
                            <th>City</th>
                            <th>Stage</th>
                            <th>Status</th>
                            <th>Partner</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentLeads === []): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No leads recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLeads as $lead): ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <a href="<?= e(base_url('admin/leads/index.php?lead_id=' . (int) $lead['id'])) ?>" class="text-decoration-none text-dark"><?= e($lead['lead_code']) ?></a>
                                    </td>
                                    <td><?= e($lead['customer_name']) ?><br><span class="text-muted"><?= e($lead['customer_phone']) ?></span></td>
                                    <td><?= e($lead['city_name']) ?></td>
                                    <td><?= admin_status_pill((string) $lead['distribution_stage']) ?></td>
                                    <td><?= admin_status_pill((string) $lead['status']) ?></td>
                                    <td><?= e($lead['accepted_company_name'] ?? '—') ?></td>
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
                <div class="text-muted small py-4 text-center">No activity logged yet.</div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($recentActivity as $act): ?>
                        <div class="border-bottom pb-2">
                            <div class="d-flex justify-content-between align-items-center small">
                                <span class="fw-semibold"><?= e($act['lead_code']) ?></span>
                                <span class="text-muted" style="font-size:0.72rem;"><?= e($act['created_at']) ?></span>
                            </div>
                            <div class="small text-muted"><?= e($act['description']) ?></div>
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
    const trendEl = document.getElementById('leadTrendChart');
    if (trendEl) {
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: <?= json_encode($trendLabels) ?>,
                datasets: [{
                    label: 'Leads',
                    data: <?= json_encode($trendValues) ?>,
                    borderColor: '#8c6f3d',
                    backgroundColor: 'rgba(181, 148, 91, 0.12)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const statusEl = document.getElementById('leadStatusChart');
    if (statusEl) {
        new Chart(statusEl, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusLabels) ?>,
                datasets: [{
                    data: <?= json_encode($statusValues) ?>,
                    backgroundColor: ['#b5945b', '#18181b', '#10b981', '#ef4444', '#64748b', '#f59e0b']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
            }
        });
    }

    const cityEl = document.getElementById('cityDemandChart');
    if (cityEl) {
        new Chart(cityEl, {
            type: 'bar',
            data: {
                labels: <?= json_encode($cityLabels) ?>,
                datasets: [{
                    label: 'Leads',
                    data: <?= json_encode($cityValues) ?>,
                    backgroundColor: '#b5945b',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>

<?php admin_render_footer(); ?>
