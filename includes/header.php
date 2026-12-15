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
if (!empty($_GET['slug']) && in_array($currentScript, ['event-details.php', 'design-details.php', 'service-details.php'], true)) {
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
<?php if ($pageKey === 'home'): ?>
<!-- Signature Floating Celebration Atmosphere (strictly behind content, pointer-events: none) -->
<div class="sd-atmosphere-layer" id="sdAtmosphereLayer" aria-hidden="true">
    <!-- Shared Translucent Indian Celebration Balloon Gradients -->
    <svg width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden;" focusable="false">
        <defs>
            <radialGradient id="sdBalChampagne" cx="34%" cy="26%" r="70%">
                <stop offset="0%" stop-color="#FFFDF9" stop-opacity="0.95"/>
                <stop offset="52%" stop-color="#E7C98B" stop-opacity="0.74"/>
                <stop offset="100%" stop-color="#B89152" stop-opacity="0.68"/>
            </radialGradient>
            <radialGradient id="sdBalIvory" cx="34%" cy="26%" r="70%">
                <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.96"/>
                <stop offset="58%" stop-color="#F8F0E5" stop-opacity="0.80"/>
                <stop offset="100%" stop-color="#D8BE9A" stop-opacity="0.66"/>
            </radialGradient>
            <radialGradient id="sdBalBlush" cx="34%" cy="28%" r="70%">
                <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.94"/>
                <stop offset="56%" stop-color="#EBCFC8" stop-opacity="0.78"/>
                <stop offset="100%" stop-color="#D1958B" stop-opacity="0.68"/>
            </radialGradient>
            <radialGradient id="sdBalPeach" cx="34%" cy="28%" r="70%">
                <stop offset="0%" stop-color="#FFFDF9" stop-opacity="0.94"/>
                <stop offset="56%" stop-color="#F5D3BA" stop-opacity="0.76"/>
                <stop offset="100%" stop-color="#D89268" stop-opacity="0.66"/>
            </radialGradient>
            <radialGradient id="sdBalRose" cx="34%" cy="28%" r="70%">
                <stop offset="0%" stop-color="#FFF8F6" stop-opacity="0.92"/>
                <stop offset="56%" stop-color="#DFB1A9" stop-opacity="0.76"/>
                <stop offset="100%" stop-color="#A9573F" stop-opacity="0.65"/>
            </radialGradient>
            <radialGradient id="sdBalMarigold" cx="34%" cy="26%" r="70%">
                <stop offset="0%" stop-color="#FFFDF7" stop-opacity="0.94"/>
                <stop offset="56%" stop-color="#F5CF7A" stop-opacity="0.74"/>
                <stop offset="100%" stop-color="#E9A52B" stop-opacity="0.66"/>
            </radialGradient>
        </defs>
    </svg>

    <!-- 8 Varied Translucent Balloons (Small 46-50px, Medium 60-68px, Large 80-86px) -->
    <!-- 1. Left Large Champagne Gold -->
    <svg class="sd-balloon-float" style="left: 4%; --dur: 27s; --delay: -4s; --drift: 20px; --max-op: 0.78;" width="86" height="138" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="22" ry="28" fill="url(#sdBalChampagne)" stroke="#B89152" stroke-opacity="0.52" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23" rx="5.5" ry="10" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.68"/>
        <ellipse cx="42" cy="46" rx="2.5" ry="4" transform="rotate(15 42 46)" fill="#FFFFFF" fill-opacity="0.28"/>
        <polygon points="32,62 28,67 36,67" fill="#B89152" fill-opacity="0.62"/>
        <path d="M32 67 Q36 80 29 91 T33 103" stroke="#B89152" stroke-opacity="0.48" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 2. Right Medium Blush Pink -->
    <svg class="sd-balloon-float" style="left: 87%; --dur: 24s; --delay: -9s; --drift: -22px; --max-op: 0.75;" width="66" height="106" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27.5" fill="url(#sdBalBlush)" stroke="#C98A7B" stroke-opacity="0.48" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23.5" rx="5" ry="9" transform="rotate(-16 23.5 23.5)" fill="#FFFFFF" fill-opacity="0.66"/>
        <polygon points="32,61.5 28,66.5 36,66.5" fill="#C98A7B" fill-opacity="0.58"/>
        <path d="M32 66.5 Q28 80 35 91 T31 103" stroke="#B89152" stroke-opacity="0.45" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 3. Left-Center Small Light Marigold -->
    <svg class="sd-balloon-float sd-hide-mobile" style="left: 16%; --dur: 30s; --delay: 0.8s; --drift: 16px; --max-op: 0.72;" width="48" height="78" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27" fill="url(#sdBalMarigold)" stroke="#E9A52B" stroke-opacity="0.48" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23" rx="5" ry="8.5" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.66"/>
        <polygon points="32,61 28.5,66 35.5,66" fill="#E9A52B" fill-opacity="0.56"/>
        <path d="M32 66 Q35 79 30 91 T32 103" stroke="#B89152" stroke-opacity="0.44" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 4. Right-Center Large Warm Ivory -->
    <svg class="sd-balloon-float sd-hide-mobile" style="left: 75%; --dur: 29s; --delay: -14s; --drift: -16px; --max-op: 0.76;" width="80" height="128" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="22" ry="28" fill="url(#sdBalIvory)" stroke="#B89152" stroke-opacity="0.45" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23" rx="5.5" ry="9.5" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.74"/>
        <polygon points="32,62 28.5,67 35.5,67" fill="#B89152" fill-opacity="0.55"/>
        <path d="M32 67 Q29 80 35 91 T31 103" stroke="#B89152" stroke-opacity="0.44" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 5. Mid-Left Medium Soft Peach -->
    <svg class="sd-balloon-float sd-hide-mobile" style="left: 29%; --dur: 26s; --delay: 3.5s; --drift: 18px; --max-op: 0.72;" width="60" height="96" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27.5" fill="url(#sdBalPeach)" stroke="#D89268" stroke-opacity="0.45" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23.5" rx="5" ry="8.5" transform="rotate(-17 23.5 23.5)" fill="#FFFFFF" fill-opacity="0.65"/>
        <polygon points="32,61.5 28.5,66.5 35.5,66.5" fill="#D89268" fill-opacity="0.55"/>
        <path d="M32 66.5 Q36 80 29 91 T33 103" stroke="#B89152" stroke-opacity="0.44" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 6. Center-Right Small Muted Rose -->
    <svg class="sd-balloon-float" style="left: 62%; --dur: 32s; --delay: -6s; --drift: -14px; --max-op: 0.74;" width="46" height="74" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27" fill="url(#sdBalRose)" stroke="#A9573F" stroke-opacity="0.44" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23" rx="4.8" ry="8.5" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.62"/>
        <polygon points="32,61 28.5,66 35.5,66" fill="#A9573F" fill-opacity="0.52"/>
        <path d="M32 66 Q29 79 34 91 T31 103" stroke="#B89152" stroke-opacity="0.44" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 7. Far-Right Small Champagne Gold -->
    <svg class="sd-balloon-float sd-hide-mobile" style="left: 93%; --dur: 25s; --delay: 1.8s; --drift: -18px; --max-op: 0.74;" width="50" height="80" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27" fill="url(#sdBalChampagne)" stroke="#B89152" stroke-opacity="0.48" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23" rx="5" ry="8.5" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.66"/>
        <polygon points="32,61 28.5,66 35.5,66" fill="#B89152" fill-opacity="0.56"/>
        <path d="M32 66 Q35 80 29 91 T33 103" stroke="#B89152" stroke-opacity="0.45" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- 8. Mid-Center Medium Blush Pink -->
    <svg class="sd-balloon-float sd-hide-mobile" style="left: 44%; --dur: 33s; --delay: 6.2s; --drift: 14px; --max-op: 0.70;" width="68" height="110" viewBox="0 0 64 104" fill="none">
        <ellipse cx="32" cy="34" rx="21.5" ry="27.5" fill="url(#sdBalBlush)" stroke="#C98A7B" stroke-opacity="0.46" stroke-width="0.9"/>
        <ellipse cx="23.5" cy="23.5" rx="5" ry="9" transform="rotate(-16 23.5 23.5)" fill="#FFFFFF" fill-opacity="0.65"/>
        <polygon points="32,61.5 28,66.5 36,66.5" fill="#C98A7B" fill-opacity="0.55"/>
        <path d="M32 66.5 Q36 80 30 91 T32 103" stroke="#B89152" stroke-opacity="0.44" stroke-width="0.95" fill="none"/>
    </svg>

    <!-- Scroll-Reverse Signature Balloon (slightly larger 70x112, clearer translucent depth) -->
    <div class="sd-reverse-balloon" id="sdReverseBalloon">
        <svg width="70" height="112" viewBox="0 0 64 104" fill="none">
            <ellipse cx="32" cy="34" rx="22" ry="28" fill="url(#sdBalChampagne)" stroke="#B89152" stroke-opacity="0.56" stroke-width="0.95"/>
            <ellipse cx="23.5" cy="23" rx="5.5" ry="9.5" transform="rotate(-18 23.5 23)" fill="#FFFFFF" fill-opacity="0.72"/>
            <ellipse cx="42" cy="46" rx="2.5" ry="4" transform="rotate(15 42 46)" fill="#FFFFFF" fill-opacity="0.30"/>
            <polygon points="32,62 28,67 36,67" fill="#B89152" fill-opacity="0.65"/>
            <path d="M32 67 Q36 80 29 91 T33 103" stroke="#B89152" stroke-opacity="0.50" stroke-width="1" fill="none"/>
        </svg>
    </div>
</div>
<?php endif; ?>
<a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 px-3 py-2 bg-dark text-white rounded z-3" href="#mainContent">Skip to main content</a>

<!-- Subtle Top Concierge Strip -->
<div class="sd-topbar d-none d-lg-block">
    <div class="container-xl d-flex justify-content-between align-items-center py-1">
        <div class="d-flex align-items-center gap-3 small text-muted-ink">
            <span class="d-inline-flex align-items-center gap-1">
                <i data-lucide="sparkles" class="sd-icon-xs text-champagne"></i>
                The Art of Celebrations &mdash; Where Every Celebration Becomes a Beautiful Memory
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
                    <span class="sd-brand-sub d-none d-sm-block">The Art of Celebrations</span>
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

