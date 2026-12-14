<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('SEO Settings', 'seo');
$pdo = db();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $metaTitle = trim((string) ($_POST['meta_title'] ?? ''));
    $metaDesc = trim((string) ($_POST['meta_description'] ?? ''));
    $metaKeys = trim((string) ($_POST['meta_keywords'] ?? ''));
    $ogTitle = trim((string) ($_POST['og_title'] ?? ''));
    $ogDesc = trim((string) ($_POST['og_description'] ?? ''));
    $canonical = trim((string) ($_POST['canonical_url'] ?? ''));
    $robots = trim((string) ($_POST['robots_directive'] ?? 'index, follow')) ?: 'index, follow';
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($id > 0 && $metaTitle !== '') {
        $pdo->prepare('
            UPDATE seo_settings
            SET meta_title = ?, meta_description = ?, meta_keywords = ?, og_title = ?,
                og_description = ?, canonical_url = ?, robots_directive = ?, status = ?
            WHERE id = ?
        ')->execute([
            $metaTitle, $metaDesc ?: null, $metaKeys ?: null, $ogTitle ?: null,
            $ogDesc ?: null, $canonical ?: null, $robots, $status, $id,
        ]);
        $flash = 'SEO metadata updated.';
    }
}

$pages = $pdo->query('SELECT * FROM seo_settings ORDER BY id ASC')->fetchAll();
$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($pages[0]['id'] ?? 0);
$activePage = null;
foreach ($pages as $p) {
    if ((int) $p['id'] === $selectedId) {
        $activePage = $p;
        break;
    }
}
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sd-card p-3">
            <h2 class="h6 fw-bold px-2 pt-1 mb-3">Public Routes</h2>
            <div class="list-group list-group-flush">
                <?php foreach ($pages as $p): ?>
                    <a href="index.php?id=<?= (int) $p['id'] ?>"
                       class="list-group-item list-group-item-action rounded-3 border-0 mb-1 <?= $activePage && (int) $activePage['id'] === (int) $p['id'] ? 'active bg-dark text-white' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="fw-semibold text-uppercase"><?= e($p['page_key']) ?></span>
                            <span class="opacity-75"><?= e($p['route_path']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($activePage): ?>
            <div class="sd-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0">SEO Meta: <?= e(strtoupper($activePage['page_key'])) ?> (<?= e($activePage['route_path']) ?>)</h2>
                    </div>
                    <?= admin_status_pill((string) $activePage['status']) ?>
                </div>
                <form method="post" class="row g-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $activePage['id'] ?>">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Meta Title *</label>
                        <input type="text" name="meta_title" maxlength="180" value="<?= e($activePage['meta_title']) ?>" class="form-control sd-input" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Meta Description</label>
                        <textarea name="meta_description" rows="2" maxlength="320" class="form-control sd-input"><?= e($activePage['meta_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Meta Keywords</label>
                        <input type="text" name="meta_keywords" value="<?= e($activePage['meta_keywords'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">OpenGraph Title</label>
                        <input type="text" name="og_title" value="<?= e($activePage['og_title'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Robots Directive</label>
                        <select name="robots_directive" class="form-select sd-input">
                            <?php foreach (['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'] as $rob): ?>
                                <option value="<?= $rob ?>" <?= $activePage['robots_directive'] === $rob ? 'selected' : '' ?>><?= $rob ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">OpenGraph Description</label>
                        <textarea name="og_description" rows="2" class="form-control sd-input"><?= e($activePage['og_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Canonical URL (Optional)</label>
                        <input type="text" name="canonical_url" value="<?= e($activePage['canonical_url'] ?? '') ?>" class="form-control sd-input">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select sd-input">
                            <option value="active" <?= $activePage['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $activePage['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn sd-btn-dark">Save SEO Configuration</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php admin_render_footer(); ?>

