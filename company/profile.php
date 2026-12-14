<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$company = company_render_header('Company Profile', 'profile');
$companyId = (int) $company['id'];
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = (string) ($_POST['action'] ?? 'update_profile');

    if ($postAction === 'change_password') {
        $currentPwd = (string) ($_POST['current_password'] ?? '');
        $newPwd = (string) ($_POST['new_password'] ?? '');
        $confirmPwd = (string) ($_POST['confirm_password'] ?? '');

        $pwdStmt = $pdo->prepare('SELECT password_hash FROM companies WHERE id = ? LIMIT 1');
        $pwdStmt->execute([$companyId]);
        $pwdHash = (string) ($pwdStmt->fetchColumn() ?: '');

        if ($currentPwd === '' || !password_verify($currentPwd, $pwdHash)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPwd) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } elseif (!hash_equals($newPwd, $confirmPwd)) {
            $error = 'New password and confirmation do not match.';
        } else {
            $pdo->prepare('UPDATE companies SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPwd, PASSWORD_DEFAULT), $companyId]);
            session_regenerate_id(true);
            $flash = 'Partner account password updated successfully.';
        }
    } else {
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
    $ownerName = trim((string) ($_POST['owner_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = clean_phone((string) ($_POST['phone'] ?? ''));
    $wa = clean_phone((string) ($_POST['whatsapp_number'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $expYears = max(0, min(80, (int) ($_POST['experience_years'] ?? 0)));
    $websiteUrl = trim((string) ($_POST['website_url'] ?? ''));
    $instagramUrl = trim((string) ($_POST['instagram_url'] ?? ''));
    $facebookUrl = trim((string) ($_POST['facebook_url'] ?? ''));

    foreach ([$websiteUrl, $instagramUrl, $facebookUrl] as $u) {
        if ($u !== '' && !filter_var($u, FILTER_VALIDATE_URL)) {
            $error = 'Please enter valid URLs (including https://) for website and social links.';
            break;
        }
    }

    if (!$error && (strlen($companyName) < 2 || strlen($ownerName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_valid_phone($phone))) {
        $error = 'Company name, contact person, valid email, and valid phone are required.';
    }

    // Check email uniqueness excluding self
    if (!$error) {
        $chk = $pdo->prepare('SELECT id FROM companies WHERE email = ? AND id <> ? LIMIT 1');
        $chk->execute([$email, $companyId]);
        if ($chk->fetch()) {
            $error = 'That email address is already registered to another studio.';
        }
    }

    $currStmt = $pdo->prepare('SELECT logo_path, cover_image FROM companies WHERE id = ? LIMIT 1');
    $currStmt->execute([$companyId]);
    $currMedia = $currStmt->fetch() ?: ['logo_path' => null, 'cover_image' => null];
    $logoPath = $currMedia['logo_path'];
    $coverPath = $currMedia['cover_image'];

    if (!$error && !empty($_FILES['logo_file']['name'])) {
        $upLogo = handle_secure_image_upload($_FILES['logo_file'], 'companies');
        if ($upLogo['ok']) {
            $logoPath = $upLogo['path'];
        } else {
            $error = $upLogo['error'] ?? 'Invalid business logo file.';
        }
    }

    if (!$error && !empty($_FILES['cover_file']['name'])) {
        $upCover = handle_secure_image_upload($_FILES['cover_file'], 'companies');
        if ($upCover['ok']) {
            $coverPath = $upCover['path'];
        } else {
            $error = $upCover['error'] ?? 'Invalid cover image file.';
        }
    }

    if (!$error) {
        // Note: company_code, status, current_plan_id, primary_city_id, and is_verified remain strictly Admin-controlled
        $pdo->prepare('
            UPDATE companies
            SET company_name = ?, owner_name = ?, email = ?, phone = ?, whatsapp_number = ?,
                address = ?, description = ?, logo_path = ?, cover_image = ?, experience_years = ?,
                website_url = ?, instagram_url = ?, facebook_url = ?
            WHERE id = ?
        ')->execute([
            $companyName, $ownerName, $email, $phone, $wa ?: $phone,
            $address ?: null, $description ?: null, $logoPath, $coverPath, $expYears,
            $websiteUrl ?: null, $instagramUrl ?: null, $facebookUrl ?: null, $companyId,
        ]);
        $_SESSION[SESSION_COMPANY_KEY]['company_name'] = $companyName;
        $_SESSION[SESSION_COMPANY_KEY]['owner_name'] = $ownerName;
        $_SESSION[SESSION_COMPANY_KEY]['email'] = $email;
        $flash = 'Private studio profile saved successfully.';
    }
    }
}

$stmt = $pdo->prepare('
    SELECT c.*, ci.name AS primary_city_name, mp.name AS plan_name
    FROM companies c
    LEFT JOIN cities ci ON ci.id = c.primary_city_id
    LEFT JOIN membership_plans mp ON mp.id = c.current_plan_id
    WHERE c.id = ? LIMIT 1
');
$stmt->execute([$companyId]);
$row = $stmt->fetch();

$citiesStmt = $pdo->prepare('
    SELECT ci.name, ci.state, cc.is_primary
    FROM company_cities cc
    JOIN cities ci ON ci.id = cc.city_id
    WHERE cc.company_id = ? AND cc.status = "active"
    ORDER BY cc.is_primary DESC, ci.name ASC
');
$citiesStmt->execute([$companyId]);
$approvedCities = $citiesStmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="alert alert-light border small mb-4">
    Your studio profile is private and never shown as a public portfolio. Company ID, approval status, account category, and service area approvals are managed by Super Admin.
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Business &amp; Contact Information</h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Company Name *</label>
                        <input type="text" name="company_name" class="form-control sd-input" value="<?= e($row['company_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Contact Person *</label>
                        <input type="text" name="owner_name" class="form-control sd-input" value="<?= e($row['owner_name']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email Address *</label>
                        <input type="email" name="email" class="form-control sd-input" value="<?= e($row['email']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Phone Number *</label>
                        <input type="tel" name="phone" class="form-control sd-input" value="<?= e($row['phone']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">WhatsApp Number</label>
                        <input type="tel" name="whatsapp_number" class="form-control sd-input" value="<?= e($row['whatsapp_number']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Business Description</label>
                        <textarea name="description" rows="3" class="form-control sd-input" placeholder="Describe your decor specialization, floral team capacity, and event experience..."><?= e($row['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Business Address</label>
                        <input type="text" name="address" class="form-control sd-input" value="<?= e($row['address'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Years of Experience</label>
                        <input type="number" name="experience_years" min="0" max="80" class="form-control sd-input" value="<?= (int) ($row['experience_years'] ?? 0) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Website URL</label>
                        <input type="url" name="website_url" class="form-control sd-input" value="<?= e($row['website_url'] ?? '') ?>" placeholder="https://...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Instagram URL</label>
                        <input type="url" name="instagram_url" class="form-control sd-input" value="<?= e($row['instagram_url'] ?? '') ?>" placeholder="https://instagram.com/...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Facebook URL</label>
                        <input type="url" name="facebook_url" class="form-control sd-input" value="<?= e($row['facebook_url'] ?? '') ?>" placeholder="https://facebook.com/...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Business Logo (JPG/PNG/WebP)</label>
                        <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                        <?php if (!empty($row['logo_path'])): ?>
                            <img src="<?= e(asset_url($row['logo_path'])) ?>" alt="Logo" class="mt-2 rounded border" style="height: 48px;">
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Studio Cover Image (JPG/PNG/WebP)</label>
                        <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                        <?php if (!empty($row['cover_image'])): ?>
                            <img src="<?= e(asset_url($row['cover_image'])) ?>" alt="Cover" class="mt-2 rounded border" style="height: 48px;">
                        <?php endif; ?>
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn sd-btn-dark px-4">Save Studio Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Admin-Controlled Account Summary -->
    <div class="col-lg-4">
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Super Admin Controlled Details</h2>
            <table class="table sd-table small mb-0">
                <tbody>
                    <tr><td class="text-muted">Unique Company ID</td><td class="fw-bold"><?= e($row['company_code']) ?></td></tr>
                    <tr><td class="text-muted">Account Status</td><td><?= company_status_pill((string) $row['status']) ?></td></tr>
                    <tr><td class="text-muted">Account Category</td><td class="fw-semibold"><?= e($row['plan_name'] ?? 'Unassigned') ?></td></tr>
                    <tr><td class="text-muted">Primary City</td><td class="fw-semibold"><?= e($row['primary_city_name'] ?? '—') ?></td></tr>
                </tbody>
            </table>
        </div>

        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Approved Service Cities</h2>
                <a href="<?= e(base_url('company/service-areas.php')) ?>" class="small text-decoration-none">Request Change &rarr;</a>
            </div>
            <?php if ($approvedCities === []): ?>
                <div class="small text-muted">No additional cities configured.</div>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($approvedCities as $ac): ?>
                        <span class="sd-pill <?= $ac['is_primary'] ? 'sd-pill-accent' : 'sd-pill-neutral' ?>">
                            <?= e($ac['name']) ?><?= $ac['is_primary'] ? ' (Primary)' : '' ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="sd-card p-4 mt-4">
            <h2 class="h6 fw-bold mb-3">Change Account Password</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Current Password *</label>
                    <input type="password" name="current_password" class="form-control sd-input" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Password (min 8 chars) *</label>
                    <input type="password" name="new_password" minlength="8" class="form-control sd-input" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Confirm New Password *</label>
                    <input type="password" name="confirm_password" minlength="8" class="form-control sd-input" required>
                </div>
                <button type="submit" class="btn sd-btn-soft btn-sm w-100">Update Password</button>
            </form>
        </div>
    </div>
</div>
<?php company_render_footer(); ?>
