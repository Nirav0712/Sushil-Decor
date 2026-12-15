<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'home';
$selectedCity = get_selected_city();
$allCities = get_active_cities();
$popularCities = array_values(array_filter($allCities, static fn(array $c) => (int) ($c['is_popular'] ?? 0) === 1));
$heroSlides = get_hero_slides();
$eventCategories = get_event_categories(false);
$featuredDesigns = get_decoration_designs(null, true, 6);
$services = get_services($selectedCity ? (int) $selectedCity['id'] : null, true);
$galleryImages = get_gallery_images(null, true, 6);
$ownerStory = get_owner_story_config();
$waDigits = preg_replace('/\D/', '', get_setting('contact_whatsapp', '+919820045120'));

$faqs = [
    [
        'How does pricing work for decoration designs?',
        'Each design and service lists an indicative starting investment range. Final quotations depend on your venue dimensions, guest count, seasonal floral choices, and celebration city.',
    ],
    [
        'Is submitting a booking request an instant confirmation?',
        'No. A booking request initiates a formal availability review for your city, event date, and venue. Our Sushil Decor concierge team reviews the brief and contacts you directly to confirm.',
    ],
    [
        'Can I customize color palettes, florals, or stage dimensions?',
        'Yes. Every concept in our catalog can be tailored to your venue architecture and preferred floral palette. Open any design and submit an inquiry directly inside that design page.',
    ],
    [
        'How does city selection work?',
        'You can choose your celebration city manually anytime or allow browser location detection with your permission to see services available in your region.',
    ],
    [
        'Are my contact details shared publicly?',
        'Never. Your event brief and contact information remain private and are routed confidentially through our concierge team.',
    ],
];

$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => get_setting('site_name', 'Sushil Decor'),
        'url'      => absolute_url(''),
        'email'    => get_setting('contact_email', 'concierge@sushildecor.com'),
        'telephone'=> get_setting('contact_phone', '+91 98200 45120'),
    ],
    [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(static fn(array $faq) => [
            '@type'          => 'Question',
            'name'           => $faq[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
        ], $faqs),
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. HERO SLIDER (Admin-Managed via hero_slides) -->
<section class="sd-hero-section">
    <div class="swiper sd-hero-swiper">
        <div class="swiper-wrapper">
            <?php if ($heroSlides !== []): ?>
                <?php foreach ($heroSlides as $sIdx => $slide): ?>
                    <div class="swiper-slide sd-hero-slide">
                        <div class="sd-hero-media">
                            <img src="<?= e(asset_url($slide['desktop_image'])) ?>"
                                 alt="<?= e($slide['title']) ?>"
                                 <?= $sIdx === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                            <div class="sd-hero-scrim" style="opacity: <?= e((string) max(0.75, 0.72 + (float) ($slide['overlay_opacity'] ?? 0.25))) ?>;"></div>
                        </div>
                        <div class="container-xl position-relative z-2">
                            <div class="sd-hero-card">
                                <?php if (!empty($slide['eyebrow_text'])): ?>
                                    <span class="sd-eyebrow d-inline-block mb-3 gsap-hero-stagger"><?= e($slide['eyebrow_text']) ?></span>
                                <?php endif; ?>
                                <h1 class="sd-hero-title mb-4 gsap-hero-stagger">
                                    <?= $sIdx === 0 ? e(get_setting('hero_headline_override', $slide['title'] ?: 'Every Celebration Deserves Its Own Beautiful Story.')) : e($slide['title']) ?>
                                </h1>
                                <?php if (!empty($slide['subtitle'])): ?>
                                    <p class="sd-hero-subtitle mb-4 pb-1 gsap-hero-stagger"><?= e($slide['subtitle']) ?></p>
                                <?php endif; ?>
                                <div class="d-flex flex-wrap gap-3 gsap-hero-stagger">
                                    <?php if (!empty($slide['cta_primary_text'])): ?>
                                        <a href="<?= e(base_url(ltrim((string) $slide['cta_primary_url'], '/'))) ?>" class="btn sd-btn-primary d-inline-flex align-items-center gap-2 px-4 py-3">
                                            <span><?= e($slide['cta_primary_text']) ?></span>
                                            <i data-lucide="arrow-right" class="sd-icon-sm"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($slide['cta_secondary_text'])): ?>
                                        <a href="<?= e(str_starts_with((string) $slide['cta_secondary_url'], '#') ? $slide['cta_secondary_url'] : base_url(ltrim((string) $slide['cta_secondary_url'], '/'))) ?>" class="btn sd-btn-outline px-4 py-3 bg-white bg-opacity-75">
                                            <?= e($slide['cta_secondary_text']) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="swiper-slide sd-hero-slide">
                    <div class="container-xl">
                        <div class="sd-hero-card">
                            <span class="sd-eyebrow d-inline-block mb-3">The Art of Celebrations</span>
                            <h1 class="sd-hero-title mb-4">Every Celebration Deserves Its Own Beautiful Story.</h1>
                            <p class="sd-hero-subtitle mb-4">From timeless Indian traditions to joyful modern celebrations, we create thoughtfully designed decoration experiences that turn your special moments into unforgettable memories.</p>
                            <div class="d-flex flex-wrap gap-3">
                                <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary px-4 py-3">Explore Our Creations</a>
                                <a href="<?= e(base_url('booking.php')) ?>" class="btn sd-btn-outline px-4 py-3">Plan Your Celebration</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="sd-hero-controls">
            <div class="sd-hero-pagination swiper-pagination position-static w-auto me-2"></div>
            <button type="button" class="sd-swiper-btn sd-hero-prev" aria-label="Previous slide">
                <i data-lucide="arrow-left" class="sd-icon-sm"></i>
            </button>
            <button type="button" class="sd-swiper-btn sd-hero-next" aria-label="Next slide">
                <i data-lucide="arrow-right" class="sd-icon-sm"></i>
            </button>
        </div>
    </div>
</section>

<!-- 2. EVENT CATEGORY SHOWCASE -->
<section class="py-6 py-lg-7">
    <div class="container-xl">
        <div class="row align-items-end mb-5 g-3" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Celebration Suites</span>
                <h2 class="sd-section-title mb-2">Curated by Occasion</h2>
                <p class="sd-section-subtitle mb-0">
                    From sunlit phera mandaps and vibrant haldi courtyards to engagement rings, birthdays, and corporate galas—explore active collections.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-outline">View All Categories</a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach (array_slice($eventCategories, 0, 9) as $idx => $cat): ?>
                <?php $catTheme = get_celebration_theme((string) $cat['slug'], (string) $cat['name']); ?>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 70 ?>">
                    <a href="<?= e(base_url('event-details.php?slug=' . urlencode($cat['slug']))) ?>" class="text-decoration-none text-reset">
                        <article class="sd-card-editorial sd-cat-card <?= e($catTheme['class']) ?>">
                            <div class="sd-card-media">
                                <img src="<?= e(asset_url($cat['cover_image'] ?: 'assets/images/events/cat-wedding.jpg')) ?>" alt="<?= e($cat['name']) ?>" loading="lazy">
                                <span class="sd-tag-pill"><?= (int) $cat['designs_count'] ?> Designs</span>
                            </div>
                            <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="small sd-cat-accent fw-semibold d-inline-flex align-items-center gap-1">
                                            <i data-lucide="<?= e($cat['icon_name'] ?: 'sparkles') ?>" class="sd-icon-xs"></i>
                                            <?= e($catTheme['label']) ?>
                                        </span>
                                        <?php if ($cat['starting_price'] !== null): ?>
                                            <span class="sd-price-badge">From <?= e(format_inr((float) $cat['starting_price'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="font-editorial fs-3 mb-2 text-espresso"><?= e($cat['name']) ?></h3>
                                    <p class="small text-muted-ink mb-0"><?= e($cat['tagline']) ?></p>
                                </div>
                                <div class="pt-3 mt-3 border-top sd-border-subtle d-flex justify-content-between align-items-center small fw-semibold text-espresso">
                                    <span>Explore Collection</span>
                                    <i data-lucide="arrow-up-right" class="sd-icon-xs sd-cat-accent"></i>
                                </div>
                            </div>
                        </article>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. OWNER INTRODUCTION SECTION (CMS-Editable via Admin -> Website Management) -->
<section class="py-6 py-lg-7 sd-owner-section" id="founder-story">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-5 sd-reveal">
                <div class="sd-owner-frame">
                    <svg class="sd-corner-ornament sd-corner-tl" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M2 22V2H22M6 16C6 9 9 6 16 6" stroke="currentColor" stroke-width="1.3"/></svg>
                    <svg class="sd-corner-ornament sd-corner-br" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M2 22V2H22M6 16C6 9 9 6 16 6" stroke="currentColor" stroke-width="1.3"/></svg>
                    <div class="sd-owner-frame-inner">
                        <?php if ($ownerStory['owner_photo'] !== ''): ?>
                            <img src="<?= e(asset_url($ownerStory['owner_photo'])) ?>" alt="<?= e($ownerStory['owner_name']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="sd-owner-placeholder">
                                <div class="sd-owner-monogram-lg">SD</div>
                                <div class="font-editorial fs-3 text-espresso mb-1"><?= e($ownerStory['owner_name']) ?></div>
                                <div class="small text-muted-ink mb-3"><?= e($ownerStory['owner_role']) ?></div>
                                <div class="small text-champagne-dark">Founder portrait editable in Admin Website CMS</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 sd-reveal">
                <span class="sd-eyebrow d-block mb-2">Founder&rsquo;s Note</span>
                <h2 class="sd-section-title mb-2"><?= e($ownerStory['section_title']) ?></h2>
                <p class="font-editorial fs-3 text-champagne-dark mb-3"><?= e($ownerStory['section_subtitle']) ?></p>
                <div class="sd-ornament-divider ms-0" style="max-width: 180px;"><span class="sd-ornament-diamond"></span></div>
                <div class="text-muted-ink mb-4" style="font-size: 1.01rem; line-height: 1.75;">
                    <?php
                    $paragraphs = preg_split("/\r\n\r\n|\n\n/", trim($ownerStory['owner_story'])) ?: [];
                    foreach ($paragraphs as $para):
                        if (trim($para) === '') continue;
                    ?>
                        <p class="mb-3"><?= nl2br(e(trim($para))) ?></p>
                    <?php endforeach; ?>
                </div>
                <div class="pt-3 border-top sd-border-subtle d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3">
                    <div>
                        <p class="sd-owner-signature mb-1">&ldquo;<?= e($ownerStory['owner_closing']) ?>&rdquo;</p>
                        <div class="small fw-semibold text-espresso">
                            &mdash; <?= e($ownerStory['owner_name']) ?><?= $ownerStory['owner_role'] !== '' ? ', ' . e($ownerStory['owner_role']) : '' ?>
                        </div>
                    </div>
                    <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="btn sd-btn-outline btn-sm flex-shrink-0">Share Your Vision</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. FEATURED DECORATION DESIGNS -->
<section class="py-6 py-lg-7 bg-sand">
    <div class="container-xl">
        <div class="row align-items-end mb-5 g-3" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Signature Scenography</span>
                <h2 class="sd-section-title mb-2">Featured Decoration Designs</h2>
                <p class="sd-section-subtitle mb-0">
                    Each concept includes transparent starting investment ranges, structural inclusions, and direct in-design quote requests.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary">Browse All Designs</a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredDesigns as $idx => $design): ?>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 70 ?>">
                    <article class="sd-card-editorial">
                        <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="sd-card-media d-block">
                            <img src="<?= e(asset_url($design['primary_image'] ?: 'assets/images/hero/hero-mandap.jpg')) ?>" alt="<?= e($design['title']) ?>" loading="lazy">
                            <?php if (!empty($design['style_tag'])): ?>
                                <span class="sd-tag-pill"><?= e($design['style_tag']) ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small text-muted-ink mb-1"><?= e($design['category_name']) ?></div>
                                <h3 class="font-editorial fs-3 mb-2">
                                    <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="text-decoration-none text-espresso">
                                        <?= e($design['title']) ?>
                                    </a>
                                </h3>
                                <p class="small text-muted-ink mb-3"><?= e($design['subtitle']) ?></p>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-center py-2 border-top border-bottom sd-border-subtle mb-3">
                                    <span class="small text-muted-ink">Starting Investment</span>
                                    <span class="sd-price-badge">
                                        <?= e(format_inr((float) $design['base_price'])) ?>
                                        <?= $design['price_max'] !== null ? ' – ' . e(format_inr((float) $design['price_max'])) : '' ?>
                                    </span>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']))) ?>" class="btn sd-btn-outline btn-sm flex-grow-1">View Details</a>
                                    <a href="<?= e(base_url('design-details.php?slug=' . urlencode($design['slug']) . '#design-inquiry')) ?>" class="btn sd-btn-champagne btn-sm flex-grow-1">Get Quote</a>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. OUR DECORATION SERVICES & 7. POPULAR CITIES DISCOVERY -->
<section class="py-6 py-lg-7" id="city-discovery">
    <div class="container-xl">
        <div class="sd-city-discovery-box p-4 p-lg-5 mb-5" data-aos="fade-up">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="sd-eyebrow d-block mb-2">Popular Cities &amp; Local Discovery</span>
                    <h2 class="sd-section-title mb-2" id="cityDiscoveryTitle">
                        <?= $selectedCity ? 'Curated Services Available in ' . e($selectedCity['name']) : 'Select a City to Discover Available Services' ?>
                    </h2>
                    <p class="sd-section-subtitle mb-3" id="cityDiscoveryMeta">
                        <?= $selectedCity
                            ? e($selectedCity['tagline'] ?: ('Verified floral, stage & hospitality execution teams in ' . $selectedCity['name'] . ', ' . $selectedCity['state'] . '.'))
                            : 'Allow browser location detection with your permission or choose a celebration city below to view regional service availability.' ?>
                    </p>
                    <p class="small text-champagne fw-semibold d-none mb-2" id="discoveryGeoStatus"></p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                        <button type="button" class="btn sd-btn-primary d-inline-flex align-items-center gap-2" id="discoveryDetectBtn">
                            <i data-lucide="navigation" class="sd-icon-xs"></i>
                            <span>Detect My City</span>
                        </button>
                        <button type="button" class="btn sd-btn-outline d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#citySelectorModal">
                            <i data-lucide="search" class="sd-icon-xs"></i>
                            <span>All Cities (<?= count($allCities) ?>)</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Popular & Active City Chips -->
            <div class="d-flex flex-wrap align-items-center gap-2 pt-3 mt-3 border-top sd-border-subtle">
                <span class="small fw-semibold text-muted-ink me-1">Popular:</span>
                <?php foreach ($popularCities ?: $allCities as $city): ?>
                    <?php $activeChip = $selectedCity && $selectedCity['slug'] === $city['slug']; ?>
                    <button type="button"
                            class="sd-city-chip <?= $activeChip ? 'active' : '' ?>"
                            data-city-slug="<?= e($city['slug']) ?>">
                        <?= e($city['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="row align-items-end mb-4 g-3" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Our Decoration Services</span>
                <h3 class="font-editorial display-6 fw-semibold mb-0">Full-Spectrum Spatial &amp; Floral Craft</h3>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(base_url('services.php' . ($selectedCity ? '?city=' . urlencode($selectedCity['slug']) : ''))) ?>" class="text-decoration-none fw-semibold text-champagne-dark">
                    Explore Full Service Matrix &rarr;
                </a>
            </div>
        </div>

        <div class="row g-4" id="cityDiscoveryServices">
            <?php foreach (array_slice($services, 0, 6) as $idx => $srv): ?>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 70 ?>">
                    <article class="sd-card-editorial">
                        <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="sd-card-media d-block">
                            <img src="<?= e(asset_url($srv['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg')) ?>" alt="<?= e($srv['cover_image_alt'] ?: $srv['name']) ?>" loading="lazy">
                            <?php if ($selectedCity): ?>
                                <span class="sd-tag-pill"><?= e($selectedCity['name']) ?></span>
                            <?php elseif (!empty($srv['service_location'])): ?>
                                <span class="sd-tag-pill"><?= e($srv['service_location']) ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-champagne-dark d-inline-flex align-items-center gap-1 small fw-semibold">
                                        <i data-lucide="<?= e($srv['icon_name'] ?: 'sparkles') ?>" class="sd-icon-xs"></i>
                                        <?= e($srv['category_name'] ?: 'Celebration Decor') ?>
                                    </span>
                                    <span class="sd-price-badge">From <?= e(format_inr($srv['effective_price'] !== null ? (float) $srv['effective_price'] : null)) ?></span>
                                </div>
                                <h4 class="font-editorial fs-4 mt-1 mb-2">
                                    <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="text-espresso text-decoration-none">
                                        <?= e($srv['name']) ?>
                                    </a>
                                </h4>
                                <p class="small text-muted-ink mb-3"><?= e($srv['short_description']) ?></p>
                            </div>
                            <a href="<?= e(base_url('service-details.php?slug=' . urlencode($srv['slug']))) ?>" class="small fw-semibold text-champagne-dark text-decoration-none d-inline-flex align-items-center gap-1">
                                <span>Explore Service &amp; Inquire</span>
                                <i data-lucide="arrow-up-right" class="sd-icon-xs"></i>
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. WHY CHOOSE SUSHIL DECOR -->
<section class="py-6 py-lg-7 bg-sand">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="position-relative rounded-4 overflow-hidden shadow-sm">
                    <img src="<?= e(asset_url('assets/images/designs/design-ivory-garden.jpg')) ?>" alt="Curated outdoor floral wedding aisle" class="img-fluid w-100" style="aspect-ratio: 4/3; object-fit: cover;" loading="lazy">
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <span class="sd-eyebrow d-block mb-2">The Sushil Decor Standard</span>
                <h2 class="sd-section-title mb-3"><?= e(get_setting('why_choose_title', 'Quiet Luxury, Verified Craftsmanship & Transparent Execution')) ?></h2>
                <p class="text-muted-ink mb-4">
                    Sushil Decor protects design integrity and host privacy—curating every aesthetic concept centrally while coordinating execution through audited regional partners.
                </p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-ivory border sd-border-subtle h-100">
                            <i data-lucide="shield-check" class="sd-icon-md text-champagne mb-2"></i>
                            <h3 class="font-editorial fs-4 mb-1">Vetted Execution Partners</h3>
                            <p class="small text-muted-ink mb-0">Verified regional studios matched strictly by city capability and event scale.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-ivory border sd-border-subtle h-100">
                            <i data-lucide="clock" class="sd-icon-md text-champagne mb-2"></i>
                            <h3 class="font-editorial fs-4 mb-1">60-Minute SLA Tracking</h3>
                            <p class="small text-muted-ink mb-0">Server-tracked partner response accountability ensures prompt, reliable proposals.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-ivory border sd-border-subtle h-100">
                            <i data-lucide="flower-2" class="sd-icon-md text-champagne mb-2"></i>
                            <h3 class="font-editorial fs-4 mb-1">Fresh Grade-A Botanicals</h3>
                            <p class="small text-muted-ink mb-0">Seasonal floral curation and architectural rigging safety standards.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-ivory border sd-border-subtle h-100">
                            <i data-lucide="indian-rupee" class="sd-icon-md text-champagne mb-2"></i>
                            <h3 class="font-editorial fs-4 mb-1">Clear Starting Ranges</h3>
                            <p class="small text-muted-ink mb-0">Indicative investment ranges displayed upfront for transparent planning.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. HOW OUR BOOKING PROCESS WORKS -->
<section class="py-6 py-lg-7">
    <div class="container-xl">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;" data-aos="fade-up">
            <span class="sd-eyebrow d-block mb-2">The Atelier Process</span>
            <h2 class="sd-section-title mb-2"><?= e(get_setting('how_it_works_title', 'From Vision to Venue in Four Seamless Steps')) ?></h2>
            <p class="text-muted-ink mb-0">Booking requests are reviewed by our concierge team for date and venue feasibility before confirmation.</p>
        </div>

        <div class="row g-4">
            <?php
            $steps = [
                ['01', 'compass', 'Select City & Design', 'Explore curated mandap, stage, or tablescape concepts filtered cleanly for your celebration city.'],
                ['02', 'file-text', 'Submit Inquiry or Request', 'Share your event date, guest count, venue location, and preferred budget band.'],
                ['03', 'phone-call', 'Concierge Review & Match', 'Our team reviews availability and coordinates tailored proposals from vetted city partners.'],
                ['04', 'award', 'Confirmed Execution', 'Finalize design details directly with our concierge and enjoy seamless on-site delivery.'],
            ];
            foreach ($steps as $idx => [$num, $icon, $title, $desc]): ?>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $idx * 70 ?>">
                    <div class="sd-step-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="sd-step-num"><?= $num ?></div>
                            <i data-lucide="<?= $icon ?>" class="sd-icon-md text-champagne"></i>
                        </div>
                        <h3 class="font-editorial fs-3 mb-2"><?= e($title) ?></h3>
                        <p class="small text-muted-ink mb-0"><?= e($desc) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 8. FEATURED GALLERY (Editorial Image Grid + Lightbox) -->
<section class="py-6 py-lg-7 bg-sand">
    <div class="container-xl">
        <div class="row align-items-end mb-5 g-3" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Editorial Archive</span>
                <h2 class="sd-section-title mb-2">Featured Gallery</h2>
                <p class="sd-section-subtitle mb-0">Sunlit courtyards, botanical table runners, and architectural floral installations.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(base_url('gallery.php')) ?>" class="btn sd-btn-outline">Open Full Gallery</a>
            </div>
        </div>

        <div class="sd-gallery-masonry" data-aos="fade-up">
            <?php
            $tileClasses = ['tile-wide', 'tile-tall', 'tile-third', 'tile-third', 'tile-third', 'tile-wide'];
            foreach (array_slice($galleryImages, 0, 5) as $idx => $img):
                $cls = $tileClasses[$idx] ?? 'tile-third';
            ?>
                <a href="#galleryLightboxModal"
                   data-bs-toggle="modal"
                   data-img-src="<?= e(asset_url($img['image_path'])) ?>"
                   data-img-title="<?= e($img['title']) ?>"
                   data-img-caption="<?= e($img['caption']) ?>"
                   class="sd-gallery-tile <?= e($cls) ?> text-decoration-none">
                    <img src="<?= e(asset_url($img['image_path'])) ?>" alt="<?= e($img['title']) ?>" loading="lazy">
                    <div class="sd-gallery-caption">
                        <span class="small text-uppercase tracking-wider opacity-75 d-block"><?= e($img['category_name']) ?></span>
                        <h3 class="font-editorial fs-4 mb-0 text-white"><?= e($img['title']) ?></h3>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 10. FREQUENTLY ASKED QUESTIONS -->
<section class="py-6 py-lg-7">
    <div class="container-xl" style="max-width: 900px;">
        <div class="text-center mb-5" data-aos="fade-up">
            <span class="sd-eyebrow d-block mb-2">Helpful Answers</span>
            <h2 class="sd-section-title mb-2">Frequently Asked Questions</h2>
            <p class="text-muted-ink mb-0">Clear answers about custom quotes, booking request reviews, and city coverage.</p>
        </div>

        <div class="accordion sd-faq-accordion" id="homeFaqAccordion" data-aos="fade-up">
            <?php foreach ($faqs as $fIdx => [$q, $a]): ?>
                <div class="accordion-item border sd-border-subtle rounded-3 mb-3 overflow-hidden bg-white">
                    <h3 class="accordion-header">
                        <button class="accordion-button <?= $fIdx > 0 ? 'collapsed' : '' ?> fw-semibold bg-white text-espresso shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse<?= $fIdx ?>">
                            <?= e($q) ?>
                        </button>
                    </h3>
                    <div id="faqCollapse<?= $fIdx ?>" class="accordion-collapse collapse <?= $fIdx === 0 ? 'show' : '' ?>" data-bs-parent="#homeFaqAccordion">
                        <div class="accordion-body small text-muted-ink pt-0">
                            <?= e($a) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 11. STRONG INQUIRY & BOOKING CTA -->
<section class="py-6 py-lg-7 pt-0">
    <div class="container-xl">
        <div class="sd-cta-panel p-4 p-md-5 p-lg-6" data-aos="zoom-in-up">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="sd-eyebrow d-block mb-2">Private Design Concierge</span>
                    <h2 class="sd-section-title mb-3"><?= e(get_setting('cta_title', 'Planning a Celebration? Let Our Design Concierge Curate Your Space.')) ?></h2>
                    <p class="text-muted-ink mb-0" style="max-width: 640px;">
                        <?= e(get_setting('cta_subtitle', 'Share your city, celebration date, and preferred aesthetic—our concierge reviews every brief and connects you with vetted regional execution teams.')) ?>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex flex-column gap-2">
                        <a href="<?= e(base_url('contact.php' . ($selectedCity ? '?city=' . urlencode($selectedCity['slug']) : '') . '#contact-form')) ?>" class="btn sd-btn-primary py-3 px-4">
                            Contact Us for Quote
                        </a>
                        <a href="<?= e(base_url('booking.php' . ($selectedCity ? '?city=' . urlencode($selectedCity['slug']) : ''))) ?>" class="btn sd-btn-outline py-3 px-4 bg-white">
                            Submit Booking Request
                        </a>
                        <?php if ($waDigits !== ''): ?>
                            <a href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener noreferrer" class="btn sd-btn-ghost py-2 px-4 d-inline-flex align-items-center justify-content-center gap-2">
                                <i data-lucide="message-circle" class="sd-icon-xs"></i>
                                <span>Chat on WhatsApp</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Shared Lightbox Modal for Homepage Featured Gallery -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sd-modal-content border-0 overflow-hidden">
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3 bg-white rounded-circle p-2 shadow-sm" style="z-index: 6;" data-bs-dismiss="modal" aria-label="Close"></button>
                <button type="button" id="lightboxPrevBtn" class="sd-lightbox-nav sd-lightbox-prev" aria-label="Previous image">
                    <i data-lucide="chevron-left" class="sd-icon-sm"></i>
                </button>
                <button type="button" id="lightboxNextBtn" class="sd-lightbox-nav sd-lightbox-next" aria-label="Next image">
                    <i data-lucide="chevron-right" class="sd-icon-sm"></i>
                </button>
                <img src="" alt="Gallery preview" id="lightboxImage" class="img-fluid w-100" style="max-height: 75vh; object-fit: cover;">
                <div class="p-4 bg-white d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h5 class="font-editorial fs-3 mb-1" id="lightboxTitle"></h5>
                        <p class="small text-muted-ink mb-0" id="lightboxCaption"></p>
                    </div>
                    <span class="badge bg-sand text-espresso border rounded-pill px-3 py-2 small" id="lightboxCounter"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
