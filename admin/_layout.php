<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/NotificationService.php';

/**
 * Render status pill helper for Admin tables.
 */
function admin_status_pill(string $status): string
{
    $norm = strtolower(trim($status));
    $cls = match ($norm) {
        'active', 'accepted', 'confirmed', 'sent', 'delivered', 'converted_to_lead' => 'sd-pill-success',
        'pending', 'pending_verification', 'assigned', 'under_review', 'queued', 'draft', 'new', 'platinum_wave', 'gold_wave' => 'sd-pill-warning',
        'sla_expired', 'expired', 'failed', 'rejected', 'suspended', 'spam', 'cancelled', 'not_configured' => 'sd-pill-danger',
        default => 'sd-pill-neutral',
    };
    return '<span class="sd-pill ' . $cls . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

function admin_pagination_html(int $page, int $totalPages, array $extraParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $extraParams = array_filter($extraParams, static fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    $buildUrl = static function (int $targetPage) use ($extraParams): string {
        $params = array_merge($extraParams, ['page' => $targetPage]);
        return '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Pagination" class="mt-3 d-flex justify-content-between align-items-center small">';
    $html .= '<span class="text-muted">Page ' . $page . ' of ' . $totalPages . '</span>';
    $html .= '<ul class="pagination pagination-sm mb-0">';
    $prevDisabled = $page <= 1 ? ' disabled' : '';
    $nextDisabled = $page >= $totalPages ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($buildUrl(max(1, $page - 1))) . '">Prev</a></li>';

    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
    }

    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($buildUrl(min($totalPages, $page + 1))) . '">Next</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function admin_sidebar_groups(array $badges = []): array
{
    return [
        'Overview' => [
            'overview' => ['Overview', 'layout-dashboard', 'admin/index.php', null],
        ],
        'Lead Operations' => [
            'leads'     => ['Leads Management', 'git-branch', 'admin/leads/index.php', $badges['actionable_leads'] ?? null],
            'inquiries' => ['Inquiries', 'message-square-plus', 'admin/inquiries/index.php', $badges['new_inquiries'] ?? null],
            'bookings'  => ['Booking Requests', 'calendar-check', 'admin/bookings/index.php', $badges['pending_bookings'] ?? null],
        ],
        'Partners' => [
            'companies'   => ['Companies', 'building-2', 'admin/companies/index.php', $badges['pending_companies'] ?? null],
            'memberships' => ['Membership Management', 'award', 'admin/memberships/index.php', null],
        ],
        'Catalog & Content' => [
            'services' => ['Services', 'flower-2', 'admin/services/index.php', null],
            'events'   => ['Event Categories', 'sparkles', 'admin/events/index.php', null],
            'designs'  => ['Decoration Designs', 'palette', 'admin/designs/index.php', null],
            'cities'   => ['Cities', 'map-pin', 'admin/cities/index.php', null],
            'gallery'  => ['Gallery', 'image', 'admin/gallery/index.php', null],
            'hero'     => ['Hero Slider', 'presentation', 'admin/hero/index.php', null],
        ],
        'Communications & Insights' => [
            'notifications' => ['Notifications', 'bell', 'admin/notifications/index.php', $badges['unread_notifs'] ?? null],
            'whatsapp'      => ['WhatsApp Management', 'message-circle', 'admin/whatsapp/index.php', null],
            'reports'       => ['Reports & Analytics', 'bar-chart-3', 'admin/reports/index.php', null],
        ],
        'Administration' => [
            'website'  => ['Website Management', 'globe', 'admin/website/index.php', null],
            'seo'      => ['SEO Settings', 'search', 'admin/seo/index.php', null],
            'users'    => ['Admin Users', 'shield', 'admin/users/index.php', null],
            'settings' => ['System Settings', 'sliders-horizontal', 'admin/settings/index.php', null],
        ],
    ];
}

function admin_render_header(string $title, string $activeNav = 'overview', array $allowedRoles = []): array
{
    $admin = require_admin($allowedRoles);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_valid_csrf();
    }
    $pdo = db();

    $feed = NotificationService::getAdminFeed(12);
    $latestLeadId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM leads')->fetchColumn();
    $totalLeads = (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn();

    $badges = [
        'actionable_leads'  => (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status IN ("new", "sla_expired")')->fetchColumn(),
        'new_inquiries'     => (int) $pdo->query('SELECT COUNT(*) FROM inquiries WHERE status = "new"')->fetchColumn(),
        'pending_bookings'  => (int) $pdo->query('SELECT COUNT(*) FROM bookings WHERE status = "pending"')->fetchColumn(),
        'pending_companies' => (int) $pdo->query('SELECT COUNT(*) FROM companies WHERE status = "pending_verification"')->fetchColumn(),
        'unread_notifs'     => (int) $feed['unread_count'],
    ];

    $groups = admin_sidebar_groups($badges);
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $admin['full_name']) ?: 'AD', 0, 2));
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | Sushil Decor Admin</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="<?= e(asset_url('assets/css/admin.css')) ?>" rel="stylesheet">
    </head>
    <body class="sd-admin-body">
    <div class="sd-admin-layout">

        <!-- Desktop Collapsible Left Sidebar -->
        <aside class="sd-sidebar" aria-label="Admin Navigation">
            <div class="px-3 py-3 border-bottom d-flex align-items-center gap-2" style="height: 66px;">
                <span class="sd-brand-monogram flex-shrink-0" style="width:36px;height:36px;border-radius:10px;background:#18181b;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-weight:700;">SD</span>
                <div class="sd-sidebar-brand-text overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size:0.95rem;">Sushil Decor</div>
                    <div class="text-muted" style="font-size:0.7rem;">Super Admin Suite</div>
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
                        <div class="small fw-semibold text-truncate"><?= e($admin['full_name']) ?></div>
                        <div class="text-muted text-truncate" style="font-size:0.7rem;"><?= e(str_replace('_', ' ', $admin['role'])) ?></div>
                    </div>
                </div>
                <a href="<?= e(base_url('admin/logout.php')) ?>" title="Sign out" class="sd-icon-btn flex-shrink-0 text-danger">
                    <i data-lucide="log-out" class="sd-icon-xs"></i>
                </a>
            </div>
        </aside>

        <!-- Mobile Offcanvas Sidebar -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="adminMobileSidebar" style="width: 280px;">
            <div class="offcanvas-header border-bottom">
                <span class="fw-bold">Sushil Decor Admin</span>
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
                    <div class="min-w-0">
                        <h1 class="h5 fw-bold mb-0 text-truncate"><?= e($title) ?></h1>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="<?= e(base_url('index.php')) ?>" target="_blank" class="btn sd-btn-soft btn-sm d-none d-md-inline-flex align-items-center gap-1">
                        <i data-lucide="external-link" class="sd-icon-xs"></i>
                        <span>View Site</span>
                    </a>

                    <!-- Live Admin Notification Bell -->
                    <div class="dropdown">
                        <button type="button" class="sd-icon-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" id="adminNotifBellBtn" title="Notifications">
                            <i data-lucide="bell" class="sd-icon-sm"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= $feed['unread_count'] <= 0 ? 'd-none' : '' ?>" id="adminNotifBadge" style="font-size:0.65rem;">
                                <?= (int) $feed['unread_count'] ?>
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-lg border p-0 sd-notif-menu">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                                <span class="small fw-bold">Notifications</span>
                                <div class="d-flex gap-3">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="adminMarkAllReadBtn">Mark all read</button>
                                    <a href="<?= e(base_url('admin/notifications/index.php')) ?>" class="small text-decoration-none text-muted">History</a>
                                </div>
                            </div>
                            <div id="adminNotifDropdownList"></div>
                        </div>
                    </div>

                    <div class="dropdown d-none d-sm-block">
                        <button class="btn sd-btn-soft btn-sm d-inline-flex align-items-center gap-2" data-bs-toggle="dropdown">
                            <span class="sd-avatar-pill" style="width:24px;height:24px;font-size:0.7rem;"><?= e($initials) ?></span>
                            <span class="small fw-semibold"><?= e($admin['full_name']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                            <li class="px-3 py-2 small text-muted border-bottom"><?= e($admin['email']) ?><br><span class="text-uppercase"><?= e($admin['role']) ?></span></li>
                            <li><a class="dropdown-item small py-2" href="<?= e(base_url('admin/settings/index.php')) ?>">System Settings</a></li>
                            <li><a class="dropdown-item small py-2 text-danger" href="<?= e(base_url('admin/logout.php')) ?>">Sign Out</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1">
    <?php
    $GLOBALS['_sd_admin_live_cfg'] = [
        'apiUrl'               => base_url('api/admin-notifications.php'),
        'baseUrl'              => base_url(),
        'csrfToken'            => csrf_token(),
        'initialLatestNotifId' => $feed['latest_id'],
        'initialLatestLeadId'  => $latestLeadId,
        'initialLeadCount'     => $totalLeads,
    ];
    return $admin;
}

function admin_render_footer(): void
{
    $cfgJson = json_encode($GLOBALS['_sd_admin_live_cfg'] ?? [], JSON_UNESCAPED_SLASHES);
    ?>
            </main>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="adminLiveToastContainer" style="z-index: 1090;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <script>
        if (window.lucide) window.lucide.createIcons();
        window.SD_ADMIN_LIVE = <?= $cfgJson ?: '{}' ?>;
    </script>
    <script src="<?= e(asset_url('assets/js/admin-ui.js')) ?>"></script>
    <script src="<?= e(asset_url('assets/js/admin-live.js')) ?>"></script>
    </body>
    </html>
    <?php
}
