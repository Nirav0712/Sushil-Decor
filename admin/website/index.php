<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Website Management', 'website');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? 'save_all');

    if ($action === 'save_all') {
        $typeStmt = $pdo->query('SELECT setting_key, value_type FROM website_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        $upd = $pdo->prepare('UPDATE website_settings SET setting_value = ? WHERE setting_key = ?');
        foreach ($_POST['settings'] ?? [] as $key => $val) {
            $k = (string) $key;
            $v = trim((string) $val);
            if (($typeStmt[$k] ?? 'text') === 'image' && $v !== '') {
                // Only permit clean relative local media paths for image settings
                if (str_contains($v, '..') || !preg_match('#^(uploads|assets)/[a-zA-Z0-9/_.-]+$#', $v)) {
                    $error = 'Invalid relative image path for ' . $k . '.';
                    continue;
                }
            }
            $upd->execute([$v, $k]);
        }

        // Handle secure image uploads for value_type = 'image' keys (e.g. owner_photo)
        if (!empty($_FILES['settings_files']['name']) && is_array($_FILES['settings_files']['name'])) {
            foreach ($_FILES['settings_files']['name'] as $imgKey => $origName) {
                if (trim((string) $origName) === '') {
                    continue;
                }
                $singleFile = [
                    'name'     => $_FILES['settings_files']['name'][$imgKey] ?? '',
                    'type'     => $_FILES['settings_files']['type'][$imgKey] ?? '',
                    'tmp_name' => $_FILES['settings_files']['tmp_name'][$imgKey] ?? '',
                    'error'    => $_FILES['settings_files']['error'][$imgKey] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES['settings_files']['size'][$imgKey] ?? 0,
                ];
                $upRes = handle_secure_image_upload($singleFile, 'website');
                if ($upRes['ok'] && !empty($upRes['path'])) {
                    $upd->execute([$upRes['path'], (string) $imgKey]);
                } else {
                    $error = $upRes['error'] ?? 'Could not upload image for ' . (string) $imgKey . '.';
                }
            }
        }

        if ($error === null) {
            $flash = 'Website content settings saved and live on public site.';
        }
    } elseif ($action === 'add_setting') {
        $key = strtolower(trim((string) preg_replace('/[^a-z0-9_]+/i', '_', (string) ($_POST['setting_key'] ?? '')), '_'));
        $group = trim((string) ($_POST['setting_group'] ?? 'general')) ?: 'general';
        $label = trim((string) ($_POST['setting_label'] ?? ''));
        $val = trim((string) ($_POST['setting_value'] ?? ''));
        $type = in_array($_POST['value_type'] ?? 'text', ['text', 'textarea', 'image'], true) ? (string) $_POST['value_type'] : 'text';
        if ($key !== '' && $label !== '') {
            $pdo->prepare('
                INSERT INTO website_settings (setting_key, setting_group, setting_label, setting_value, value_type, status)
                VALUES (?, ?, ?, ?, ?, "active")
                ON DUPLICATE KEY UPDATE setting_label = VALUES(setting_label), setting_value = VALUES(setting_value)
            ')->execute([$key, $group, $label, $val, $type]);
            $flash = "Setting '{$label}' saved.";
        }
    }
}

$rows = $pdo->query('SELECT * FROM website_settings ORDER BY setting_group ASC, id ASC')->fetchAll();
$grouped = [];
foreach ($rows as $r) {
    $grouped[$r['setting_group']][] = $r;
}
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <form method="post" enctype="multipart/form-data" class="d-grid gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_all">
            <?php foreach ($grouped as $groupName => $items): ?>
                <div class="sd-card p-4">
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-3"><?= e($groupName) ?> Settings</h2>
                    <div class="row g-3">
                        <?php foreach ($items as $ws): ?>
                            <div class="col-12">
                                <label class="form-label small fw-semibold"><?= e($ws['setting_label']) ?> <span class="text-muted fw-normal">(<?= e($ws['setting_key']) ?>)</span></label>
                                <?php if ($ws['value_type'] === 'image'): ?>
                                    <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                                        <?php if (!empty($ws['setting_value'])): ?>
                                            <img src="<?= e(asset_url((string) $ws['setting_value'])) ?>" alt="<?= e($ws['setting_label']) ?>" class="rounded border" style="height: 68px; width: 68px; object-fit: cover;">
                                        <?php endif; ?>
                                        <div class="flex-grow-1">
                                            <input type="file" name="settings_files[<?= e($ws['setting_key']) ?>]" accept="image/jpeg,image/png,image/webp" class="form-control sd-input mb-1">
                                            <input type="text" name="settings[<?= e($ws['setting_key']) ?>]" value="<?= e($ws['setting_value'] ?? '') ?>" class="form-control sd-input form-control-sm" placeholder="Relative image path (or clear to reset placeholder)">
                                        </div>
                                    </div>
                                <?php elseif ($ws['value_type'] === 'textarea' || $ws['value_type'] === 'html'): ?>
                                    <textarea name="settings[<?= e($ws['setting_key']) ?>]" rows="3" class="form-control sd-input"><?= e($ws['setting_value']) ?></textarea>
                                <?php else: ?>
                                    <input type="text" name="settings[<?= e($ws['setting_key']) ?>]" value="<?= e($ws['setting_value']) ?>" class="form-control sd-input">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div>
                <button type="submit" class="btn sd-btn-dark px-4">Save All Website Content</button>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Add Custom Content Key</h2>
            <form method="post" class="d-grid gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_setting">
                <div><label class="form-label small fw-semibold">Setting Key</label><input type="text" name="setting_key" class="form-control sd-input" placeholder="e.g. instagram_url" required></div>
                <div><label class="form-label small fw-semibold">Group</label><input type="text" name="setting_group" value="social" class="form-control sd-input"></div>
                <div><label class="form-label small fw-semibold">Label</label><input type="text" name="setting_label" class="form-control sd-input" placeholder="Instagram Profile URL" required></div>
                <div>
                    <label class="form-label small fw-semibold">Field Type</label>
                    <select name="value_type" class="form-select sd-input">
                        <option value="text">Single Line Text</option>
                        <option value="textarea">Multi-line Textarea</option>
                        <option value="image">Image Upload</option>
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">Value</label><input type="text" name="setting_value" class="form-control sd-input"></div>
                <button type="submit" class="btn sd-btn-soft mt-2">Add Setting</button>
            </form>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>

