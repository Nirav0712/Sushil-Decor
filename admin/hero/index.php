<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Hero Slider Management', 'hero');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
        $eyebrow = trim((string) ($_POST['eyebrow_text'] ?? ''));
        $cta1Text = trim((string) ($_POST['cta_primary_text'] ?? ''));
        $cta1Url = trim((string) ($_POST['cta_primary_url'] ?? ''));
        $cta2Text = trim((string) ($_POST['cta_secondary_text'] ?? ''));
        $cta2Url = trim((string) ($_POST['cta_secondary_url'] ?? ''));
        $overlay = max(0.0, min(0.85, (float) ($_POST['overlay_opacity'] ?? 0.34)));
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $desktopImage = trim((string) ($_POST['existing_desktop_image'] ?? '')) ?: 'assets/images/hero/hero-mandap.jpg';

        if (!empty($_FILES['desktop_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['desktop_image'], 'hero');
            if ($up['ok']) {
                $desktopImage = $up['path'];
            } else {
                $error = $up['error'] ?? 'Upload error.';
            }
        }

        if (!$error && $title !== '') {
            if ($editId > 0) {
                $pdo->prepare('
                    UPDATE hero_slides
                    SET title = ?, subtitle = ?, eyebrow_text = ?, cta_primary_text = ?, cta_primary_url = ?,
                        cta_secondary_text = ?, cta_secondary_url = ?, desktop_image = ?, mobile_image = ?,
                        overlay_opacity = ?, sort_order = ?, status = ?
                    WHERE id = ?
                ')->execute([
                    $title, $subtitle ?: null, $eyebrow ?: null, $cta1Text ?: null, $cta1Url ?: null,
                    $cta2Text ?: null, $cta2Url ?: null, $desktopImage, $desktopImage, $overlay, $sortOrder, $status, $editId,
                ]);
                $flash = 'Hero slide updated.';
            } else {
                $pdo->prepare('
                    INSERT INTO hero_slides
                    (title, subtitle, eyebrow_text, cta_primary_text, cta_primary_url, cta_secondary_text, cta_secondary_url,
                     desktop_image, mobile_image, overlay_opacity, sort_order, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([
                    $title, $subtitle ?: null, $eyebrow ?: null, $cta1Text ?: null, $cta1Url ?: null,
                    $cta2Text ?: null, $cta2Url ?: null, $desktopImage, $desktopImage, $overlay, $sortOrder, $status,
                ]);
                $flash = 'New hero slide added.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE hero_slides SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Slide status updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM hero_slides WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Hero slide deleted.';
    }
}

$editing = null;
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM hero_slides WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$slides = $pdo->query('SELECT * FROM hero_slides ORDER BY sort_order ASC, id ASC')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><?= $editing ? 'Edit Hero Slide' : 'Add Hero Slide' ?></h2>
                <?php if ($editing): ?><a href="index.php" class="btn sd-btn-soft btn-sm">Cancel</a><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <input type="hidden" name="existing_desktop_image" value="<?= e($editing['desktop_image'] ?? '') ?>">

                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-semibold">Eyebrow Label</label><input type="text" name="eyebrow_text" value="<?= e($editing['eyebrow_text'] ?? '') ?>" class="form-control sd-input" placeholder="ATELIER OF CELEBRATIONS"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Hero Headline *</label><input type="text" name="title" value="<?= e($editing['title'] ?? '') ?>" class="form-control sd-input" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Subtitle</label><textarea name="subtitle" rows="2" class="form-control sd-input"><?= e($editing['subtitle'] ?? '') ?></textarea></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Primary CTA Text</label><input type="text" name="cta_primary_text" value="<?= e($editing['cta_primary_text'] ?? '') ?>" class="form-control sd-input"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Primary CTA URL</label><input type="text" name="cta_primary_url" value="<?= e($editing['cta_primary_url'] ?? '') ?>" class="form-control sd-input"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Secondary CTA Text</label><input type="text" name="cta_secondary_text" value="<?= e($editing['cta_secondary_text'] ?? '') ?>" class="form-control sd-input"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Secondary CTA URL</label><input type="text" name="cta_secondary_url" value="<?= e($editing['cta_secondary_url'] ?? '') ?>" class="form-control sd-input"></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Scrim Opacity</label><input type="number" step="0.02" min="0" max="0.85" name="overlay_opacity" value="<?= e((string) ($editing['overlay_opacity'] ?? '0.34')) ?>" class="form-control sd-input"></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Sort Order</label><input type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" class="form-control sd-input"></div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label small fw-semibold">Banner Image (16:9 JPG/PNG/WebP)</label><input type="file" name="desktop_image" accept="image/jpeg,image/png,image/webp" class="form-control sd-input"></div>
                    <div class="col-12 pt-2"><button type="submit" class="btn sd-btn-dark w-100"><?= $editing ? 'Update Slide' : 'Add Slide' ?></button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="d-grid gap-3">
            <?php foreach ($slides as $s): ?>
                <div class="sd-card p-3 d-flex flex-column flex-md-row gap-3 align-items-md-center">
                    <img src="<?= e(asset_url($s['desktop_image'])) ?>" alt="" class="rounded-3 flex-shrink-0" style="width: 180px; height: 105px; object-fit: cover;">
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="small fw-bold text-muted">Order #<?= (int) $s['sort_order'] ?></span>
                            <?= admin_status_pill((string) $s['status']) ?>
                        </div>
                        <h3 class="h6 fw-bold mb-1"><?= e($s['title']) ?></h3>
                        <p class="small text-muted mb-2"><?= e($s['subtitle']) ?></p>
                        <div class="d-flex gap-2">
                            <a href="index.php?edit=<?= (int) $s['id'] ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <button type="submit" class="btn btn-sm sd-btn-soft">Toggle</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Delete this hero slide?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>

