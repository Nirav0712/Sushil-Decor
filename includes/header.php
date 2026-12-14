<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
start_secure_session();

$pageKey = $pageKey ?? 'home';
$seoOverrides = $seoOverrides ?? [];
$seo = get_seo_meta($pageKey, $seoOverrides);
$selectedCity = $selectedCity ?? get_selected_city();
$allCities = $allCities ?? get_active_cities();
$siteName = get_setting('site_name', 'Sushil Decor');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');

$defaultCanonicalPath = $currentScript === 'index.php' ? '' : $currentScript;
if (!empty($_GET['slug']) && in_array($currentScript, ['event-details.php', 'design-details.php'], true)) {
    $defaultCanonicalPath .= '?slug=' . rawurlencode((string) $_GET['slug']);
}
$canonicalUrl = !empty($seo['canonical_url']) ? (string) $seo['canonical_url'] : absolute_url($defaultCanonicalPath);
$ogImageUrl = str_starts_with((string) ($seo['og_image'] ?? ''), 'http')
    ? (string) $seo['og_image']
    : absolute_url($seo['og_image'] ?? 'assets/images/hero/hero-mandap.jpg');
$jsonLdBlocks = $jsonLdBlocks ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seo['meta_title']) ?></title>
    <meta name="description" content="<?= e($seo['meta_description']) ?>">
    <meta name="keywords" content="<?= e($seo['meta_keywords']) ?>">
    <meta name="robots" content="<?= e($seo['robots_directive']) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <meta property="og:title" content="<?= e($seo['og_title'] ?? $seo['meta_title']) ?>">
    <meta property="og:description" content="<?= e($seo['og_description'] ?? $seo['meta_description']) ?>">
    <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($seo['og_title'] ?? $seo['meta_title']) ?>">
    <meta name="twitter:description" content="<?= e($seo['og_description'] ?? $seo['meta_description']) ?>">
    <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">

    <?php foreach ($jsonLdBlocks as $schemaBlock): ?>
        <script type="application/ld+json"><?= json_encode($schemaBlock, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <?php endforeach; ?>

    <!-- Fonts: Editorial Serif + Geometric Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5, Swiper, AOS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <!-- Custom Bright Luxury Design System -->
    <link href="<?= e(asset_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="sd-body" data-base-url="<?= e(base_url()) ?>" data-selected-city="<?= e($selectedCity['slug'] ?? '') ?>">
<a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 px-3 py-2 bg-dark text-white rounded z-3" href="#mainContent">Skip to main content</a>

<!-- Subtle Top Concierge Strip -->
<div class="sd-topbar d-none d-lg-block">
    <div class="container-xl d-flex justify-content-between align-items-center py-1">
        <div class="d-flex align-items-center gap-3 small text-muted-ink">
            <span class="d-inline-flex align-items-center gap-1">
                <i data-lucide="sparkles" class="sd-icon-xs text-champagne"></i>
                Curated Bespoke Event Scenography Across India
            </span>
            <span class="opacity-25">|</span>
            <a href="tel:<?= e(preg_replace('/\s+/', '', get_setting('contact_phone', '+919820045120'))) ?>" class="sd-topbar-link">
                Concierge: <?= e(get_setting('contact_phone', '+91 98200 45120')) ?>
            </a>
        </div>
        <div class="d-flex align-items-center gap-3 small">
            <a href="<?= e(base_url('company/login.php')) ?>" class="sd-topbar-link">Partner Login</a>
            <span class="opacity-25">|</span>
            <a href="<?= e(base_url('company/register.php')) ?>" class="sd-topbar-link">Join as Execution Partner</a>
        </div>
    </div>
</div>

<!-- Main Sticky Header -->
<header class="sd-header sticky-top" id="mainHeader">
    <nav class="navbar navbar-expand-lg py-2 py-lg-3">
        <div class="container-xl">
            <a class="navbar-brand sd-brand d-flex align-items-center gap-2" href="<?= e(base_url('index.php')) ?>">
                <span class="sd-brand-monogram">SD</span>
                <span>
                    <span class="sd-brand-name d-block"><?= e($siteName) ?></span>
                    <span class="sd-brand-sub d-none d-sm-block">Atelier of Celebrations</span>
                </span>
            </a>

            <!-- City Selector Trigger (Visible on Mobile & Desktop) -->
            <div class="d-flex align-items-center gap-2 order-lg-3 ms-auto ms-lg-3">
                <button type="button"
                        class="btn sd-city-pill"
                        id="openCitySelectorBtn"
                        data-bs-toggle="modal"
                        data-bs-target="#citySelectorModal"
                        aria-label="Select event city">
                    <i data-lucide="map-pin" class="sd-icon-sm text-champagne"></i>
                    <span class="sd-city-pill-label" id="headerCityLabel">
                        <?= $selectedCity ? e($selectedCity['name']) : 'Select City' ?>
                    </span>
                    <i data-lucide="chevron-down" class="sd-icon-xs opacity-75"></i>
                </button>

                <a href="<?= e(base_url('booking.php')) ?>" class="btn sd-btn-primary d-none d-md-inline-flex align-items-center gap-2">
                    <span>Book Decor</span>
                    <i data-lucide="arrow-up-right" class="sd-icon-sm"></i>
                </a>

                <button class="navbar-toggler sd-toggler border-0 shadow-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-controls="mobileNavDrawer" aria-label="Toggle navigation">
                    <i data-lucide="menu" class="sd-icon-md"></i>
                </button>
            </div>

            <!-- Desktop Navigation -->
            <div class="collapse navbar-collapse justify-content-center order-lg-2" id="desktopNavbar">
                <ul class="navbar-nav gap-1 gap-xl-3 align-items-lg-center">
                    <li class="nav-item dropdown sd-nav-dropdown d-flex align-items-center">
                        <a class="nav-link sd-nav-link <?= in_array($currentScript, ['index.php', 'about.php'], true) ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Home</a>
                        <a class="nav-link sd-nav-link dropdown-toggle dropdown-toggle-split px-1" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Home submenu"></a>
                        <ul class="dropdown-menu sd-dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Home</a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= $currentScript === 'about.php' ? 'active' : '' ?>" href="<?= e(base_url('about.php')) ?>">About Our Atelier</a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sd-nav-link <?= in_array($currentScript, ['events.php', 'event-details.php', 'design-details.php'], true) ? 'active' : '' ?>" href="<?= e(base_url('events.php')) ?>">Designs &amp; Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sd-nav-link <?= $currentScript === 'services.php' ? 'active' : '' ?>" href="<?= e(base_url('services.php')) ?>">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sd-nav-link <?= $currentScript === 'gallery.php' ? 'active' : '' ?>" href="<?= e(base_url('gallery.php')) ?>">Gallery</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sd-nav-link <?= $currentScript === 'contact.php' ? 'active' : '' ?>" href="<?= e(base_url('contact.php')) ?>">Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<!-- Mobile Navigation Drawer -->
<div class="offcanvas offcanvas-end sd-offcanvas" tabindex="-1" id="mobileNavDrawer" aria-labelledby="mobileNavDrawerLabel">
    <div class="offcanvas-header border-bottom">
        <div class="d-flex align-items-center gap-2" id="mobileNavDrawerLabel">
            <span class="sd-brand-monogram">SD</span>
            <span class="sd-brand-name"><?= e($siteName) ?></span>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <ul class="nav flex-column gap-2 fs-5 font-editorial">
            <li class="nav-item">
                <div class="d-flex justify-content-between align-items-center">
                    <a class="nav-link sd-mobile-link flex-grow-1" href="<?= e(base_url('index.php')) ?>">Home</a>
                    <button class="btn btn-sm border-0 text-muted-ink" type="button" data-bs-toggle="collapse" data-bs-target="#mobileHomeSub" aria-expanded="true" aria-label="Toggle About submenu">
                        <i data-lucide="chevron-down" class="sd-icon-sm"></i>
                    </button>
                </div>
                <div class="collapse show ps-3" id="mobileHomeSub">
                    <a class="nav-link sd-mobile-link fs-6 text-muted-ink py-1" href="<?= e(base_url('about.php')) ?>">&mdash; About Our Atelier</a>
                </div>
            </li>
            <li class="nav-item"><a class="nav-link sd-mobile-link" href="<?= e(base_url('events.php')) ?>">Designs &amp; Events</a></li>
            <li class="nav-item"><a class="nav-link sd-mobile-link" href="<?= e(base_url('services.php')) ?>">Our Services</a></li>
            <li class="nav-item"><a class="nav-link sd-mobile-link" href="<?= e(base_url('gallery.php')) ?>">Inspiration Gallery</a></li>
            <li class="nav-item"><a class="nav-link sd-mobile-link" href="<?= e(base_url('booking.php')) ?>">Book Celebration</a></li>
            <li class="nav-item"><a class="nav-link sd-mobile-link" href="<?= e(base_url('contact.php')) ?>">Contact &amp; Inquiry</a></li>
        </ul>
        <div class="pt-4 border-top">
            <a href="<?= e(base_url('booking.php')) ?>" class="btn sd-btn-primary w-100 mb-2">Reserve Event Consultation</a>
            <div class="d-flex justify-content-between small text-muted-ink pt-2">
                <a href="<?= e(base_url('company/login.php')) ?>" class="text-decoration-none text-muted-ink">Partner Login</a>
                <a href="<?= e(base_url('admin/login.php')) ?>" class="text-decoration-none text-muted-ink">Admin Portal</a>
            </div>
        </div>
    </div>
</div>

<main id="mainContent">

