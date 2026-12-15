<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$category = null;

try {
    if ($slug !== '') {
        $stmt = db()->prepare('SELECT * FROM event_categories WHERE slug = ? AND status = "active" LIMIT 1');
        $stmt->execute([$slug]);
        $category = $stmt->fetch() ?: null;
    } else {
        $all = get_event_categories(false);
        $category = $all[0] ?? null;
    }
} catch (Throwable $e) {
    $category = null;
}

if (!$category) {
    http_response_code(404);
}

$pageKey = 'events';
$seoOverrides = $category ? [
    'meta_title'       => $category['name'] . ' | Sushil Decor',
    'meta_description' => $category['tagline'] ?: $category['description'],
] : [];

$designs = $category ? get_decoration_designs($category['slug'], false, 30) : [];
$categoryServices = $category ? get_services_by_category((int) $category['id']) : [];

if ($category) {
    $jsonLdBlocks = [[
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Events & Designs', 'item' => absolute_url('events.php')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $category['name'], 'item' => absolute_url('event-details.php?slug=' . urlencode($category['slug']))],
        ],
    ]];
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$category): ?>
    <section class="py-6">
        <div class="container-xl text-center">
            <h1 class="sd-section-title mb-3">Event Category Not Found</h1>
            <p class="text-muted-ink mb-4">The requested celebration category could not be located.</p>
            <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary">Browse All Events</a>
        </div>
    </section>
<?php else: ?>
    <section class="sd-page-hero">
        <div class="container-xl">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb small mb-0">
                            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted-ink">Home</a></li>
                            <li class="breadcrumb-item"><a href="<?= e(base_url('events.php')) ?>" class="text-decoration-none text-muted-ink">Events</a></li>
                            <li class="breadcrumb-item active text-espresso"><?= e($category['name']) ?></li>
                        </ol>
                    </nav>
                    <?php $evTheme = get_celebration_theme((string) $category['slug'], (string) $category['name']); ?>
                    <span class="sd-eyebrow d-block mb-2"><?= e($evTheme['label']) ?> &bull; Event Category Showcase</span>
                    <h1 class="sd-section-title mb-3"><?= e($category['name']) ?></h1>
                    <p class="lead text-muted-ink mb-4"><?= e($category['description']) ?></p>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <?php if ($category['starting_price'] !== null): ?>
                            <span class="badge bg-white text-espresso border px-3 py-2 rounded-pill fs-6">
                                Starting from <?= e(format_inr((float) $category['starting_price'])) ?>
                            </span>
                        <?php endif; ?>
                        <a href="<?= e(base_url('contact.php?category=' . urlencode($category['slug']) . '#contact-form')) ?>" class="btn sd-btn-primary">Request Custom Proposal</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="rounded-4 overflow-hidden shadow-sm">
                        <img src="<?= e(asset_url($category['hero_image'] ?: $category['cover_image'] ?: 'assets/images/hero/hero-mandap.jpg')) ?>"
                             alt="<?= e($category['name']) ?>" class="img-fluid w-100" style="aspect-ratio: 4/3; object-fit: cover;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-6">
        <div class="container-xl">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="sd-eyebrow d-block mb-1">Curated Concepts</span>
                    <h2 class="font-editorial display-6 mb-0">Designs in <?= e($category['name']) ?></h2>
                </div>
                <span class="small text-muted-ink"><?= count($designs) ?> concept(s) available</span>
            </div>

            <div class="row g-4">
                <?php foreach ($designs as $design): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="sd-card-editorial">
                            <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="sd-card-media d-block">
                                <img src="<?= e(asset_url($design['primary_image'] ?: 'assets/images/hero/hero-mandap.jpg')) ?>" alt="<?= e($design['title']) ?>" loading="lazy">
                                <?php if (!empty($design['style_tag'])): ?>
                                    <span class="sd-tag-pill"><?= e($design['style_tag']) ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <h3 class="font-editorial fs-3 mb-2"><?= e($design['title']) ?></h3>
                                    <p class="small text-muted-ink mb-3"><?= e($design['subtitle']) ?></p>
                                </div>
                                <div>
                                    <div class="d-flex justify-content-between align-items-center py-2 border-top sd-border-subtle mb-3">
                                        <span class="small text-muted-ink">Starting Price</span>
                                        <span class="sd-price-badge"><?= e(format_inr((float) $design['base_price'])) ?></span>
                                    </div>
                                    <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="btn sd-btn-outline btn-sm w-100">View Full Breakdown</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if ($categoryServices !== []): ?>
        <section class="py-6 bg-sand">
            <div class="container-xl">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
                    <div>
                        <span class="sd-eyebrow d-block mb-1">Production &amp; Styling Modules</span>
                        <h2 class="font-editorial display-6 mb-0">Available Services for <?= e($category['name']) ?></h2>
                    </div>
                    <a href="<?= e(base_url('services.php')) ?>" class="btn sd-btn-outline btn-sm">Explore All Services</a>
                </div>
                <div class="row g-4">
                    <?php foreach ($categoryServices as $srv): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="sd-service-card d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <span class="sd-service-icon">
                                            <i data-lucide="<?= e($srv['icon_name'] ?: 'sparkles') ?>" class="sd-icon-md"></i>
                                        </span>
                                        <span class="sd-price-badge">From <?= e(format_inr($srv['starting_price'] !== null ? (float) $srv['starting_price'] : null)) ?></span>
                                    </div>
                                    <h3 class="font-editorial fs-3 mb-2"><?= e($srv['name']) ?></h3>
                                    <p class="small text-muted-ink mb-3"><?= e($srv['short_description'] ?: $srv['full_description']) ?></p>
                                </div>
                                <a href="<?= e(base_url('contact.php?service=' . urlencode($srv['slug']) . '&category=' . urlencode($category['slug']) . '#contact-form')) ?>" class="btn sd-btn-outline btn-sm w-100">
                                    Request Service Quote
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

