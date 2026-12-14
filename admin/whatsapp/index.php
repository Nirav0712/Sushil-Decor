<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/WhatsAppService.php';

$admin = admin_render_header('WhatsApp Management', 'whatsapp', ['super_admin', 'operations_manager']);
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_config') {
        $enabled = isset($_POST['is_enabled']) ? 1 : 0;
        $pdo->prepare('
            UPDATE whatsapp_settings
            SET phone_number_id = ?, business_account_id = ?, api_version = ?, verify_token = ?,
                default_country_code = ?, admin_alert_numbers = ?, template_lead_assigned = ?,
                template_sla_alert = ?, is_enabled = ?, status = ?
            WHERE id = 1
        ')->execute([
            trim((string) ($_POST['phone_number_id'] ?? '')),
            trim((string) ($_POST['business_account_id'] ?? '')),
            trim((string) ($_POST['api_version'] ?? 'v20.0')) ?: 'v20.0',
            trim((string) ($_POST['verify_token'] ?? '')),
            trim((string) ($_POST['default_country_code'] ?? '91')) ?: '91',
            trim((string) ($_POST['admin_alert_numbers'] ?? '')),
            trim((string) ($_POST['template_lead_assigned'] ?? 'lead_assigned_partner')),
            trim((string) ($_POST['template_sla_alert'] ?? 'lead_sla_expired_admin')),
            $enabled,
            $enabled ? 'active' : 'inactive',
        ]);

        if (!empty($_POST['access_token'])) {
            $pdo->prepare('UPDATE whatsapp_settings SET access_token_encrypted = ? WHERE id = 1')
                ->execute([trim((string) $_POST['access_token'])]);
        }
        $flash = 'WhatsApp Business Cloud API settings saved.';
    } elseif ($action === 'test_dispatch') {
        $testPhone = trim((string) ($_POST['test_phone'] ?? ''));
        $testTemplate = trim((string) ($_POST['test_template'] ?? 'hello_world'));
        if ($testPhone !== '') {
            $res = WhatsAppService::sendTemplate($testPhone, $testTemplate, ['Sushil Decor Test'], null, null, 'admin', 'manual_test');
            if ($res['ok']) {
                $flash = 'WhatsApp API confirmed message queued/sent (log #' . $res['log_id'] . ').';
            } else {
                $error = 'WhatsApp dispatch status: ' . strtoupper($res['status']) . ' — ' . ($res['error'] ?? 'Failed');
            }
        }
    } elseif ($action === 'retry_log') {
        $logId = (int) ($_POST['log_id'] ?? 0);
        if ($logId > 0) {
            $res = WhatsAppService::retryFailedLog($logId);
            if ($res['ok']) {
                $flash = 'Retry succeeded (new log #' . $res['log_id'] . ').';
            } else {
                $error = 'Retry status: ' . strtoupper($res['status']) . ' — ' . ($res['error'] ?? 'Failed');
            }
        }
    }
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$totalLogs = (int) $pdo->query('SELECT COUNT(*) FROM whatsapp_message_logs')->fetchColumn();
$totalPages = max(1, (int) ceil($totalLogs / $perPage));

$wa = $pdo->query('SELECT * FROM whatsapp_settings WHERE id = 1')->fetch() ?: [];
$logs = $pdo->query("
    SELECT wml.*, l.lead_code, c.company_name
    FROM whatsapp_message_logs wml
    LEFT JOIN leads l ON l.id = wml.lead_id
    LEFT JOIN companies c ON c.id = wml.company_id
    ORDER BY wml.created_at DESC, wml.id DESC
    LIMIT {$perPage} OFFSET {$offset}
")->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-warning small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Meta WhatsApp Business Cloud API</h2>
                    <span class="small text-muted">Official API integration (no QR-based Web sessions)</span>
                </div>
                <?= admin_status_pill((string) ($wa['status'] ?? 'inactive')) ?>
            </div>
            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_config">
                <div class="col-md-6"><label class="form-label small fw-semibold">Phone Number ID</label><input type="text" name="phone_number_id" value="<?= e($wa['phone_number_id'] ?? '') ?>" class="form-control sd-input"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Business Account ID</label><input type="text" name="business_account_id" value="<?= e($wa['business_account_id'] ?? '') ?>" class="form-control sd-input"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Graph API Version</label><input type="text" name="api_version" value="<?= e($wa['api_version'] ?? 'v20.0') ?>" class="form-control sd-input"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Default Country Code</label><input type="text" name="default_country_code" value="<?= e($wa['default_country_code'] ?? '91') ?>" class="form-control sd-input"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Webhook Verify Token</label><input type="text" name="verify_token" value="<?= e($wa['verify_token'] ?? '') ?>" class="form-control sd-input"></div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Permanent System Access Token <?= !empty($wa['access_token_encrypted']) ? '(Configured — leave blank to keep)' : '(Not configured)' ?></label>
                    <input type="password" name="access_token" class="form-control sd-input" autocomplete="new-password">
                </div>
                <div class="col-12"><label class="form-label small fw-semibold">Super Admin Alert Numbers (comma-separated E.164)</label><input type="text" name="admin_alert_numbers" value="<?= e($wa['admin_alert_numbers'] ?? '') ?>" class="form-control sd-input" placeholder="+919820045120"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Lead Assigned Template</label><input type="text" name="template_lead_assigned" value="<?= e($wa['template_lead_assigned'] ?? 'lead_assigned_partner') ?>" class="form-control sd-input"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">SLA Timeout Alert Template</label><input type="text" name="template_sla_alert" value="<?= e($wa['template_sla_alert'] ?? 'lead_sla_expired_admin') ?>" class="form-control sd-input"></div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_enabled" id="waEn" <?= !empty($wa['is_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="waEn">Enable Live WhatsApp Dispatch</label>
                    </div>
                </div>
                <div class="col-12"><button type="submit" class="btn sd-btn-dark">Save Cloud API Configuration</button></div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sd-card p-4 h-100">
            <h2 class="h6 fw-bold mb-2">Test Template Dispatch</h2>
            <p class="small text-muted mb-3">Sends a live Cloud API request and logs the exact HTTP/provider response below.</p>
            <form method="post" class="d-grid gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="test_dispatch">
                <div><label class="form-label small fw-semibold">Recipient Phone *</label><input type="tel" name="test_phone" class="form-control sd-input" placeholder="+9198XXXXXXXX" required></div>
                <div><label class="form-label small fw-semibold">Approved Template Name</label><input type="text" name="test_template" value="<?= e($wa['template_lead_assigned'] ?? 'lead_assigned_partner') ?>" class="form-control sd-input"></div>
                <button type="submit" class="btn sd-btn-soft">Run Test Dispatch</button>
            </form>
        </div>
    </div>
</div>

<div class="sd-card p-0 overflow-hidden">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">WhatsApp API Message Logs (<?= count($logs) ?>)</h2>
        <input type="search" class="form-control sd-input" style="max-width:240px;" placeholder="Filter logs..." data-table-filter="#waLogsTbody">
    </div>
    <div class="table-responsive">
        <table class="table sd-table mb-0 small">
            <thead><tr><th>Recipient</th><th>Template</th><th>Lead / Partner</th><th>Status</th><th>HTTP / Provider Detail</th><th>Time</th><th>Action</th></tr></thead>
            <tbody id="waLogsTbody">
                <?php if ($logs === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No WhatsApp messages logged yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($log['recipient_phone']) ?></td>
                            <td><?= e($log['template_name']) ?></td>
                            <td><?= e($log['lead_code'] ?? '—') ?><?= $log['company_name'] ? ' / ' . e($log['company_name']) : '' ?></td>
                            <td><?= admin_status_pill((string) $log['status']) ?></td>
                            <td class="text-muted"><?= e($log['error_message'] ?: ('HTTP ' . $log['http_status'] . ' • ' . $log['provider_message_id'])) ?></td>
                            <td class="text-muted"><?= e($log['created_at']) ?></td>
                            <td>
                                <?php if ($log['status'] === 'failed'): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="retry_log">
                                        <input type="hidden" name="log_id" value="<?= (int) $log['id'] ?>">
                                        <button type="submit" class="btn btn-sm sd-btn-soft">Retry</button>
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
<?= admin_pagination_html($page, $totalPages) ?>
<?php admin_render_footer(); ?>

