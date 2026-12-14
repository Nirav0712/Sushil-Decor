<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/includes/services/LeadDistributionService.php';

$company = company_render_header('My Leads Management', 'leads');
$companyId = (int) $company['id'];
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $note = trim((string) ($_POST['response_note'] ?? ''));

    if ($action === 'accept') {
        $quote = isset($_POST['quoted_amount']) && $_POST['quoted_amount'] !== '' ? (float) $_POST['quoted_amount'] : null;
        $res = LeadDistributionService::acceptLead($leadId, $companyId, $note, $quote);
        if ($res['ok']) {
            $flash = 'Lead accepted exclusively! Client contact details are now unlocked.';
        } else {
            $error = $res['error'] ?? 'Unable to accept lead.';
        }
    } elseif ($action === 'reject') {
        $res = LeadDistributionService::rejectLead($leadId, $companyId, $note);
        if ($res['ok']) {
            $flash = 'Lead declined and logged.';
        } else {
            $error = $res['error'] ?? 'Unable to decline lead.';
        }
    } elseif ($action === 'internal_note' || $action === 'follow_up') {
        $respAction = (string) ($_POST['response_action'] ?? 'internal_note');
        $quotedAmt = isset($_POST['quoted_amount']) && $_POST['quoted_amount'] !== '' ? (float) $_POST['quoted_amount'] : null;
        if ($note !== '' && LeadDistributionService::logCompanyResponse($leadId, $companyId, $note, $respAction, $quotedAmt)) {
            $flash = 'Note/update saved and logged.';
        } else {
            $error = 'Could not save response note.';
        }
    }
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterCity = (int) ($_GET['city_id'] ?? 0);
$filterCategory = (int) ($_GET['category_id'] ?? 0);
$filterEventDate = trim((string) ($_GET['event_date'] ?? ''));
$filterAssignDate = trim((string) ($_GET['assigned_date'] ?? ''));
$searchQ = trim((string) ($_GET['q'] ?? ''));
$sort = ($_GET['sort'] ?? 'latest') === 'oldest' ? 'oldest' : 'latest';
$highlightLeadId = (int) ($_GET['lead_id'] ?? 0);

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = ['la.company_id = ?'];
$params = [$companyId];

if ($filterStatus === 'new') {
    $where[] = 'la.status = "pending" AND la.sla_expires_at > NOW() AND la.assigned_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)';
} elseif ($filterStatus === 'pending') {
    $where[] = 'la.status = "pending" AND la.sla_expires_at > NOW()';
} elseif ($filterStatus === 'expired') {
    $where[] = '(la.status = "expired" OR (la.status = "pending" AND la.sla_expires_at <= NOW()))';
} elseif (in_array($filterStatus, ['accepted', 'rejected', 'superseded'], true)) {
    $where[] = 'la.status = ?';
    $params[] = $filterStatus;
}

if ($filterCity > 0) {
    $where[] = 'l.city_id = ?';
    $params[] = $filterCity;
}
if ($filterCategory > 0) {
    $where[] = 'l.event_category_id = ?';
    $params[] = $filterCategory;
}
if ($filterEventDate !== '') {
    $where[] = 'l.event_date = ?';
    $params[] = $filterEventDate;
}
if ($filterAssignDate !== '') {
    $where[] = 'DATE(la.assigned_at) = ?';
    $params[] = $filterAssignDate;
}
if ($searchQ !== '') {
    $like = '%' . $searchQ . '%';
    $where[] = '(l.lead_code LIKE ? OR l.customer_name LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}

$whereSql = implode(' AND ', $where);
$orderSql = $sort === 'oldest' ? 'la.assigned_at ASC, la.id ASC' : 'la.assigned_at DESC, la.id DESC';

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM lead_assignments la JOIN leads l ON l.id = la.lead_id WHERE {$whereSql}");
$cntStmt->execute($params);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "
    SELECT la.*, l.lead_code, l.source_type, l.customer_name, l.customer_phone, l.customer_email,
           l.city_name, l.event_date, l.budget_range, l.requirements_summary, l.accepted_company_id,
           ec.name AS category_name, dd.title AS design_title,
           COALESCE(inq.venue_address, CONCAT_WS(', ', NULLIF(bk.venue_name, ''), NULLIF(bk.venue_address, ''))) AS venue_info
    FROM lead_assignments la
    JOIN leads l ON l.id = la.lead_id
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    LEFT JOIN decoration_designs dd ON dd.id = l.design_id
    LEFT JOIN inquiries inq ON inq.id = l.inquiry_id
    LEFT JOIN bookings bk ON bk.id = l.booking_id
    WHERE {$whereSql}
    ORDER BY {$orderSql}
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

$cities = get_active_cities();
$categories = get_event_categories(false);
$nowTs = time();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<!-- Status Tabs & Multi-Criteria Filter Bar -->
<div class="sd-card p-3 mb-4">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach (['' => 'All Leads', 'new' => 'New (24h)', 'pending' => 'Pending SLA', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'expired' => 'Expired'] as $stKey => $stLabel): ?>
            <a href="?status=<?= urlencode($stKey) ?>" class="btn btn-sm <?= $filterStatus === $stKey ? 'sd-btn-dark' : 'sd-btn-soft' ?>">
                <?= e($stLabel) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Search Lead ID / Customer</label>
            <input type="search" name="q" value="<?= e($searchQ) ?>" class="form-control form-control-sm sd-input" placeholder="e.g. LD- or name">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">City</label>
            <select name="city_id" class="form-select form-select-sm sd-input">
                <option value="0">All Cities</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filterCity === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select form-select-sm sd-input">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $filterCategory === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Event Date</label>
            <input type="date" name="event_date" value="<?= e($filterEventDate) ?>" class="form-control form-control-sm sd-input">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Assigned Date</label>
            <input type="date" name="assigned_date" value="<?= e($filterAssignDate) ?>" class="form-control form-control-sm sd-input">
        </div>
        <div class="col-md-1">
            <select name="sort" class="form-select form-select-sm sd-input">
                <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
            </select>
        </div>
        <div class="col-12 d-flex justify-content-between align-items-center pt-1">
            <span class="small text-muted"><?= $totalRows ?> matching assignment(s)</span>
            <div class="d-flex gap-2">
                <a href="leads.php" class="btn sd-btn-soft btn-sm">Reset</a>
                <button type="submit" class="btn sd-btn-dark btn-sm">Apply Filters</button>
            </div>
        </div>
    </form>
</div>

<!-- Assigned Leads Stream -->
<div class="d-grid gap-3" id="liveCompanyLeadsContainer">
    <?php if ($assignments === []): ?>
        <div class="sd-card p-5 text-center text-muted">No leads match your current filter.</div>
    <?php else: ?>
        <?php foreach ($assignments as $a): ?>
            <?php
            $expTs = strtotime((string) $a['sla_expires_at']);
            $isServerExpired = ($a['status'] === 'expired') || ($a['status'] === 'pending' && $expTs <= $nowTs);
            $effectiveStatus = $isServerExpired && $a['status'] === 'pending' ? 'expired' : (string) $a['status'];
            $isAcceptedByMe = $a['status'] === 'accepted' && (int) $a['accepted_company_id'] === $companyId;
            $isHi = $highlightLeadId === (int) $a['lead_id'];
            ?>
            <div class="sd-card p-4 sd-lead-card <?= $isHi ? 'border-warning border-2' : '' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="fw-bold"><?= e($a['lead_code']) ?></span>
                            <span class="sd-pill sd-pill-accent">Tier: <?= e(strtoupper($a['tier'])) ?></span>
                            <?= company_status_pill($effectiveStatus) ?>
                            <?php if ($effectiveStatus === 'pending'): ?>
                                <span class="sd-pill sd-pill-warning" data-sla-expires-ts="<?= (int) $expTs ?>">Calculating...</span>
                            <?php elseif ($effectiveStatus === 'expired'): ?>
                                <span class="sd-pill sd-pill-danger">SLA Window Expired</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="h5 fw-bold mb-1">
                            <?= e($a['customer_name']) ?> &bull; <?= e($a['category_name'] ?? 'Custom Event') ?> in <?= e($a['city_name']) ?>
                        </h3>
                        <div class="small text-muted">
                            Event Date: <strong><?= e($a['event_date'] ?: 'Flexible') ?></strong> |
                            Budget: <?= e($a['budget_range'] ?: 'Not specified') ?> |
                            Venue/Area: <?= e($a['venue_info'] ?: 'Not specified') ?> |
                            Assigned: <?= e($a['assigned_at']) ?>
                        </div>
                    </div>
                    <a href="<?= e(base_url('company/lead-details.php?id=' . (int) $a['lead_id'])) ?>" class="btn sd-btn-soft btn-sm">
                        View Full Details &amp; History &rarr;
                    </a>
                </div>

                <?php if (!empty($a['design_title'])): ?>
                    <div class="small mb-2"><strong>Design Interest:</strong> <?= e($a['design_title']) ?></div>
                <?php endif; ?>
                <p class="small text-muted mb-3"><?= e($a['requirements_summary'] ?: 'No extra notes provided.') ?></p>

                <?php if ($isAcceptedByMe): ?>
                    <div class="alert alert-success small border-0 mb-3">
                        <strong>Host Contact Unlocked:</strong> <?= e($a['customer_name']) ?> &bull;
                        Phone: <strong><?= e($a['customer_phone']) ?></strong> &bull;
                        Email: <?= e($a['customer_email'] ?: 'N/A') ?>
                    </div>
                    <form method="post" class="d-flex flex-wrap gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="follow_up">
                        <input type="hidden" name="lead_id" value="<?= (int) $a['lead_id'] ?>">
                        <select name="response_action" class="form-select form-select-sm sd-input" style="max-width: 155px;">
                            <option value="internal_note">Internal Note</option>
                            <option value="follow_up">Follow-up</option>
                            <option value="quote_sent">Quote Sent</option>
                            <option value="status_update">Status Update</option>
                        </select>
                        <input type="number" name="quoted_amount" class="form-control form-control-sm sd-input" style="max-width: 150px;" placeholder="Quote (INR)">
                        <input type="text" name="response_note" class="form-control form-control-sm sd-input flex-grow-1" placeholder="Add internal note or client response update..." required>
                        <button type="submit" class="btn sd-btn-dark btn-sm">Save Note / Update</button>
                    </form>
                <?php elseif ($effectiveStatus === 'pending'): ?>
                    <div class="row g-2 align-items-end border-top pt-3">
                        <div class="col-md-9">
                            <form method="post" class="d-flex flex-wrap gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="accept">
                                <input type="hidden" name="lead_id" value="<?= (int) $a['lead_id'] ?>">
                                <input type="number" name="quoted_amount" class="form-control form-control-sm sd-input" style="max-width: 170px;" placeholder="Est. Quote (INR)">
                                <input type="text" name="response_note" class="form-control form-control-sm sd-input flex-grow-1" placeholder="Optional acceptance note">
                                <button type="submit" class="btn sd-btn-dark btn-sm sd-accept-btn">Accept Lead Exclusively</button>
                            </form>
                        </div>
                        <div class="col-md-3 text-md-end">
                            <form method="post" class="d-inline" onsubmit="return confirm('Decline this lead? You cannot accept it later.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="lead_id" value="<?= (int) $a['lead_id'] ?>">
                                <input type="hidden" name="response_note" value="Unavailable for this date/budget">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Reject Lead</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?= company_pagination_html($page, $totalPages, [
    'status'        => $filterStatus,
    'city_id'       => $filterCity,
    'category_id'   => $filterCategory,
    'event_date'    => $filterEventDate,
    'assigned_date' => $filterAssignDate,
    'q'             => $searchQ,
    'sort'          => $sort,
]) ?>

<?php company_render_footer(); ?>
