<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'terms';
$seoOverrides = [
    'meta_title'       => 'Terms & Conditions | ' . get_setting('site_name', 'Sushil Decor'),
    'meta_description' => 'Terms governing decoration inquiries, booking requests, and service availability on Sushil Decor.',
];
$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Terms & Conditions', 'item' => absolute_url('terms.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <span class="sd-eyebrow d-block mb-2">Platform Guidelines</span>
        <h1 class="sd-section-title mb-2">Terms &amp; Conditions</h1>
        <p class="sd-section-subtitle mb-0">Clear terms covering catalog estimates, booking requests, and event execution coordination.</p>
    </div>
</section>

<section class="py-6">
    <div class="container-xl" style="max-width: 860px;">
        <div class="sd-form-card p-4 p-lg-5 d-grid gap-4">
            <div>
                <h2 class="font-editorial fs-3 mb-2">1. Indicative Pricing &amp; Custom Proposals</h2>
                <p class="small text-muted-ink mb-0">Starting prices listed on decoration designs and services are indicative estimates. Final quotations depend on venue dimensions, seasonal floral availability, city logistics, and custom structural specifications.</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">2. Booking Requests Are Not Automatic Confirmations</h2>
                <p class="small text-muted-ink mb-0">Submitting a booking request through our website submits your event date and requirements for review. A booking is confirmed only after our concierge team verifies date and venue feasibility and communicates confirmation directly with you.</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">3. City &amp; Venue Suitability</h2>
                <p class="small text-muted-ink mb-0">Service availability varies by city and venue rules (such as rigging permissions, setup window duration, and indoor/outdoor weather requirements).</p>
            </div>
            <div>
                <h2 class="font-editorial fs-3 mb-2">4. Concierge Assistance</h2>
                <p class="small text-muted-ink mb-0">Questions regarding these terms may be directed to <strong><?= e(get_setting('contact_email', 'concierge@sushildecor.com')) ?></strong> or <strong><?= e(get_setting('contact_phone', '+91 98200 45120')) ?></strong>.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

