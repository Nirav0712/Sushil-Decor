<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/includes/services/LeadDistributionService.php';

$preAuthCompany = require_company();
$preAuthCid = (int) $preAuthCompany['id'];
$preLeadId = (int) ($_POST['lead_id'] ?? $_GET['id'] ?? 0);
$preCheckStmt = db()->prepare('SELECT id FROM lead_assignments WHERE lead_id = ? AND company_id = ? LIMIT 1');
$preCheckStmt->execute([$preLeadId, $preAuthCid]);
if (!$preCheckStmt->fetch()) {
    http_response_code(404);
}

$company = company_render_header('Lead Details & History', 'leads');
$companyId = (int) $company['id'];
$pdo = db();
$leadId = (int) ($_GET['id'] ?? 0);
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $postLeadId = (int) ($_POST['lead_id'] ?? $leadId);
    $note = trim((string) ($_POST['response_note'] ?? ''));

    if ($action === 'accept') {
        $quote = isset($_POST['quoted_amount']) && $_POST['quoted_amount'] !== '' ? (float) $_POST['quoted_amount'] : null;
        $res = LeadDistributionService::acceptLead($postLeadId, $companyId, $note, $quote);
        if ($res['ok']) {
            $flash = 'Lead accepted exclusively! Client contact details are now unlocked.';
        } else {
            $error = $res['error'] ?? 'Could not accept lead.';
        }
    } elseif ($action === 'reject') {
        $res = LeadDistributionService::rejectLead($postLeadId, $companyId, $note);
        if ($res['ok']) {
            $flash = 'Lead rejected and recorded.';
        } else {
            $error = $res['error'] ?? 'Could not reject lead.';
        }
    } elseif ($action === 'add_note') {
        $respAction = (string) ($_POST['response_action'] ?? 'internal_note');
        $quote = isset($_POST['quoted_amount']) && $_POST['quoted_amount'] !== '' ? (float) $_POST['quoted_amount'] : null;
        if ($note !== '' && LeadDistributionService::logCompanyResponse($postLeadId, $companyId, $note, $respAction, $quote)) {
            $flash = 'Response / internal note logged.';
        } else {
            $error = 'Please enter a valid note.';
        }
    }
    $leadId = $postLeadId;
}

// Strictly fetch ONLY if assigned to THIS company
$stmt = $pdo->prepare('
    SELECT la.*, l.lead_code, l.source_type, l.customer_name, l.customer_phone, l.customer_email,
           l.city_name, l.event_date, l.budget_range, l.requirements_summary, l.accepted_company_id,
           ec.name AS category_name, dd.title AS design_title,
           COALESCE(inq.venue_address, CONCAT_WS(", ", NULLIF(bk.venue_name, ""), NULLIF(bk.venue_address, ""))) AS venue_info,
           COALESCE(inq.guest_count, bk.guest_count) AS guest_count
    FROM lead_assignments la
    JOIN leads l ON l.id = la.lead_id
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    LEFT JOIN decoration_designs dd ON dd.id = l.design_id
    LEFT JOIN inquiries inq ON inq.id = l.inquiry_id
    LEFT JOIN bookings bk ON bk.id = l.booking_id
    WHERE la.lead_id = ? AND la.company_id = ?
    LIMIT 1
');
$stmt->execute([$leadId, $companyId]);
$lead = $stmt->fetch();

if (!$lead) {
    http_response_code(404);
}

$responses = [];
if ($lead) {
    $rStmt = $pdo->prepare('
        SELECT * FROM lead_responses
        WHERE lead_id = ? AND company_id = ?
        ORDER BY created_at DESC, id DESC
    ');
    $rStmt->execute([$leadId, $companyId]);
    $responses = $rStmt->fetchAll();
}
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="<?= e(base_url('company/leads.php')) ?>" class="btn sd-btn-soft btn-sm">&larr; Back to My Leads</a>
</div>

<?php if (!$lead): ?>
    <div class="sd-card p-5 text-center">
        <h2 class="h5 fw-bold mb-2">Lead Assignment Not Found</h2>
        <p class="small text-muted mb-0">This lead does not exist or is not assigned to your company.</p>
    </div>
<?php else: ?>
    <?php
    $expTs = strtotime((string) $lead['sla_expires_at']);
    $isServerExpired = ($lead['status'] === 'expired') || ($lead['status'] === 'pending' && $expTs <= time());
    $effectiveStatus = $isServerExpired && $lead['status'] === 'pending' ? 'expired' : (string) $lead['status'];
    $isAcceptedByMe = $lead['status'] === 'accepted' && (int) $lead['accepted_company_id'] === $companyId;
    ?>
    <div class="row g-4 sd-lead-card">
        <div class="col-lg-8">
            <div class="sd-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="fw-bold"><?= e($lead['lead_code']) ?></span>
                            <span class="sd-pill sd-pill-accent">Tier: <?= e(strtoupper($lead['tier'])) ?></span>
                            <?= company_status_pill($effectiveStatus) ?>
                        </div>
                        <h2 class="h4 fw-bold mb-1"><?= e($lead['customer_name']) ?> &bull; <?= e($lead['city_name']) ?></h2>
                        <div class="small text-muted">
                            Assigned At: <?= e($lead['assigned_at']) ?> &bull;
                            SLA Expires: <?= e($lead['sla_expires_at']) ?>
                        </div>
                    </div>
                    <?php if ($effectiveStatus === 'pending'): ?>
                        <span class="sd-pill sd-pill-warning" data-sla-expires-ts="<?= (int) $expTs ?>">Calculating...</span>
                    <?php elseif ($effectiveStatus === 'expired'): ?>
                        <span class="sd-pill sd-pill-danger">SLA Expired</span>
                    <?php endif; ?>
                </div>

                <div class="row g-3 small py-3 border-top border-bottom mb-3">
                    <div class="col-sm-4"><div class="text-muted">Event Category</div><strong><?= e($lead['category_name'] ?? 'Custom') ?></strong></div>
                    <div class="col-sm-4"><div class="text-muted">Event Date</div><strong><?= e($lead['event_date'] ?: 'Flexible') ?></strong></div>
                    <div class="col-sm-4"><div class="text-muted">Budget</div><strong><?= e($lead['budget_range'] ?: 'Unspecified') ?></strong></div>
                    <div class="col-sm-4"><div class="text-muted">Venue / Area</div><strong><?= e($lead['venue_info'] ?: 'Not specified') ?></strong></div>
                    <div class="col-sm-4"><div class="text-muted">Guest Count</div><strong><?= $lead['guest_count'] ? (int) $lead['guest_count'] : 'N/A' ?></strong></div>
                    <div class="col-sm-4"><div class="text-muted">Design Concept</div><strong><?= e($lead['design_title'] ?: 'Custom Brief') ?></strong></div>
                </div>

                <div class="mb-4">
                    <div class="small fw-bold mb-1">Customer Requirements</div>
                    <p class="small text-muted mb-0"><?= e($lead['requirements_summary'] ?: 'No detailed brief provided.') ?></p>
                </div>

                <?php if ($isAcceptedByMe): ?>
                    <div class="alert alert-success border-0 small mb-0">
                        <strong>Host Contact Unlocked:</strong> <?= e($lead['customer_name']) ?> &bull;
                        Phone: <strong><?= e($lead['customer_phone']) ?></strong> &bull;
                        Email: <?= e($lead['customer_email'] ?: 'N/A') ?>
                    </div>
                <?php elseif ($effectiveStatus === 'pending'): ?>
                    <div class="row g-2 align-items-end pt-2">
                        <div class="col-md-9">
                            <form method="post" class="d-flex flex-wrap gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="accept">
                                <input type="hidden" name="lead_id" value="<?= $leadId ?>">
                                <input type="number" name="quoted_amount" class="form-control sd-input" style="max-width:170px;" placeholder="Est. Quote (INR)">
                                <input type="text" name="response_note" class="form-control sd-input flex-grow-1" placeholder="Optional acceptance note">
                                <button type="submit" class="btn sd-btn-dark sd-accept-btn">Accept Lead</button>
                            </form>
                        </div>
                        <div class="col-md-3 text-md-end">
                            <form method="post" onsubmit="return confirm('Decline this lead permanently?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="lead_id" value="<?= $leadId ?>">
                                <input type="hidden" name="response_note" value="Declined from lead details">
                                <button type="submit" class="btn btn-outline-danger w-100">Reject Lead</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border small text-muted mb-0">
                        This assignment is <strong><?= e($effectiveStatus) ?></strong> and cannot be accepted.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Internal Notes & Response Update Form -->
            <?php if (in_array($effectiveStatus, ['pending', 'accepted'], true)): ?>
                <div class="sd-card p-4">
                    <h3 class="h6 fw-bold mb-3">Add Internal Note / Response Update</h3>
                    <form method="post" class="row g-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_note">
                        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
                        <div class="col-md-4">
                            <select name="response_action" class="form-select sd-input">
                                <option value="internal_note">Internal Note</option>
                                <option value="follow_up">Follow-up Call</option>
                                <option value="quote_sent">Quote Sent</option>
                                <option value="status_update">Status Update</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="number" name="quoted_amount" class="form-control sd-input" placeholder="Quoted Amount (Optional)">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn sd-btn-dark w-100">Save to History</button>
                        </div>
                        <div class="col-12">
                            <textarea name="response_note" rows="2" class="form-control sd-input" placeholder="Write internal team note or client follow-up summary..." required></textarea>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Assignment & Response History -->
        <div class="col-lg-4">
            <div class="sd-card p-4">
                <h3 class="h6 fw-bold mb-3">Your Assignment History</h3>
                <div class="small text-muted mb-3">
                    Wave #<?= (int) $lead['wave_number'] ?> &bull; Assigned <?= e($lead['assigned_at']) ?>
                    <?= $lead['responded_at'] ? '<br>Responded: ' . e($lead['responded_at']) : '' ?>
                </div>
                <?php if ($responses === []): ?>
                    <div class="small text-muted">No notes or responses recorded yet.</div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($responses as $resp): ?>
                            <div class="p-2 rounded bg-light border small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong><?= e(ucfirst(str_replace('_', ' ', $resp['action']))) ?></strong>
                                    <span class="text-muted" style="font-size:0.7rem;"><?= e($resp['created_at']) ?></span>
                                </div>
                                <div class="text-muted"><?= e($resp['response_note'] ?: '—') ?></div>
                                <?php if ($resp['quoted_amount'] !== null): ?>
                                    <div class="fw-semibold mt-1">Quote: <?= e(format_inr((float) $resp['quoted_amount'])) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php company_render_footer(); ?>

