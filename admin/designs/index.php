<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Decoration Designs', 'designs');
$pdo = db();
$flash = null;
$error = null;

function make_design_slug(string $title, ?int $excludeId = null): string
{
    $base = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) ?: 'design';
    $slug = $base;
    $i = 2;
    $pdo = db();
    while (true) {
        $sql = 'SELECT id FROM decoration_designs WHERE slug = ?';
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
        $catId = (int) ($_POST['category_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $styleTag = trim((string) ($_POST['style_tag'] ?? ''));
        $basePrice = (float) ($_POST['base_price'] ?? 0);
        $priceMax = $_POST['price_max'] !== '' ? (float) $_POST['price_max'] : null;
        $setupDur = trim((string) ($_POST['setup_duration'] ?? ''));
        $venueSuit = trim((string) ($_POST['venue_suitability'] ?? ''));
        $palette = trim((string) ($_POST['color_palette'] ?? ''));
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $status = in_array($_POST['status'] ?? 'active', ['active', 'draft', 'archived'], true) ? (string) $_POST['status'] : 'active';
        $imagePath = trim((string) ($_POST['existing_primary_image'] ?? '')) ?: 'assets/images/hero/hero-mandap.jpg';

        if (!empty($_FILES['primary_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['primary_image'], 'designs');
            if ($up['ok']) {
                $imagePath = $up['path'];
            } else {
                $error = $up['error'] ?? 'Upload error.';
            }
        }

        if (!$error && $catId > 0 && $title !== '') {
            if ($editId > 0) {
                $slug = make_design_slug($title, $editId);
                $pdo->prepare('
                    UPDATE decoration_designs
                    SET category_id = ?, title = ?, slug = ?, subtitle = ?, description = ?, style_tag = ?,
                        base_price = ?, price_max = ?, setup_duration = ?, venue_suitability = ?, color_palette = ?,
                        primary_image = ?, is_featured = ?, status = ?
                    WHERE id = ?
                ')->execute([
                    $catId, $title, $slug, $subtitle ?: null, $description ?: null, $styleTag ?: null,
                    $basePrice, $priceMax, $setupDur ?: null, $venueSuit ?: null, $palette ?: null,
                    $imagePath, $isFeatured, $status, $editId,
                ]);
                $flash = "Design '{$title}' updated.";
            } else {
                $slug = make_design_slug($title);
                $stmt = $pdo->prepare('
                    INSERT INTO decoration_designs
                    (category_id, title, slug, subtitle, description, style_tag, base_price, price_max,
                     setup_duration, venue_suitability, color_palette, primary_image, is_featured, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $catId, $title, $slug, $subtitle ?: null, $description ?: null, $styleTag ?: null,
                    $basePrice, $priceMax, $setupDur ?: null, $venueSuit ?: null, $palette ?: null,
                    $imagePath, $isFeatured, $status,
                ]);
                $designId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO design_images (design_id, image_path, alt_text, is_primary) VALUES (?, ?, ?, 1)')
                    ->execute([$designId, $imagePath, $title]);
                $flash = "Design '{$title}' published.";
            }
        }
    } elseif ($action === 'add_gallery_image') {
        $designId = (int) ($_POST['design_id'] ?? 0);
        $caption = trim((string) ($_POST['caption'] ?? ''));
        if ($designId > 0 && !empty($_FILES['extra_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['extra_image'], 'designs');
            if ($up['ok']) {
                $pdo->prepare('INSERT INTO design_images (design_id, image_path, caption, is_primary, status) VALUES (?, ?, ?, 0, "active")')
                    ->execute([$designId, $up['path'], $caption ?: null]);
                $flash = 'Additional design photo added.';
            } else {
                $error = $up['error'] ?? 'Upload failed.';
            }
        }
    } elseif ($action === 'set_primary_gallery_image') {
        $designId = (int) ($_POST['design_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        if ($designId > 0 && $imageId > 0) {
            $imgStmt = $pdo->prepare('SELECT image_path FROM design_images WHERE id = ? AND design_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $designId]);
            $imgPath = $imgStmt->fetchColumn();
            if ($imgPath) {
                $pdo->prepare('UPDATE design_images SET is_primary = IF(id = ?, 1, 0) WHERE design_id = ?')->execute([$imageId, $designId]);
                $pdo->prepare('UPDATE decoration_designs SET primary_image = ? WHERE id = ?')->execute([$imgPath, $designId]);
                $flash = 'Primary design image updated.';
            }
        }
    } elseif ($action === 'delete_gallery_image') {
        $pdo->prepare('DELETE FROM design_images WHERE id = ?')->execute([(int) ($_POST['image_id'] ?? 0)]);
        $flash = 'Design image removed.';
    } elseif ($action === 'add_inclusion') {
        $designId = (int) ($_POST['design_id'] ?? 0);
        $incTitle = trim((string) ($_POST['inc_title'] ?? ''));
        $incDesc = trim((string) ($_POST['inc_desc'] ?? ''));
        if ($designId > 0 && $incTitle !== '') {
            $pdo->prepare('INSERT INTO design_inclusions (design_id, title, description, status) VALUES (?, ?, ?, "active")')
                ->execute([$designId, $incTitle, $incDesc ?: null]);
            $flash = 'Inclusion added to design.';
        }
    } elseif ($action === 'delete_inclusion') {
        $pdo->prepare('DELETE FROM design_inclusions WHERE id = ?')->execute([(int) ($_POST['inc_id'] ?? 0)]);
        $flash = 'Inclusion removed.';
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE decoration_designs SET status = IF(status = "active", "draft", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Design status updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM decoration_designs WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Design deleted.';
    }
}

$editing = null;
$editImages = [];
$editInclusions = [];
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM decoration_designs WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
    if ($editing) {
        $imgStmt = $pdo->prepare('SELECT * FROM design_images WHERE design_id = ? ORDER BY is_primary DESC, id ASC');
        $imgStmt->execute([$editing['id']]);
        $editImages = $imgStmt->fetchAll();

        $incStmt = $pdo->prepare('SELECT * FROM design_inclusions WHERE design_id = ? ORDER BY sort_order ASC, id ASC');
        $incStmt->execute([$editing['id']]);
        $editInclusions = $incStmt->fetchAll();
    }
}

$categories = get_event_categories(false);
$designs = $pdo->query('
    SELECT dd.*, ec.name AS category_name,
           (SELECT COUNT(*) FROM design_images di WHERE di.design_id = dd.id) AS img_count
    FROM decoration_designs dd
    JOIN event_categories ec ON ec.id = dd.category_id
    ORDER BY dd.id DESC
')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="sd-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><?= $editing ? 'Edit Decoration Design' : 'Add Decoration Design' ?></h2>
                <?php if ($editing): ?><a href="index.php" class="btn sd-btn-soft btn-sm">Cancel</a><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <input type="hidden" name="existing_primary_image" value="<?= e($editing['primary_image'] ?? '') ?>">

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category *</label>
                        <select name="category_id" class="form-select sd-input" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($editing['category_id'] ?? 0)) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Style Tag</label>
                        <input type="text" name="style_tag" value="<?= e($editing['style_tag'] ?? '') ?>" class="form-control sd-input" placeholder="Botanical Luxury">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Design Title *</label>
                        <input type="text" name="title" value="<?= e($editing['title'] ?? '') ?>" class="form-control sd-input" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subtitle</label>
                        <input type="text" name="subtitle" value="<?= e($editing['subtitle'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" rows="2" class="form-control sd-input"><?= e($editing['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Base Price (INR) *</label>
                        <input type="number" name="base_price" value="<?= e((string) ($editing['base_price'] ?? '')) ?>" class="form-control sd-input" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Max Price (INR)</label>
                        <input type="number" name="price_max" value="<?= e((string) ($editing['price_max'] ?? '')) ?>" class="form-control sd-input">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Setup Duration</label>
                        <input type="text" name="setup_duration" value="<?= e($editing['setup_duration'] ?? '') ?>" class="form-control sd-input" placeholder="8-10 Hours">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Color Palette</label>
                        <input type="text" name="color_palette" value="<?= e($editing['color_palette'] ?? '') ?>" class="form-control sd-input" placeholder="Ivory, Blush">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Venue Suitability</label>
                        <input type="text" name="venue_suitability" value="<?= e($editing['venue_suitability'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <?php foreach (['active', 'draft', 'archived'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($editing['status'] ?? 'active') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="desFeat" <?= !isset($editing) || !empty($editing['is_featured']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="desFeat">Featured</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Primary Photo</label>
                        <input type="file" name="primary_image" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn sd-btn-dark w-100"><?= $editing ? 'Update Design' : 'Publish Design' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($editing): ?>
            <!-- Multi-Image Gallery Manager for Selected Design -->
            <div class="sd-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">Design Gallery Photos (<?= count($editImages) ?>)</h3>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($editImages as $img): ?>
                        <div class="border rounded p-1 bg-light text-center">
                            <img src="<?= e(asset_url($img['image_path'])) ?>" alt="" style="width:82px;height:60px;object-fit:cover;" class="rounded d-block mb-1">
                            <div class="d-flex justify-content-center gap-1">
                                <?php if (!(int) $img['is_primary']): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_primary_gallery_image">
                                        <input type="hidden" name="design_id" value="<?= (int) $editing['id'] ?>">
                                        <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                                        <button type="submit" class="btn btn-outline-dark btn-sm py-0 px-1" title="Set Primary">Main</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-dark">Main</span>
                                <?php endif; ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_gallery_image">
                                    <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm py-0 px-1" title="Remove">&times;</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" enctype="multipart/form-data" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_gallery_image">
                    <input type="hidden" name="design_id" value="<?= (int) $editing['id'] ?>">
                    <input type="file" name="extra_image" accept="image/jpeg,image/png,image/webp" class="form-control sd-input" required>
                    <input type="text" name="caption" class="form-control sd-input" placeholder="Caption (optional)">
                    <button type="submit" class="btn sd-btn-soft btn-sm">Add Gallery Photo</button>
                </form>
            </div>

            <!-- Design Inclusions Manager -->
            <div class="sd-card p-4">
                <h3 class="h6 fw-bold mb-3">Included Items (<?= count($editInclusions) ?>)</h3>
                <ul class="list-unstyled small mb-3 d-grid gap-2">
                    <?php foreach ($editInclusions as $inc): ?>
                        <li class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                            <span><strong><?= e($inc['title']) ?></strong> — <?= e($inc['description']) ?></span>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_inclusion">
                                <input type="hidden" name="inc_id" value="<?= (int) $inc['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0">&times;</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <form method="post" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_inclusion">
                    <input type="hidden" name="design_id" value="<?= (int) $editing['id'] ?>">
                    <input type="text" name="inc_title" class="form-control sd-input" placeholder="Inclusion title" required>
                    <input type="text" name="inc_desc" class="form-control sd-input" placeholder="Brief detail">
                    <button type="submit" class="btn sd-btn-soft btn-sm">Add Inclusion</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-7">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Catalog Designs (<?= count($designs) ?>)</h2>
                <input type="search" class="form-control sd-input" style="max-width:220px;" placeholder="Search designs..." data-table-filter="#designsTbody">
            </div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>Design</th><th>Category</th><th>Price</th><th>Imgs</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="designsTbody">
                        <?php foreach ($designs as $d): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(asset_url($d['primary_image'] ?: 'assets/images/hero/hero-mandap.jpg')) ?>" alt="" class="rounded" style="width:46px;height:36px;object-fit:cover;">
                                        <div>
                                            <strong><?= e($d['title']) ?></strong>
                                            <div class="text-muted"><?= (int) $d['views_count'] ?> views</div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($d['category_name']) ?></td>
                                <td><?= e(format_inr((float) $d['base_price'])) ?></td>
                                <td><?= (int) $d['img_count'] ?></td>
                                <td><?= admin_status_pill((string) $d['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="index.php?edit=<?= (int) $d['id'] ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                            <button type="submit" class="btn btn-sm sd-btn-soft">Toggle</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this design?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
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
