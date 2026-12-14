<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'about';
$citiesCount = count(get_active_cities());
$designsCount = count(get_decoration_designs(null, false, 200));
$categoriesCount = count(get_event_categories(false));

$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Us', 'item' => absolute_url('about.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="sd-eyebrow d-block mb-2">About Sushil Decor</span>
                <h1 class="sd-section-title mb-3">Architectural Florals &amp; Curated Execution Craftsmanship</h1>
                <p class="lead text-muted-ink mb-4">
                    Sushil Decor is a curated celebration scenography platform—pairing bright editorial design sensibility with regional execution across major Indian celebration destinations.
                </p>
                <div class="row g-3 pt-2">
                    <div class="col-4">
                        <div class="font-editorial display-5 fw-bold text-espresso"><?= $citiesCount ?></div>
                        <div class="small text-muted-ink">Active Service Cities</div>
                    </div>
                    <div class="col-4">
                        <div class="font-editorial display-5 fw-bold text-espresso"><?= $designsCount ?></div>
                        <div class="small text-muted-ink">Curated Designs</div>
                    </div>
                    <div class="col-4">
                        <div class="font-editorial display-5 fw-bold text-espresso"><?= $categoriesCount ?></div>
                        <div class="small text-muted-ink">Event Categories</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="rounded-4 overflow-hidden shadow-sm">
                    <img src="<?= e(asset_url('assets/images/gallery/gallery-entrance.jpg')) ?>"
                         alt="Sushil Decor sunlit palace courtyard floral walkway" class="img-fluid w-100" style="aspect-ratio: 4/5; object-fit: cover;">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="compass" class="sd-icon-md"></i></div>
                    <h2 class="font-editorial fs-3 mb-2">Design-First Curation</h2>
                    <p class="small text-muted-ink mb-0">Every mandap, stage, and tablescape in our catalog is curated for spatial proportion, daylight photography elegance, and structural safety.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="lock" class="sd-icon-md"></i></div>
                    <h2 class="font-editorial fs-3 mb-2">Private Partner Network</h2>
                    <p class="small text-muted-ink mb-0">Execution studios operate strictly inside a private, verified partner ecosystem—protecting host privacy and ensuring accountable quality standards.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="check-circle-2" class="sd-icon-md"></i></div>
                    <h2 class="font-editorial fs-3 mb-2">Concierge-Reviewed Bookings</h2>
                    <p class="small text-muted-ink mb-0">Every inquiry and booking request is reviewed with your celebration city and event date in mind before our team contacts you for confirmation.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
