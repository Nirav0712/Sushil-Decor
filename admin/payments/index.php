<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Account Categories & Partner Approvals', 'companies');
?>
<div class="sd-form-card p-4 p-md-5" style="max-width: 720px;">
    <span class="sd-eyebrow d-block mb-2">Current Platform Mode</span>
    <h2 class="font-editorial fs-2 mb-2">Online Payment Processing Is Disabled</h2>
    <p class="text-muted-ink mb-4">
        Per current platform configuration, online payment gateways and automated checkouts are disabled.
        Company registrations and membership category approvals are managed directly by Super Admin.
    </p>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('admin/companies/index.php')) ?>" class="btn sd-btn-primary">Manage Partner Approvals</a>
        <a href="<?= e(base_url('admin/memberships/index.php')) ?>" class="btn sd-btn-outline">View Membership Tiers</a>
    </div>
</div>
<?php admin_render_footer(); ?>
