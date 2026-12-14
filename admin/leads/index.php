<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__, 2) . '/includes/services/LeadDistributionService.php';

$admin = admin_render_header('Leads Management', 'leads');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $leadId = (int) ($_POST['lead_id'] ?? 0);

    if ($action === 'assign_wave') {
        $tier = (string) ($_POST['tier'] ?? TIER_PLATINUM);
        $companyIds = $_POST['company_ids'] ?? [];
        $res = LeadDistributionService::assignLead($leadId, is_array($companyIds) ? $companyIds : [], (int) $admin['id'], $tier);
        if ($res['ok']) {
            $flash = "Dispatched lead to {$res['assigned_count']} {$tier} partner(s) with a 60-minute SLA timer.";
        } else {
            $error = $res['error'] ?? 'Assignment failed.';
        }
    } elseif ($action === 'approve_generalized') {
        if (LeadDistributionService::approveGeneralizedDistribution($leadId, (int) $admin['id'])) {
            $flash = 'Manual Super Admin approval recorded for generalized Premium distribution.';
        } else {
            $error = 'Could not approve generalized distribution.';
        }
    } elseif ($action === 'run_sla_check') {
        $summary = LeadDistributionService::processExpiredSlaWindows();
        $flash = "SLA check complete: {$summary['expired_assignments']} expired assignment(s), {$summary['escalated_leads']} escalated lead(s).";
    } elseif ($action === 'update_lead_status') {
        $newStatus = (string) ($_POST['status'] ?? '');
        if (in_array($newStatus, ['closed', 'cancelled', 'in_progress'], true) && $leadId > 0) {
            $pdo->prepare('UPDATE leads SET status = ? WHERE id = ?')->execute([$newStatus, $leadId]);
            LeadDistributionService::logActivity($leadId, 'admin', (int) $admin['id'], 'status_changed', 'Super Admin changed lead status to ' . $newStatus);
            $flash = 'Lead status updated to ' . $newStatus . '.';
        }
    }
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterCity = (int) ($_GET['city_id'] ?? 0);
$searchQ = trim((string) ($_GET['q'] ?? ''));
$highlightLeadId = (int) ($_GET['lead_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];
if ($filterStatus !== '') {
    $where[] = 'l.status = ?';
    $params[] = $filterStatus;
}
if ($filterCity > 0) {
    $where[] = 'l.city_id = ?';
    $params[] = $filterCity;
}
if ($searchQ !== '') {
    $like = '%' . $searchQ . '%';
    $where[] = '(l.lead_code LIKE ? OR l.customer_name LIKE ? OR l.customer_phone LIKE ? OR l.city_name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

$whereSql = implode(' AND ', $where);
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM leads l WHERE {$whereSql}");
$cntStmt->execute($params);
$totalLeadsCount = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalLeadsCount / $perPage));

$sql = "
    SELECT l.*, ec.name AS category_name, dd.title AS design_title, c.company_name AS accepted_company_name
    FROM leads l
    LEFT JOIN event_categories ec ON ec.id = l.event_category_id
    LEFT JOIN decoration_designs dd ON dd.id = l.design_id
    LEFT JOIN companies c ON c.id = l.accepted_company_id
    WHERE {$whereSql}
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

$cities = get_active_cities();
$companies = $pdo->query('
    SELECT comp.id, comp.company_code, comp.company_name, comp.primary_city_id, mp.tier, mp.name AS plan_name,
           GROUP_CONCAT(cc.city_id) AS served_city_ids
    FROM companies comp
    LEFT JOIN membership_plans mp ON mp.id = comp.current_plan_id
    LEFT JOIN company_cities cc ON cc.company_id = comp.id AND cc.status = "active"
    WHERE comp.status = "active"
    GROUP BY comp.id
    ORDER BY COALESCE(mp.priority_rank, 99) ASC, comp.company_name ASC
')->fetchAll();

// Batch load assignments & activity logs in 2 queries (eliminating N+1 queries)
$assignmentsByLead = [];
$activitiesByLead = [];
$leadIds = array_map(static fn(array $r) => (int) $r['id'], $leads);
if ($leadIds !== []) {
    $placeholders = implode(',', array_fill(0, count($leadIds), '?'));
    $asgStmt = $pdo->prepare("
        SELECT la.*, c.company_name, c.company_code
        FROM lead_assignments la
        JOIN companies c ON c.id = la.company_id
        WHERE la.lead_id IN ({$placeholders})
        ORDER BY la.assigned_at DESC
    ");
    $asgStmt->execute($leadIds);
    foreach ($asgStmt->fetchAll() as $row) {
        $assignmentsByLead[(int) $row['lead_id']][] = $row;
    }

    $actBatchStmt = $pdo->prepare("
        SELECT * FROM lead_activity_logs
        WHERE lead_id IN ({$placeholders})
        ORDER BY created_at DESC, id DESC
    ");
    $actBatchStmt->execute($leadIds);
    foreach ($actBatchStmt->fetchAll() as $row) {
        $lidKey = (int) $row['lead_id'];
        if (count($activitiesByLead[$lidKey] ?? []) < 12) {
            $activitiesByLead[$lidKey][] = $row;
        }
    }
}
?>

<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<!-- Filter & SLA Action Bar -->
<div class="sd-card p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-lg-9">
            <form method="get" class="row g-2">
                <div class="col-sm-4">
                    <input type="search" name="q" value="<?= e($searchQ) ?>" class="form-control sd-input" placeholder="Search lead code, name, phone...">
                </div>
                <div class="col-sm-3">
                    <select name="status" class="form-select sd-input">
                        <option value="">All Statuses</option>
                        <?php foreach (['new', 'assigned', 'in_progress', 'accepted', 'sla_expired', 'closed', 'cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-3">
                    <select name="city_id" class="form-select sd-input">
                        <option value="0">All Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $filterCity === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-2 d-flex gap-1">
                    <button type="submit" class="btn sd-btn-dark w-100">Filter</button>
                </div>
            </form>
        </div>
        <div class="col-lg-3 text-lg-end">
            <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="run_sla_check">
                <button type="submit" class="btn sd-btn-soft w-100 w-lg-auto">Run 60-Min SLA Check</button>
            </form>
        </div>
    </div>
</div>

<!-- Leads List (Auto-updates via admin-live.js) -->
<div class="d-grid gap-3" id="liveLeadsContainer">
    <?php if ($leads === []): ?>
        <div class="sd-card p-5 text-center text-muted">No leads match the current filters.</div>
    <?php else: ?>
        <?php foreach ($leads as $lead): ?>
            <?php
            $lid = (int) $lead['id'];
            $cityId = (int) ($lead['city_id'] ?? 0);
            $eligibleCompanies = array_values(array_filter($companies, static function (array $comp) use ($cityId): bool {
                if ($cityId === 0) return true;
                $served = array_filter(array_map('intval', explode(',', (string) ($comp['served_city_ids'] ?? ''))));
                return (int) $comp['primary_city_id'] === $cityId || in_array($cityId, $served, true);
            }));
            $isHighlighted = $highlightLeadId === $lid;
            $assignments = $assignmentsByLead[$lid] ?? [];
            $activities = $activitiesByLead[$lid] ?? [];
            ?>
            <div class="sd-card p-4 <?= $isHighlighted ? 'border-warning border-2' : '' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="fw-bold"><?= e($lead['lead_code']) ?></span>
                            <span class="sd-pill sd-pill-neutral"><?= e($lead['source_type']) ?></span>
                            <?= admin_status_pill((string) $lead['distribution_stage']) ?>
                            <?= admin_status_pill((string) $lead['status']) ?>
                        </div>
                        <h3 class="h5 fw-bold mb-1"><?= e($lead['customer_name']) ?> &bull; <?= e($lead['city_name']) ?></h3>
                        <div class="small text-muted">
                            Phone: <strong><?= e($lead['customer_phone']) ?></strong>
                            <?= $lead['customer_email'] ? ' | Email: ' . e($lead['customer_email']) : '' ?> |
                            Occasion: <?= e($lead['category_name'] ?? 'Custom') ?>
                            <?= $lead['design_title'] ? ' | Design: <strong>' . e($lead['design_title']) . '</strong>' : '' ?> |
                            Date: <?= e($lead['event_date'] ?: 'Flexible') ?> |
                            Budget: <?= e($lead['budget_range'] ?: 'Unspecified') ?>
                        </div>
                        <?php if (!empty($lead['requirements_summary'])): ?>
                            <div class="small text-muted mt-1"><?= e($lead['requirements_summary']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-2">
                        <?php if ($lead['accepted_company_name']): ?>
                            <span class="sd-pill sd-pill-success">Accepted by <?= e($lead['accepted_company_name']) ?></span>
                        <?php endif; ?>
                        <form method="post" class="d-flex gap-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_lead_status">
                            <input type="hidden" name="lead_id" value="<?= $lid ?>">
                            <select name="status" class="form-select form-select-sm sd-input">
                                <option value="in_progress" <?= $lead['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="closed" <?= $lead['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                <option value="cancelled" <?= $lead['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                            <button type="submit" class="btn sd-btn-soft btn-sm">Set</button>
                        </form>
                    </div>
                </div>

                <!-- Priority Assignment Form -->
                <?php if (!$lead['accepted_company_id'] && !in_array($lead['status'], ['closed', 'cancelled'], true)): ?>
                    <div class="border-top pt-3 mb-3">
                        <?php if ($eligibleCompanies === []): ?>
                            <p class="small text-muted mb-0">No active verified partner companies currently cover <?= e($lead['city_name']) ?>.</p>
                        <?php else: ?>
                            <form method="post" action="index.php" class="row g-3 align-items-end">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="assign_wave">
                                <input type="hidden" name="lead_id" value="<?= $lid ?>">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Distribution Wave</label>
                                    <select name="tier" class="form-select form-select-sm sd-input">
                                        <option value="platinum">Platinum (First 3)</option>
                                        <option value="gold">Gold (Next 5)</option>
                                        <option value="premium" <?= empty($lead['generalized_approved_at']) ? 'disabled' : '' ?>>
                                            Premium Generalized <?= empty($lead['generalized_approved_at']) ? '(Needs Approval)' : '(Approved)' ?>
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small fw-semibold">Eligible Partners in <?= e($lead['city_name']) ?></label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($eligibleCompanies as $comp): ?>
                                            <label class="form-check form-check-inline bg-light border rounded px-2 py-1 small m-0">
                                                <input class="form-check-input" type="checkbox" name="company_ids[]" value="<?= (int) $comp['id'] ?>">
                                                <span class="form-check-label"><?= e($comp['company_name']) ?> (<?= e($comp['tier'] ?? 'none') ?>)</span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn sd-btn-dark btn-sm w-100">Assign Lead</button>
                                </div>
                            </form>

                            <?php if (empty($lead['generalized_approved_at'])): ?>
                                <form method="post" action="index.php" class="mt-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve_generalized">
                                    <input type="hidden" name="lead_id" value="<?= $lid ?>">
                                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">
                                        Manually Approve Generalized Premium Distribution &rarr;
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Assignments & Activity History Toggle -->
                <div class="border-top pt-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <span class="text-muted">
                        <?= count($assignments) ?> assignment(s) &bull; <?= count($activities) ?> activity event(s)
                    </span>
                    <button class="btn sd-btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#leadDetails<?= $lid ?>">
                        View Assignments &amp; Timeline
                    </button>
                </div>

                <div class="collapse mt-3" id="leadDetails<?= $lid ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="small fw-bold mb-2">Partner Assignments</div>
                                <?php if ($assignments === []): ?>
                                    <div class="small text-muted">Not assigned to any company yet.</div>
                                <?php else: ?>
                                    <ul class="list-unstyled small mb-0 d-grid gap-2">
                                        <?php foreach ($assignments as $asg): ?>
                                            <li class="d-flex justify-content-between align-items-center">
                                                <span><strong><?= e($asg['company_name']) ?></strong> (<?= e($asg['tier']) ?>)</span>
                                                <span><?= admin_status_pill((string) $asg['status']) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="small fw-bold mb-2">Activity Timeline</div>
                                <?php if ($activities === []): ?>
                                    <div class="small text-muted">No activity recorded.</div>
                                <?php else: ?>
                                    <ul class="list-unstyled small mb-0 d-grid gap-1">
                                        <?php foreach ($activities as $act): ?>
                                            <li>
                                                <span class="text-muted">[<?= e($act['created_at']) ?>]</span>
                                                <?= e($act['description']) ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?= admin_pagination_html($page, $totalPages, ['status' => $filterStatus, 'city_id' => $filterCity, 'q' => $searchQ]) ?>

<?php admin_render_footer(); ?>
