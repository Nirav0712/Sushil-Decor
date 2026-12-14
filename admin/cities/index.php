<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Cities Management', 'cities');
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $lat = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
        $lng = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
        $isPopular = isset($_POST['is_popular']) ? 1 : 0;
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name !== '' && $state !== '') {
            try {
                if ($editId > 0) {
                    $pdo->prepare('
                        UPDATE cities SET name = ?, slug = ?, state = ?, tagline = ?, latitude = ?, longitude = ?,
                                          is_popular = ?, sort_order = ?, status = ?
                        WHERE id = ?
                    ')->execute([$name, $slug, $state, $tagline ?: null, $lat, $lng, $isPopular, $sortOrder, $status, $editId]);
                    $flash = "City '{$name}' updated.";
                } else {
                    $pdo->prepare('
                        INSERT INTO cities (name, slug, state, tagline, latitude, longitude, is_popular, sort_order, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ')->execute([$name, $slug, $state, $tagline ?: null, $lat, $lng, $isPopular, $sortOrder, $status]);
                    $flash = "City '{$name}' added.";
                }
            } catch (Throwable $e) {
                $error = 'City could not be saved (name/slug may already exist).';
            }
        }
    } elseif ($action === 'toggle_status') {
        $pdo->prepare('UPDATE cities SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'City status updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM cities WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $flash = 'City removed.';
    }
}

$editing = null;
if (isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM cities WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$cities = $pdo->query('SELECT * FROM cities ORDER BY sort_order ASC, name ASC')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><?= $editing ? 'Edit City' : 'Add Service City' ?></h2>
                <?php if ($editing): ?><a href="index.php" class="btn sd-btn-soft btn-sm">Cancel</a><?php endif; ?>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="mb-3"><label class="form-label small fw-semibold">City Name *</label><input type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" class="form-control sd-input" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">State *</label><input type="text" name="state" value="<?= e($editing['state'] ?? '') ?>" class="form-control sd-input" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">City Tagline</label><input type="text" name="tagline" value="<?= e($editing['tagline'] ?? '') ?>" class="form-control sd-input"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Latitude</label><input type="text" name="latitude" value="<?= e((string) ($editing['latitude'] ?? '')) ?>" class="form-control sd-input" placeholder="19.0760"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Longitude</label><input type="text" name="longitude" value="<?= e((string) ($editing['longitude'] ?? '')) ?>" class="form-control sd-input" placeholder="72.8777"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Sort Order</label><input type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" class="form-control sd-input"></div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_popular" id="cityPop" <?= !empty($editing['is_popular']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="cityPop">Mark as Popular City</label>
                </div>
                <button type="submit" class="btn sd-btn-dark w-100"><?= $editing ? 'Update City' : 'Add City' ?></button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Configured Cities (<?= count($cities) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>City</th><th>State</th><th>Popular</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($cities as $c): ?>
                            <tr>
                                <td><strong><?= e($c['name']) ?></strong><br><span class="text-muted"><?= e($c['slug']) ?></span></td>
                                <td><?= e($c['state']) ?></td>
                                <td><?= $c['is_popular'] ? '<span class="sd-pill sd-pill-accent">Popular</span>' : '—' ?></td>
                                <td><?= admin_status_pill((string) $c['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="index.php?edit=<?= (int) $c['id'] ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-sm sd-btn-soft">Toggle</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this city?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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
