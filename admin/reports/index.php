<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    require_admin();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sushil-decor-leads-report-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    $safeCell = static function ($val): string {
        $s = (string) ($val ?? '');
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $s;
        }
        return $s;
    };
    fputcsv($out, ['Lead Code', 'Source', 'Customer', 'Phone', 'City', 'Event Date', 'Budget', 'Stage', 'Status', 'Created At']);
    $rows = db()->query('SELECT lead_code, source_type, customer_name, customer_phone, city_name, event_date, budget_range, distribution_stage, status, created_at FROM leads ORDER BY created_at DESC')->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCell, $r));
    }
    fclose($out);
    exit;
}

$admin = admin_render_header('Reports & Analytics', 'reports');
$pdo = db();

$cityDemand = $pdo->query('
    SELECT city_name, COUNT(*) AS lead_count,
           SUM(status = "accepted") AS accepted_count,
           SUM(status = "sla_expired") AS expired_count
    FROM leads
    GROUP BY city_name
    ORDER BY lead_count DESC
')->fetchAll();

$catDemand = $pdo->query('
    SELECT COALESCE(ec.name, "Custom / Unspecified") AS category_name, COUNT(*) AS cnt
    FROM leads l
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    GROUP BY ec.name
    ORDER BY cnt DESC
')->fetchAll();

$partnerPerf = $pdo->query('
    SELECT c.company_code, c.company_name,
           COUNT(la.id) AS total_assigned,
           SUM(la.status = "accepted") AS total_accepted,
           SUM(la.status = "rejected") AS total_rejected,
           SUM(la.status = "expired") AS total_expired
    FROM companies c
    LEFT JOIN lead_assignments la ON la.company_id = c.id
    GROUP BY c.id
    ORDER BY total_accepted DESC, total_assigned DESC
')->fetchAll();

$topDesigns = $pdo->query('SELECT title, views_count, base_price FROM decoration_designs WHERE status = "active" ORDER BY views_count DESC LIMIT 6')->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="small text-muted mb-0">Live city demand, category mix, partner SLA accountability, and catalog engagement.</p>
    <a href="index.php?export=csv" class="btn sd-btn-dark btn-sm">Export Leads CSV</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="sd-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">City Lead Volume vs. Accepted</h2>
            <?php if ($cityDemand === []): ?>
                <div class="text-muted small py-5 text-center">No city lead data recorded yet.</div>
            <?php else: ?>
                <div style="height: 260px;"><canvas id="reportCityChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="sd-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Demand by Event Category</h2>
            <?php if ($catDemand === []): ?>
                <div class="text-muted small py-5 text-center">No category demand data recorded yet.</div>
            <?php else: ?>
                <div style="height: 260px;"><canvas id="reportCategoryChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Partner SLA Performance</h2></div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>Partner Studio</th><th>Assigned</th><th>Accepted</th><th>Rejected</th><th>SLA Expired</th></tr></thead>
                    <tbody>
                        <?php foreach ($partnerPerf as $pp): ?>
                            <tr>
                                <td><strong><?= e($pp['company_name']) ?></strong><br><span class="text-muted"><?= e($pp['company_code']) ?></span></td>
                                <td><?= (int) $pp['total_assigned'] ?></td>
                                <td><span class="sd-pill sd-pill-success"><?= (int) $pp['total_accepted'] ?></span></td>
                                <td><?= (int) $pp['total_rejected'] ?></td>
                                <td><?= (int) $pp['total_expired'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Most Viewed Decoration Designs</h2></div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>Design</th><th>Base Price</th><th>Views</th></tr></thead>
                    <tbody>
                        <?php foreach ($topDesigns as $td): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($td['title']) ?></td>
                                <td><?= e(format_inr((float) $td['base_price'])) ?></td>
                                <td><?= (int) $td['views_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    const cityEl = document.getElementById('reportCityChart');
    if (cityEl) {
        new Chart(cityEl, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($cityDemand, 'city_name')) ?>,
                datasets: [
                    { label: 'Total Leads', data: <?= json_encode(array_map('intval', array_column($cityDemand, 'lead_count'))) ?>, backgroundColor: '#b5945b', borderRadius: 6 },
                    { label: 'Accepted', data: <?= json_encode(array_map('intval', array_column($cityDemand, 'accepted_count'))) ?>, backgroundColor: '#18181b', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    const catEl = document.getElementById('reportCategoryChart');
    if (catEl) {
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($catDemand, 'category_name')) ?>,
                datasets: [{ data: <?= json_encode(array_map('intval', array_column($catDemand, 'cnt'))) ?>, backgroundColor: ['#b5945b', '#18181b', '#64748b', '#10b981', '#f59e0b', '#c98a7b'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
<?php admin_render_footer(); ?>
