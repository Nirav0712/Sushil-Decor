<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'services';
$selectedCity = get_selected_city();
$allCities = get_active_cities();
$services = get_services($selectedCity ? (int) $selectedCity['id'] : null, false);
$serviceCityMap = get_service_city_map();

$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => absolute_url('services.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <div class="row align-items-end g-4">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Regional Execution Capabilities</span>
                <h1 class="sd-section-title mb-2">
                    <?= $selectedCity ? 'Decoration Services in ' . e($selectedCity['name']) : 'Bespoke Decoration Services' ?>
                </h1>
                <p class="sd-section-subtitle mb-0">
                    <?= $selectedCity
                        ? e($selectedCity['tagline'] ?: ('Showing verified services available across ' . $selectedCity['name'] . ', ' . $selectedCity['state'] . '.'))
                        : 'Choose your celebration city to verify regional service availability and localized pricing.' ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <button type="button" class="btn sd-btn-primary" data-bs-toggle="modal" data-bs-target="#citySelectorModal">
                    <i data-lucide="map-pin" class="sd-icon-xs me-1"></i>
                    <?= $selectedCity ? 'Change City (' . e($selectedCity['name']) . ')' : 'Select Your City' ?>
                </button>
            </div>
        </div>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <?php if ($services === []): ?>
            <div class="sd-form-card p-5 text-center">
                <h3 class="font-editorial fs-2 mb-2">No Services Listed For This City Yet</h3>
                <p class="text-muted-ink mb-4">Submit a custom inquiry and our concierge will coordinate regional production for your date.</p>
                <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="btn sd-btn-primary">Send Custom Inquiry</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($services as $idx => $srv): ?>
                    <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 60 ?>">
                        <article class="sd-card-editorial">
                            <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="sd-card-media d-block">
                                <img src="<?= e(asset_url($srv['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg')) ?>" alt="<?= e($srv['cover_image_alt'] ?: $srv['name']) ?>" loading="lazy">
                                <?php if ($selectedCity): ?>
                                    <span class="sd-tag-pill">Available in <?= e($selectedCity['name']) ?></span>
                                <?php elseif (!empty($srv['is_featured'])): ?>
                                    <span class="sd-tag-pill">Featured Service</span>
                                <?php elseif (!empty($srv['category_name'])): ?>
                                    <span class="sd-tag-pill"><?= e($srv['category_name']) ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-champagne-dark d-inline-flex align-items-center gap-1 small fw-semibold">
                                            <i data-lucide="<?= e($srv['icon_name'] ?: 'sparkles') ?>" class="sd-icon-xs"></i>
                                            <?= e($srv['category_name'] ?: 'Atelier Service') ?>
                                        </span>
                                        <span class="sd-price-badge">From <?= e(format_inr($srv['effective_price'] !== null ? (float) $srv['effective_price'] : null)) ?></span>
                                    </div>
                                    <h2 class="font-editorial fs-3 mb-2">
                                        <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="text-espresso text-decoration-none">
                                            <?= e($srv['name']) ?>
                                        </a>
                                    </h2>
                                    <p class="small text-muted-ink mb-3"><?= e($srv['short_description'] ?: $srv['full_description']) ?></p>

                                    <?php if (!empty($srv['included_details'])): ?>
                                        <?php $lines = array_slice(array_filter(array_map('trim', explode("\n", (string) $srv['included_details']))), 0, 3); ?>
                                        <?php if ($lines !== []): ?>
                                            <ul class="list-unstyled small text-muted-ink border-top sd-border-subtle pt-2 mb-3">
                                                <?php foreach ($lines as $incLine): ?>
                                                    <li class="d-flex align-items-center gap-1 mb-1">
                                                        <i data-lucide="check" class="sd-icon-xs text-champagne-dark"></i>
                                                        <span><?= e($incLine) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php $srvCities = $serviceCityMap[(int) $srv['id']] ?? []; ?>
                                    <?php if (!$selectedCity && $srvCities !== []): ?>
                                        <div class="d-flex flex-wrap gap-1 mb-3">
                                            <?php foreach (array_slice($srvCities, 0, 3) as $sc): ?>
                                                <span class="sd-city-badge"><?= e($sc['name']) ?></span>
                                            <?php endforeach; ?>
                                            <?php if (count($srvCities) > 3): ?>
                                                <span class="sd-city-badge">+<?= count($srvCities) - 3 ?> more</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="btn sd-btn-primary btn-sm flex-grow-1">
                                        View Service Details
                                    </a>
                                    <a href="<?= e(base_url('contact.php?service=' . urlencode($srv['slug']) . ($selectedCity ? '&city=' . urlencode($selectedCity['slug']) : '') . '#contact-form')) ?>" class="btn sd-btn-outline btn-sm">
                                        Inquire
                                    </a>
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
