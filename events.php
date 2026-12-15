<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'events';
$selectedCategorySlug = trim((string) ($_GET['category'] ?? ''));
$searchTerm = trim((string) ($_GET['q'] ?? ''));
$selectedCity = get_selected_city();

$categories = get_event_categories(false);
$designs = get_decoration_designs($selectedCategorySlug !== '' ? $selectedCategorySlug : null, false, 60);

if ($searchTerm !== '') {
    $needle = strtolower($searchTerm);
    $designs = array_values(array_filter($designs, static function (array $d) use ($needle): bool {
        return str_contains(strtolower($d['title'] . ' ' . $d['subtitle'] . ' ' . $d['style_tag'] . ' ' . $d['category_name']), $needle);
    }));
}

$breadcrumbItems = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Events & Designs', 'item' => absolute_url('events.php')],
];
if ($selectedCategorySlug !== '') {
    foreach ($categories as $catItem) {
        if ($catItem['slug'] === $selectedCategorySlug) {
            $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $catItem['name'], 'item' => absolute_url('events.php?category=' . urlencode($catItem['slug']))];
            break;
        }
    }
}
$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => $breadcrumbItems,
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <div class="row align-items-end g-4">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Curated Design Catalog</span>
                <h1 class="sd-section-title mb-2">Decoration Designs &amp; Event Suites</h1>
                <p class="sd-section-subtitle mb-0">Browse our architectural mandaps, daytime haldi lounges, candlelit receptions, and milestone celebration concepts.</p>
            </div>
            <div class="col-lg-4">
                <form method="get" action="events.php" class="d-flex gap-2">
                    <?php if ($selectedCategorySlug !== ''): ?>
                        <input type="hidden" name="category" value="<?= e($selectedCategorySlug) ?>">
                    <?php endif; ?>
                    <input type="search" name="q" value="<?= e($searchTerm) ?>" class="form-control sd-form-control" placeholder="Search designs or style..." aria-label="Search decoration designs">
                    <button type="submit" class="btn sd-btn-primary">Filter</button>
                </form>
            </div>
        </div>

        <!-- Category Filter Chips -->
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="<?= e(base_url('events.php')) ?>" class="btn btn-sm <?= $selectedCategorySlug === '' ? 'sd-btn-primary' : 'sd-btn-outline' ?>">
                All Categories
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(base_url('events.php?category=' . urlencode($cat['slug']))) ?>"
                   class="btn btn-sm <?= $selectedCategorySlug === $cat['slug'] ? 'sd-btn-primary' : 'sd-btn-outline' ?>">
                    <?= e($cat['name']) ?> (<?= (int) $cat['designs_count'] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <?php if ($designs === []): ?>
            <div class="sd-form-card p-5 text-center">
                <h3 class="font-editorial fs-2 mb-2">No Designs Matched Your Filter</h3>
                <p class="text-muted-ink mb-4">Reset your filter or share your custom inspiration with our design concierge.</p>
                <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-outline me-2">Reset Filter</a>
                <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="btn sd-btn-primary">Send Custom Inquiry</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($designs as $idx => $design): ?>
                    <?php $dTheme = get_celebration_theme((string) ($design['category_slug'] ?? ''), (string) ($design['category_name'] ?? '')); ?>
                    <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 60 ?>">
                        <article class="sd-card-editorial sd-cat-card <?= e($dTheme['class']) ?>">
                            <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="sd-card-media d-block">
                                <img src="<?= e(asset_url($design['primary_image'] ?: 'assets/images/hero/hero-mandap.jpg')) ?>" alt="<?= e($design['title']) ?>" loading="lazy">
                                <?php if (!empty($design['style_tag'])): ?>
                                    <span class="sd-tag-pill"><?= e($design['style_tag']) ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small sd-cat-accent fw-semibold mb-1"><?= e($design['category_name']) ?></div>
                                    <h2 class="font-editorial fs-3 mb-2">
                                        <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="text-decoration-none text-espresso">
                                            <?= e($design['title']) ?>
                                        </a>
                                    </h2>
                                    <p class="small text-muted-ink mb-3"><?= e($design['subtitle']) ?></p>
                                </div>
                                <div>
                                    <div class="d-flex justify-content-between align-items-center py-2 border-top border-bottom sd-border-subtle mb-3">
                                        <span class="small text-muted-ink">Investment Range</span>
                                        <span class="sd-price-badge">
                                            <?= e(format_inr((float) $design['base_price'])) ?>
                                            <?= $design['price_max'] !== null ? ' – ' . e(format_inr((float) $design['price_max'])) : '' ?>
                                        </span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="btn sd-btn-outline btn-sm flex-grow-1">Inspect Design</a>
                                        <a href="<?= e(base_url('booking.php?design=' . urlencode($design['slug']))) ?>" class="btn sd-btn-champagne btn-sm flex-grow-1">Book Date</a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

