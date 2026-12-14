<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Inspiration Gallery', 'gallery');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_category') {
        $name = trim((string) ($_POST['cat_name'] ?? ''));
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($name !== '' && $slug !== '') {
            try {
                $pdo->prepare('INSERT INTO gallery_categories (name, slug, status) VALUES (?, ?, "active")')->execute([$name, $slug]);
                $flash = "Gallery category '{$name}' created.";
            } catch (Throwable $e) {
                $error = 'Gallery category already exists.';
            }
        }
    } elseif ($action === 'save_image') {
        $catId = (int) ($_POST['gallery_category_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $caption = trim((string) ($_POST['caption'] ?? ''));
        $aspect = in_array($_POST['aspect_ratio'] ?? 'landscape', ['portrait', 'landscape', 'square'], true) ? (string) $_POST['aspect_ratio'] : 'landscape';
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        if ($catId > 0 && $title !== '' && !empty($_FILES['image_file']['name'])) {
            $up = handle_secure_image_upload($_FILES['image_file'], 'gallery');
            if ($up['ok']) {
                $pdo->prepare('
                    INSERT INTO gallery_images (gallery_category_id, title, caption, image_path, aspect_ratio, is_featured, status)
                    VALUES (?, ?, ?, ?, ?, ?, "active")
                ')->execute([$catId, $title, $caption ?: null, $up['path'], $aspect, $isFeatured]);
                $flash = "Gallery photo '{$title}' uploaded.";
            } else {
                $error = $up['error'] ?? 'Upload failed.';
            }
        } else {
            $error = 'Please choose a category, title, and valid image file.';
        }
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE gallery_images SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Gallery image visibility updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM gallery_images WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Gallery image deleted.';
    }
}

$categories = $pdo->query('SELECT * FROM gallery_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
$images = $pdo->query('
    SELECT gi.*, gc.name AS category_name
    FROM gallery_images gi
    JOIN gallery_categories gc ON gc.id = gi.gallery_category_id
    ORDER BY gi.sort_order ASC, gi.id DESC
')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Upload Inspiration Photo</h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_image">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Gallery Category *</label>
                    <select name="gallery_category_id" class="form-select sd-input" required>
                        <?php foreach ($categories as $gc): ?>
                            <option value="<?= (int) $gc['id'] ?>"><?= e($gc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control sd-input" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Caption</label><input type="text" name="caption" class="form-control sd-input"></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Aspect Ratio</label>
                    <select name="aspect_ratio" class="form-select sd-input">
                        <option value="landscape">Landscape</option>
                        <option value="portrait">Portrait</option>
                        <option value="square">Square</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Photo File *</label><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="form-control sd-input" required></div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="galFeat" checked>
                    <label class="form-check-label small fw-semibold" for="galFeat">Feature on Homepage Masonry</label>
                </div>
                <button type="submit" class="btn sd-btn-dark w-100">Upload to Gallery</button>
            </form>
        </div>

        <div class="sd-card p-4">
            <h3 class="h6 fw-bold mb-3">Add Gallery Category</h3>
            <form method="post" class="d-flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_category">
                <input type="text" name="cat_name" class="form-control sd-input" placeholder="Category name..." required>
                <button type="submit" class="btn sd-btn-soft">Add</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Gallery Assets (<?= count($images) ?>)</h2>
            <div class="row g-3">
                <?php foreach ($images as $img): ?>
                    <div class="col-sm-6 col-md-4">
                        <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column justify-content-between">
                            <div>
                                <img src="<?= e(asset_url($img['image_path'])) ?>" alt="<?= e($img['title']) ?>" class="img-fluid w-100" style="aspect-ratio:4/3;object-fit:cover;">
                                <div class="p-3 small">
                                    <div class="fw-bold"><?= e($img['title']) ?></div>
                                    <div class="text-muted mb-2"><?= e($img['category_name']) ?> &bull; <?= e($img['aspect_ratio']) ?></div>
                                    <?= admin_status_pill((string) $img['status']) ?>
                                </div>
                            </div>
                            <div class="px-3 pb-3 d-flex gap-1">
                                <form method="post" class="flex-grow-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= (int) $img['id'] ?>">
                                    <button type="submit" class="btn btn-sm sd-btn-soft w-100">Toggle</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Delete this photo?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $img['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>
