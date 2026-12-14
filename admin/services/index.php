<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Services Management', 'services');
$pdo = db();
$flash = null;
$error = null;

$categories = get_event_categories(false);
$cities = get_active_cities();

function make_service_slug(string $name, ?int $excludeId = null): string
{
    $base = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: 'service';
    $slug = $base;
    $i = 2;
    $pdo = db();
    while (true) {
        $sql = 'SELECT id FROM services WHERE slug = ?';
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $catId = $_POST['event_category_id'] !== '' ? (int) $_POST['event_category_id'] : null;
        $shortDesc = trim((string) ($_POST['short_description'] ?? ''));
        $fullDesc = trim((string) ($_POST['full_description'] ?? ''));
        $includedDetails = trim((string) ($_POST['included_details'] ?? ''));
        $startingPrice = $_POST['starting_price'] !== '' ? (float) $_POST['starting_price'] : null;
        $iconName = trim((string) ($_POST['icon_name'] ?? 'flower-2')) ?: 'flower-2';
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
        $seoDesc = trim((string) ($_POST['seo_description'] ?? ''));
        $selectedCityIds = array_values(array_unique(array_map('intval', $_POST['city_ids'] ?? [])));

        if (strlen($name) < 2) {
            $error = 'Service name is required.';
        }

        $coverImage = trim((string) ($_POST['existing_cover_image'] ?? ''));
        if (!$error && !empty($_FILES['cover_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['cover_image'], 'services');
            if ($up['ok']) {
                $coverImage = $up['path'];
            } else {
                $error = $up['error'] ?? 'Failed to upload service image.';
            }
        }
        if ($coverImage === '') {
            $coverImage = 'assets/images/designs/design-ivory-garden.jpg';
        }

        if (!$error) {
            try {
                $pdo->beginTransaction();
                if ($editId > 0) {
                    $slug = make_service_slug($name, $editId);
                    $stmt = $pdo->prepare('
                        UPDATE services
                        SET name = ?, slug = ?, event_category_id = ?, short_description = ?, full_description = ?,
                            included_details = ?, icon_name = ?, cover_image = ?, starting_price = ?, is_featured = ?,
                            seo_title = ?, seo_description = ?, status = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([
                        $name, $slug, $catId, $shortDesc ?: null, $fullDesc ?: null,
                        $includedDetails ?: null, $iconName, $coverImage, $startingPrice, $isFeatured,
                        $seoTitle ?: null, $seoDesc ?: null, $status, $editId,
                    ]);
                    $serviceId = $editId;
                    $flash = "Service '{$name}' updated successfully.";
                } else {
                    $slug = make_service_slug($name);
                    $stmt = $pdo->prepare('
                        INSERT INTO services
                        (name, slug, event_category_id, short_description, full_description, included_details,
                         icon_name, cover_image, starting_price, is_featured, seo_title, seo_description, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $name, $slug, $catId, $shortDesc ?: null, $fullDesc ?: null, $includedDetails ?: null,
                        $iconName, $coverImage, $startingPrice, $isFeatured, $seoTitle ?: null, $seoDesc ?: null, $status,
                    ]);
                    $serviceId = (int) $pdo->lastInsertId();
                    $flash = "Service '{$name}' added and published.";
                }

                // Sync available cities cleanly
                $pdo->prepare('DELETE FROM service_cities WHERE service_id = ?')->execute([$serviceId]);
                if ($selectedCityIds !== []) {
                    $scIns = $pdo->prepare('INSERT INTO service_cities (service_id, city_id, is_available, status) VALUES (?, ?, 1, "active")');
                    foreach ($selectedCityIds as $cid) {
                        if ($cid > 0) {
                            $scIns->execute([$serviceId, $cid]);
                        }
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[Admin Services Save] ' . $e->getMessage());
                $error = 'Database error while saving service.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE services SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Service status updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'Service deleted.';
    }
}

$editingService = null;
$editingCityIds = [];
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editingService = $stmt->fetch() ?: null;
    if ($editingService) {
        $cStmt = $pdo->prepare('SELECT city_id FROM service_cities WHERE service_id = ? AND is_available = 1');
        $cStmt->execute([$editingService['id']]);
        $editingCityIds = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));
    }
}

$services = $pdo->query('
    SELECT s.*, ec.name AS category_name,
           (SELECT COUNT(*) FROM service_cities sc WHERE sc.service_id = s.id AND sc.is_available = 1) AS cities_count
    FROM services s
    LEFT JOIN event_categories ec ON ec.id = s.event_category_id
    ORDER BY s.sort_order ASC, s.id DESC
')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <!-- Add / Edit Service Form -->
    <div class="col-lg-5">
        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><?= $editingService ? 'Edit Service' : 'Add New Service' ?></h2>
                <?php if ($editingService): ?>
                    <a href="<?= e(base_url('admin/services/index.php')) ?>" class="btn btn-sm sd-btn-soft">Cancel Edit</a>
                <?php endif; ?>
            </div>

            <form method="post" action="index.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editingService['id'] ?? 0) ?>">
                <input type="hidden" name="existing_cover_image" value="<?= e($editingService['cover_image'] ?? '') ?>">

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Service Name *</label>
                        <input type="text" name="name" value="<?= e($editingService['name'] ?? '') ?>" class="form-control sd-input" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Event Category</label>
                        <select name="event_category_id" class="form-select sd-input">
                            <option value="">-- General / All Occasions --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($editingService['event_category_id'] ?? 0)) === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Starting Price (INR)</label>
                        <input type="number" name="starting_price" step="100" value="<?= e((string) ($editingService['starting_price'] ?? '')) ?>" class="form-control sd-input">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Short Summary</label>
                        <input type="text" name="short_description" maxlength="250" value="<?= e($editingService['short_description'] ?? '') ?>" class="form-control sd-input" placeholder="One-line editorial summary">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Full Description</label>
                        <textarea name="full_description" rows="3" class="form-control sd-input"><?= e($editingService['full_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Included Decoration Details (one item per line)</label>
                        <textarea name="included_details" rows="3" class="form-control sd-input" placeholder="Fresh seasonal florals&#10;Custom stage framing&#10;Warm 2700K uplighting"><?= e($editingService['included_details'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Lucide Icon Name</label>
                        <input type="text" name="icon_name" value="<?= e($editingService['icon_name'] ?? 'flower-2') ?>" class="form-control sd-input" placeholder="flower-2, sparkles, compass">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <option value="active" <?= ($editingService['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editingService['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Service Cover Image (JPG/PNG/WebP)</label>
                        <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                        <?php if (!empty($editingService['cover_image'])): ?>
                            <div class="small text-muted-ink mt-1">Current: <?= e($editingService['cover_image']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Available Cities</label>
                        <div class="d-flex flex-wrap gap-2 p-2 border rounded bg-light">
                            <?php foreach ($cities as $c): ?>
                                <?php $checked = $editingService ? in_array((int) $c['id'], $editingCityIds, true) : true; ?>
                                <label class="form-check form-check-inline small m-0">
                                    <input class="form-check-input" type="checkbox" name="city_ids[]" value="<?= (int) $c['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                                    <span class="form-check-label"><?= e($c['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="srvFeatured" <?= !isset($editingService) || !empty($editingService['is_featured']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="srvFeatured">Feature on Homepage &amp; City Discovery</label>
                        </div>
                    </div>
                    <div class="col-12 border-top sd-border-subtle pt-2">
                        <label class="form-label small fw-semibold">SEO Title</label>
                        <input type="text" name="seo_title" value="<?= e($editingService['seo_title'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">SEO Meta Description</label>
                        <textarea name="seo_description" rows="2" class="form-control sd-input"><?= e($editingService['seo_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn sd-btn-dark w-100 py-2">
                            <?= $editingService ? 'Update Service' : 'Create & Publish Service' ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Services Table -->
    <div class="col-lg-7">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Platform Services (<?= count($services) ?>)</h2>
                <input type="search" class="form-control sd-input" style="max-width:220px;" placeholder="Filter services..." data-table-filter="#servicesTbody">
            </div>
            <div class="table-responsive">
                <table class="table sd-table small mb-0">
                    <thead><tr><th>Service</th><th>Category</th><th>Price</th><th>Cities</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="servicesTbody">
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(asset_url($s['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg')) ?>" alt="" class="rounded" style="width:46px;height:36px;object-fit:cover;">
                                        <div>
                                            <strong><?= e($s['name']) ?></strong>
                                            <?php if ((int) $s['is_featured'] === 1): ?>
                                                <span class="badge bg-warning text-dark ms-1">Featured</span>
                                            <?php endif; ?>
                                            <div class="text-muted-ink"><?= e($s['short_description']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($s['category_name'] ?? 'General') ?></td>
                                <td><?= e(format_inr($s['starting_price'] !== null ? (float) $s['starting_price'] : null)) ?></td>
                                <td><?= (int) $s['cities_count'] ?></td>
                                <td><?= admin_status_pill((string) $s['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="<?= e(base_url('admin/services/index.php?edit=' . (int) $s['id'])) ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                            <button type="submit" class="btn btn-sm sd-btn-soft">Toggle</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this service permanently?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
