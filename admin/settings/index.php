<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/LeadDistributionService.php';

$admin = admin_render_header('System Settings', 'settings', ['super_admin']);
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'purge_rate_limits') {
        $deleted = $pdo->exec('DELETE FROM rate_limits WHERE window_starts_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $flash = "Cleaned up {$deleted} expired rate-limit entries.";
    } elseif ($action === 'run_sla_cron') {
        $summary = LeadDistributionService::processExpiredSlaWindows();
        $flash = "Manual SLA check ran: {$summary['expired_assignments']} expired, {$summary['escalated_leads']} escalated.";
    }
}

$cfg = app_config();
$dbVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
$uploadsWritable = is_writable(UPLOADS_PATH);
$rateCount = (int) $pdo->query('SELECT COUNT(*) FROM rate_limits')->fetchColumn();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="sd-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Runtime &amp; Hosting Diagnostics</h2>
            <table class="table sd-table small mb-0">
                <tbody>
                    <tr><td class="text-muted">PHP Version</td><td class="fw-semibold"><?= e(PHP_VERSION) ?></td></tr>
                    <tr><td class="text-muted">Database Engine</td><td class="fw-semibold"><?= e($dbVersion) ?></td></tr>
                    <tr><td class="text-muted">App Environment</td><td class="fw-semibold"><?= e($cfg['env']) ?> (Debug: <?= $cfg['debug'] ? 'ON' : 'OFF' ?>)</td></tr>
                    <tr><td class="text-muted">Timezone</td><td class="fw-semibold"><?= e($cfg['timezone']) ?></td></tr>
                    <tr><td class="text-muted">Geocoding Provider</td><td class="fw-semibold"><?= e(strtoupper((string) ($cfg['geocode']['provider'] ?? 'nominatim'))) ?></td></tr>
                    <tr><td class="text-muted">Uploads Directory Writable</td><td><?= $uploadsWritable ? '<span class="sd-pill sd-pill-success">Writable</span>' : '<span class="sd-pill sd-pill-danger">Not Writable</span>' ?></td></tr>
                    <tr><td class="text-muted">PDO MySQL / cURL / GD / Fileinfo</td><td><span class="sd-pill sd-pill-success">Active</span></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-2">Hostinger Cron &amp; SLA Maintenance</h2>
            <p class="small text-muted mb-3">
                Server-side 60-minute SLA processing runs via Hostinger Cron:<br>
                <code>/usr/bin/php <?= e(APP_ROOT . DIRECTORY_SEPARATOR . 'cron' . DIRECTORY_SEPARATOR . 'process_leads.php') ?></code>
            </p>
            <div class="d-flex flex-wrap gap-2">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="run_sla_cron">
                    <button type="submit" class="btn sd-btn-dark btn-sm">Run SLA Job Now</button>
                </form>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="purge_rate_limits">
                    <button type="submit" class="btn sd-btn-soft btn-sm">Purge Stale Rate Limits (<?= $rateCount ?>)</button>
                </form>
            </div>
        </div>

        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Configuration Quick Links</h2>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(base_url('admin/website/index.php')) ?>" class="btn sd-btn-soft btn-sm">Website Management</a>
                <a href="<?= e(base_url('admin/seo/index.php')) ?>" class="btn sd-btn-soft btn-sm">SEO Settings</a>
                <a href="<?= e(base_url('admin/whatsapp/index.php')) ?>" class="btn sd-btn-soft btn-sm">WhatsApp Cloud API</a>
                <a href="<?= e(base_url('admin/users/index.php')) ?>" class="btn sd-btn-soft btn-sm">Admin Users</a>
            </div>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>
