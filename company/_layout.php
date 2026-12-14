<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/NotificationService.php';

function company_status_pill(string $status): string
{
    $norm = strtolower(trim($status));
    $cls = match ($norm) {
        'active', 'accepted', 'approved', 'confirmed' => 'sd-pill-success',
        'pending', 'pending_verification' => 'sd-pill-warning',
        'expired', 'rejected', 'suspended', 'cancelled' => 'sd-pill-danger',
        default => 'sd-pill-neutral',
    };
    return '<span class="sd-pill ' . $cls . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

function company_pagination_html(int $page, int $totalPages, array $extraParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $extraParams = array_filter($extraParams, static fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    $buildUrl = static function (int $targetPage) use ($extraParams): string {
        return '?' . http_build_query(array_merge($extraParams, ['page' => $targetPage]));
    };

    $html = '<nav aria-label="Pagination" class="mt-3 d-flex justify-content-between align-items-center small">';
    $html .= '<span class="text-muted">Page ' . $page . ' of ' . $totalPages . '</span>';
    $html .= '<ul class="pagination pagination-sm mb-0">';
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($buildUrl(max(1, $page - 1))) . '">Prev</a></li>';
    for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++) {
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($page >= $totalPages ? ' disabled' : '') . '"><a class="page-link" href="' . e($buildUrl(min($totalPages, $page + 1))) . '">Next</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function company_render_header(string $title, string $activeNav = 'dashboard'): array
{
    $company = require_company();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_valid_csrf();
    }
    $companyId = (int) $company['id'];
    $pdo = db();

    $feed = NotificationService::getCompanyFeed($companyId, 12);

    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(MAX(id), 0) AS max_id FROM lead_assignments WHERE company_id = ?');
    $stmt->execute([$companyId]);
    $assignMeta = $stmt->fetch() ?: ['cnt' => 0, 'max_id' => 0];

    $pendingStmt = $pdo->prepare('SELECT COUNT(*) FROM lead_assignments WHERE company_id = ? AND status = "pending" AND sla_expires_at > NOW()');
    $pendingStmt->execute([$companyId]);
    $pendingCount = (int) $pendingStmt->fetchColumn();

    $groups = [
        'Workspace' => [
            'dashboard'     => ['Overview', 'layout-dashboard', 'company/dashboard.php', null],
            'leads'         => ['My Leads', 'inbox', 'company/leads.php', $pendingCount],
            'notifications' => ['Notifications', 'bell', 'company/notifications.php', (int) $feed['unread_count']],
        ],
        'Studio & Coverage' => [
            'profile'       => ['Company Profile', 'building-2', 'company/profile.php', null],
            'service_areas' => ['Service Areas', 'map-pin', 'company/service-areas.php', null],
            'membership'    => ['Account Category', 'award', 'company/membership.php', null],
        ],
    ];
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $company['company_name']) ?: 'SD', 0, 2));
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | Partner Portal — Sushil Decor</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="<?= e(asset_url('assets/css/admin.css')) ?>" rel="stylesheet">
    </head>
    <body class="sd-admin-body">
    <div class="sd-admin-layout">

        <!-- Desktop Collapsible Partner Sidebar -->
        <aside class="sd-sidebar" aria-label="Partner Navigation">
            <div class="px-3 py-3 border-bottom d-flex align-items-center gap-2" style="height: 66px;">
                <span class="flex-shrink-0" style="width:36px;height:36px;border-radius:10px;background:#b5945b;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-weight:700;">SD</span>
                <div class="sd-sidebar-brand-text overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size:0.92rem;"><?= e($company['company_name']) ?></div>
                    <div class="text-muted" style="font-size:0.7rem;"><?= e($company['company_code']) ?></div>
                </div>
            </div>

            <div class="sd-sidebar-scroll">
                <?php foreach ($groups as $groupLabel => $items): ?>
                    <div class="sd-sidebar-group-label"><?= e($groupLabel) ?></div>
                    <?php foreach ($items as $key => [$label, $icon, $href, $badge]): ?>
                        <a href="<?= e(base_url($href)) ?>"
                           title="<?= e($label) ?>"
                           class="sd-nav-item-link <?= $activeNav === $key ? 'active' : '' ?>">
                            <i data-lucide="<?= e($icon) ?>" class="sd-icon-sm flex-shrink-0"></i>
                            <span class="sd-nav-label text-truncate"><?= e($label) ?></span>
                            <?php if ($badge !== null && $badge > 0): ?>
                                <span class="sd-nav-badge"><?= (int) $badge ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>

            <div class="p-3 border-top d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="sd-avatar-pill flex-shrink-0"><?= e($initials) ?></span>
                    <div class="sd-sidebar-user-meta min-w-0">
                        <div class="small fw-semibold text-truncate"><?= e($company['owner_name']) ?></div>
                        <div class="text-muted text-truncate" style="font-size:0.7rem;"><?= e($company['plan_name'] ?? 'Partner') ?></div>
                    </div>
                </div>
                <a href="<?= e(base_url('company/logout.php')) ?>" title="Sign out" class="sd-icon-btn flex-shrink-0 text-danger">
                    <i data-lucide="log-out" class="sd-icon-xs"></i>
                </a>
            </div>
        </aside>

        <!-- Mobile Offcanvas Sidebar -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="adminMobileSidebar" style="width: 280px;">
            <div class="offcanvas-header border-bottom">
                <span class="fw-bold"><?= e($company['company_name']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-2">
                <?php foreach ($groups as $groupLabel => $items): ?>
                    <div class="sd-sidebar-group-label"><?= e($groupLabel) ?></div>
                    <?php foreach ($items as $key => [$label, $icon, $href, $badge]): ?>
                        <a href="<?= e(base_url($href)) ?>" class="sd-nav-item-link <?= $activeNav === $key ? 'active' : '' ?>">
                            <i data-lucide="<?= e($icon) ?>" class="sd-icon-sm"></i>
                            <span><?= e($label) ?></span>
                            <?php if ($badge !== null && $badge > 0): ?>
                                <span class="sd-nav-badge"><?= (int) $badge ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main Workspace -->
        <div class="sd-main-shell">
            <header class="sd-topbar-header">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <button type="button" class="sd-icon-btn" id="sidebarToggleBtn" title="Toggle sidebar" aria-label="Toggle sidebar">
                        <i data-lucide="panel-left" class="sd-icon-sm"></i>
                    </button>
                    <h1 class="h5 fw-bold mb-0 text-truncate"><?= e($title) ?></h1>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="d-none d-md-inline-flex align-items-center gap-2 small">
                        <span class="sd-pill sd-pill-neutral"><?= e($company['company_code']) ?></span>
                        <?= company_status_pill((string) $company['status']) ?>
                    </span>

                    <!-- Company Live Notification Bell -->
                    <div class="dropdown">
                        <button type="button" class="sd-icon-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" id="companyNotifBellBtn" title="Partner Notifications">
                            <i data-lucide="bell" class="sd-icon-sm"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= $feed['unread_count'] <= 0 ? 'd-none' : '' ?>" id="companyNotifBadge" style="font-size:0.65rem;">
                                <?= (int) $feed['unread_count'] ?>
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-lg border p-0 sd-notif-menu">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                                <span class="small fw-bold">Notifications</span>
                                <div class="d-flex gap-3">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="companyMarkAllReadBtn">Mark all read</button>
                                    <a href="<?= e(base_url('company/notifications.php')) ?>" class="small text-decoration-none text-muted">All</a>
                                </div>
                            </div>
                            <div id="companyNotifDropdownList"></div>
                        </div>
                    </div>

                    <a href="<?= e(base_url('company/logout.php')) ?>" class="btn sd-btn-soft btn-sm text-danger d-none d-sm-inline-block">Logout</a>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1">
    <?php
    $GLOBALS['_sd_company_live_cfg'] = [
        'apiUrl'                => base_url('api/company-notifications.php'),
        'baseUrl'               => base_url(),
        'csrfToken'             => csrf_token(),
        'serverNowUnix'         => time(),
        'initialLatestNotifId'  => $feed['latest_id'],
        'initialLatestAssignId' => (int) $assignMeta['max_id'],
        'initialAssignCount'    => (int) $assignMeta['cnt'],
    ];
    return $company;
}

function company_render_footer(): void
{
    $cfgJson = json_encode($GLOBALS['_sd_company_live_cfg'] ?? [], JSON_UNESCAPED_SLASHES);
    ?>
            </main>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="companyLiveToastContainer" style="z-index: 1090;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <script>
        if (window.lucide) window.lucide.createIcons();
        window.SD_COMPANY_LIVE = <?= $cfgJson ?: '{}' ?>;
    </script>
    <script src="<?= e(asset_url('assets/js/admin-ui.js')) ?>"></script>
    <script src="<?= e(asset_url('assets/js/company-live.js')) ?>"></script>
    </body>
    </html>
    <?php
}
