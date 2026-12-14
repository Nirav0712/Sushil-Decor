<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Event Categories', 'events');
$pdo = db();
$flash = null;
$error = null;

function make_category_slug(string $name, ?int $excludeId = null): string
{
    $base = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: 'category';
    $slug = $base;
    $i = 2;
    $pdo = db();
    while (true) {
        $sql = 'SELECT id FROM event_categories WHERE slug = ?';
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $icon = trim((string) ($_POST['icon_name'] ?? 'sparkles')) ?: 'sparkles';
        $price = $_POST['starting_price'] !== '' ? (float) $_POST['starting_price'] : null;
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $coverImage = trim((string) ($_POST['existing_cover_image'] ?? '')) ?: 'assets/images/events/cat-wedding.jpg';

        if (!empty($_FILES['cover_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['cover_image'], 'events');
            if ($up['ok']) {
                $coverImage = $up['path'];
            } else {
                $error = $up['error'] ?? 'Upload failed.';
            }
        }

        if (!$error && $name !== '') {
            if ($editId > 0) {
                $slug = make_category_slug($name, $editId);
                $pdo->prepare('
                    UPDATE event_categories
                    SET name = ?, slug = ?, tagline = ?, description = ?, icon_name = ?, cover_image = ?,
                        starting_price = ?, is_featured = ?, sort_order = ?, status = ?
                    WHERE id = ?
                ')->execute([$name, $slug, $tagline ?: null, $description ?: null, $icon, $coverImage, $price, $isFeatured, $sortOrder, $status, $editId]);
                $flash = "Category '{$name}' updated.";
            } else {
                $slug = make_category_slug($name);
                $pdo->prepare('
                    INSERT INTO event_categories (name, slug, tagline, description, icon_name, cover_image, starting_price, is_featured, sort_order, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([$name, $slug, $tagline ?: null, $description ?: null, $icon, $coverImage, $price, $isFeatured, $sortOrder, $status]);
                $flash = "Category '{$name}' created.";
            }
        }
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE event_categories SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Category status updated.';
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM event_categories WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            $flash = 'Category deleted.';
        } catch (Throwable $e) {
            $error = 'Cannot delete category while decoration designs are linked to it. Deactivate it or reassign designs first.';
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM event_categories WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$categories = $pdo->query('
    SELECT ec.*, (SELECT COUNT(*) FROM decoration_designs dd WHERE dd.category_id = ec.id) AS designs_count
    FROM event_categories ec
    ORDER BY ec.sort_order ASC, ec.id DESC
')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><?= $editing ? 'Edit Event Category' : 'Add Event Category' ?></h2>
                <?php if ($editing): ?><a href="index.php" class="btn sd-btn-soft btn-sm">Cancel</a><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <input type="hidden" name="existing_cover_image" value="<?= e($editing['cover_image'] ?? '') ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category Name *</label>
                    <input type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" class="form-control sd-input" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tagline</label>
                    <input type="text" name="tagline" value="<?= e($editing['tagline'] ?? '') ?>" class="form-control sd-input">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="2" class="form-control sd-input"><?= e($editing['description'] ?? '') ?></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Starting Price</label>
                        <input type="number" name="starting_price" step="100" value="<?= e((string) ($editing['starting_price'] ?? '')) ?>" class="form-control sd-input">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" class="form-control sd-input">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Lucide Icon</label>
                        <input type="text" name="icon_name" value="<?= e($editing['icon_name'] ?? 'sparkles') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Cover Photo</label>
                    <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="catFeat" <?= !isset($editing) || !empty($editing['is_featured']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="catFeat">Featured on Homepage</label>
                </div>
                <button type="submit" class="btn sd-btn-dark w-100"><?= $editing ? 'Update Category' : 'Create Category' ?></button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Event Categories (<?= count($categories) ?>)</h2>
            </div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>Category</th><th>Price</th><th>Designs</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(asset_url($cat['cover_image'] ?: 'assets/images/events/cat-wedding.jpg')) ?>" alt="" class="rounded" style="width:46px;height:36px;object-fit:cover;">
                                        <div>
                                            <strong><?= e($cat['name']) ?></strong>
                                            <div class="text-muted"><?= e($cat['slug']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e(format_inr($cat['starting_price'] !== null ? (float) $cat['starting_price'] : null)) ?></td>
                                <td><?= (int) $cat['designs_count'] ?></td>
                                <td><?= admin_status_pill((string) $cat['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="index.php?edit=<?= (int) $cat['id'] ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                            <button type="submit" class="btn btn-sm sd-btn-soft">Toggle</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this category?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>
