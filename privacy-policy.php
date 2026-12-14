<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'privacy';
$seoOverrides = [
    'meta_title'       => 'Privacy Policy | ' . get_setting('site_name', 'Sushil Decor'),
    'meta_description' => 'Learn how Sushil Decor collects, protects, and uses customer inquiry and booking request information.',
];
$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Privacy Policy', 'item' => absolute_url('privacy-policy.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <span class="sd-eyebrow d-block mb-2">Legal &amp; Privacy</span>
        <h1 class="sd-section-title mb-2">Privacy Policy</h1>
        <p class="sd-section-subtitle mb-0">How we handle your inquiry details, location permission, and event brief confidentiality.</p>
    </div>
</section>

<section class="py-6">
    <div class="container-xl" style="max-width: 860px;">
        <div class="sd-form-card p-4 p-lg-5 d-grid gap-4">
            <div>
                <h2 class="font-editorial fs-3 mb-2">1. Information We Collect</h2>
                <p class="small text-muted-ink mb-0">When you submit an event inquiry or booking request, we collect your name, phone number, WhatsApp number, optional email address, celebration city, event date, venue details, and optional moodboard image attachments strictly to prepare decoration proposals.</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">2. Location &amp; City Selection</h2>
                <p class="small text-muted-ink mb-0">Browser geolocation is requested only when you explicitly click to detect your city. Coordinates are processed server-side solely to match an active service city and are never sold or shared with advertisers.</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">3. Private Partner Routing</h2>
                <p class="small text-muted-ink mb-0">Your brief is reviewed by our concierge and shared selectively with vetted execution partners serving your celebration city. Your contact details are never published on public pages.</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">4. Contact &amp; Data Requests</h2>
                <p class="small text-muted-ink mb-0">To update or remove an inquiry or booking request, contact our concierge desk at <strong><?= e(get_setting('contact_email', 'concierge@sushildecor.com')) ?></strong>.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

