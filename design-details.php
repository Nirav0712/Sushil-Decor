<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/inquiry_handler.php';
start_secure_session();

$slug = trim((string) ($_GET['slug'] ?? ''));
$design = $slug !== '' ? get_design_by_slug($slug) : null;

if (!$design && $slug === '') {
    $featured = get_decoration_designs(null, true, 1);
    $design = !empty($featured[0]) ? get_design_by_slug($featured[0]['slug']) : null;
}

if (!$design) {
    http_response_code(404);
}

$selectedCity = get_selected_city();
$allCities = get_active_cities();
$designResult = [
    'ok'             => false,
    'reference_code' => null,
    'errors'         => [],
    'data'           => [
        'customer_name'     => '',
        'customer_email'    => '',
        'customer_phone'    => '',
        'customer_whatsapp' => '',
        'city_id'           => $selectedCity ? (string) $selectedCity['id'] : '',
        'event_date'        => '',
        'guest_count'       => '',
        'estimated_budget'  => '',
        'venue_address'     => '',
        'message'           => '',
    ],
];

if ($design && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $designResult = process_public_inquiry([
        'city_id'           => $selectedCity ? (string) $selectedCity['id'] : '',
        'event_category_id' => (string) $design['category_id'],
        'design_id'         => (string) $design['id'],
    ], 'design-details.php', $allCities);
}

$formData = $designResult['data'];
$errors = $designResult['errors'];
$successRef = $designResult['ok'] ? $designResult['reference_code'] : null;

$pageKey = 'events';
$seoOverrides = $design ? [
    'meta_title'       => $design['title'] . ' | Sushil Decor',
    'meta_description' => $design['subtitle'] ?: $design['description'],
    'og_image'         => $design['primary_image'] ?: 'assets/images/hero/hero-mandap.jpg',
] : [];

if ($design) {
    $jsonLdBlocks = [[
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $design['category_name'], 'item' => absolute_url('event-details.php?slug=' . urlencode($design['category_slug']))],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $design['title'], 'item' => absolute_url('design-details.php?slug=' . urlencode($design['slug']))],
        ],
    ]];
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$design): ?>
    <section class="py-6">
        <div class="container-xl text-center">
            <h1 class="sd-section-title mb-3">Design Concept Not Found</h1>
            <p class="text-muted-ink mb-4">This decoration concept is unavailable or has been archived.</p>
            <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary">Return to Catalog</a>
        </div>
    </section>
<?php else: ?>
    <?php
    $images = $design['images'] ?: [['image_path' => $design['primary_image'], 'alt_text' => $design['title']]];
    $primarySrc = asset_url($images[0]['image_path'] ?: 'assets/images/hero/hero-mandap.jpg');
    ?>
    <section class="py-5">
        <div class="container-xl">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted-ink">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(base_url('event-details.php?slug=' . urlencode($design['category_slug']))) ?>" class="text-decoration-none text-muted-ink"><?= e($design['category_name']) ?></a></li>
                    <li class="breadcrumb-item active text-espresso"><?= e($design['title']) ?></li>
                </ol>
            </nav>

            <div class="row g-5 align-items-start">
                <!-- Left Column: Multi-Image Showcase -->
                <div class="col-lg-7">
                    <div class="rounded-4 overflow-hidden border sd-border-subtle bg-white shadow-sm mb-3">
                        <img src="<?= e($primarySrc) ?>" alt="<?= e($design['title']) ?>" id="mainDesignImage" class="img-fluid w-100" style="aspect-ratio: 4/3; object-fit: cover;">
                    </div>
                    <?php if (count($images) > 1): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($images as $i => $img): ?>
                                <?php $full = asset_url($img['image_path']); ?>
                                <button type="button" class="sd-thumb-btn <?= $i === 0 ? 'active' : '' ?>" data-full-src="<?= e($full) ?>">
                                    <img src="<?= e($full) ?>" alt="<?= e($img['alt_text'] ?? $design['title']) ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column: Specs, Pricing & Booking CTAs -->
                <div class="col-lg-5">
                    <div class="sd-form-card p-4 p-lg-5">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="sd-eyebrow"><?= e($design['category_name']) ?></span>
                            <?php if (!empty($design['style_tag'])): ?>
                                <span class="sd-badge-soft"><?= e($design['style_tag']) ?></span>
                            <?php endif; ?>
                        </div>

                        <h1 class="font-editorial display-5 fw-semibold mb-2"><?= e($design['title']) ?></h1>
                        <p class="text-muted-ink mb-4"><?= e($design['subtitle']) ?></p>

                        <div class="p-3 rounded-3 bg-sand mb-4">
                            <div class="small text-muted-ink">Indicative Design Investment</div>
                            <div class="font-editorial fs-2 fw-bold text-espresso">
                                <?= e(format_inr((float) $design['base_price'])) ?>
                                <?= $design['price_max'] !== null ? ' – ' . e(format_inr((float) $design['price_max'])) : '' ?>
                            </div>
                            <div class="small text-muted-ink">Final quote tailored to venue dimensions, city &amp; seasonal florals.</div>
                        </div>

                        <div class="row g-3 small mb-4">
                            <?php if (!empty($design['setup_duration'])): ?>
                                <div class="col-6">
                                    <div class="text-muted-ink">Setup Duration</div>
                                    <div class="fw-semibold text-espresso"><?= e($design['setup_duration']) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($design['color_palette'])): ?>
                                <div class="col-6">
                                    <div class="text-muted-ink">Color Palette</div>
                                    <div class="fw-semibold text-espresso"><?= e($design['color_palette']) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($design['venue_suitability'])): ?>
                                <div class="col-12">
                                    <div class="text-muted-ink">Ideal Venues</div>
                                    <div class="fw-semibold text-espresso"><?= e($design['venue_suitability']) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <p class="small text-muted-ink mb-4"><?= e($design['description']) ?></p>

                        <div class="d-grid gap-2">
                            <a href="#design-inquiry" class="btn sd-btn-primary py-3">
                                Inquire About This Design
                            </a>
                            <a href="<?= e(base_url('booking.php?design=' . urlencode($design['slug']))) ?>" class="btn sd-btn-outline py-3">
                                Reserve Event Date &amp; Book
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inclusions Section -->
            <?php if (!empty($design['inclusions'])): ?>
                <div class="mt-5 pt-4 border-top sd-border-subtle">
                    <span class="sd-eyebrow d-block mb-2">What Is Included</span>
                    <h2 class="font-editorial display-6 mb-4">Production &amp; Styling Breakdown</h2>
                    <div class="row g-4">
                        <?php foreach ($design['inclusions'] as $inc): ?>
                            <div class="col-md-6 col-lg-3">
                                <div class="sd-service-card">
                                    <div class="sd-service-icon">
                                        <i data-lucide="<?= e($inc['icon_name'] ?: 'check-circle') ?>" class="sd-icon-md"></i>
                                    </div>
                                    <h5 class="font-editorial fs-4 mb-2"><?= e($inc['title']) ?></h5>
                                    <p class="small text-muted-ink mb-0"><?= e($inc['description']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Embedded Inquiry Form Directly Inside Selected Design -->
            <div class="mt-5 pt-5 border-top sd-border-subtle" id="design-inquiry">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="sd-form-card p-4 p-lg-5">
                            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                                <div>
                                    <span class="sd-eyebrow d-block mb-1">Design-Specific Proposal</span>
                                    <h2 class="font-editorial display-6 mb-1">Request Quote for &ldquo;<?= e($design['title']) ?>&rdquo;</h2>
                                    <p class="small text-muted-ink mb-0">Submit your city, event date, and customizations directly for this design.</p>
                                </div>
                                <span class="badge bg-sand text-espresso border px-3 py-2">
                                    <?= e(format_inr((float) $design['base_price'])) ?>
                                    <?= $design['price_max'] !== null ? ' – ' . e(format_inr((float) $design['price_max'])) : '' ?>
                                </span>
                            </div>

                            <?php if ($successRef !== null): ?>
                                <div class="sd-celebration-card p-4 p-md-5 text-center" data-sd-celebrate="1" role="status" aria-live="polite">
                                    <div class="sd-check-circle mx-auto mb-3">
                                        <svg class="sd-check-svg" width="26" height="26" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <span class="sd-eyebrow d-block mb-1">Design Inquiry Logged Successfully</span>
                                    <h3 class="font-editorial fs-2 mb-2 text-espresso">Your celebration journey starts here!</h3>
                                    <p class="small text-muted-ink mb-2">Thank you for choosing Sushil Decor. We&rsquo;ve received your request for <strong><?= e($design['title']) ?></strong> and will connect with you soon.</p>
                                    <p class="mb-3">Reference Number: <strong><?= e($successRef) ?></strong></p>
                                    <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary btn-sm">Browse More Designs</a>
                                </div>
                            <?php else: ?>
                                <?php if ($errors !== []): ?>
                                    <div class="alert alert-danger rounded-3">
                                        <ul class="mb-0 ps-3 small">
                                            <?php foreach ($errors as $err): ?>
                                                <li><?= e($err) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <form method="post" action="design-details.php?slug=<?= e(urlencode($design['slug'])) ?>#design-inquiry" enctype="multipart/form-data" class="sd-validate-form" novalidate>
                                    <?= csrf_field() ?>
                                    <div class="sd-honeypot-field" aria-hidden="true">
                                        <label for="website_hp_design">Leave this field empty</label>
                                        <input type="text" name="website_hp" id="website_hp_design" tabindex="-1" autocomplete="off">
                                    </div>
                                    <input type="hidden" name="design_id" value="<?= (int) $design['id'] ?>">
                                    <input type="hidden" name="event_category_id" value="<?= (int) $design['category_id'] ?>">

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Full Name *</label>
                                            <input type="text" name="customer_name" value="<?= e($formData['customer_name']) ?>" class="form-control sd-form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Phone Number *</label>
                                            <input type="tel" name="customer_phone" value="<?= e($formData['customer_phone']) ?>" class="form-control sd-form-control" placeholder="+91 98XXXXXXXX" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">WhatsApp Number</label>
                                            <input type="tel" name="customer_whatsapp" value="<?= e($formData['customer_whatsapp']) ?>" class="form-control sd-form-control" placeholder="Same as phone if blank">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Email Address</label>
                                            <input type="email" name="customer_email" value="<?= e($formData['customer_email']) ?>" class="form-control sd-form-control">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">Celebration City *</label>
                                            <select name="city_id" class="form-select sd-form-control" required>
                                                <option value="">-- Choose City --</option>
                                                <?php foreach ($allCities as $c): ?>
                                                    <option value="<?= (int) $c['id'] ?>" <?= $formData['city_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                                                        <?= e($c['name']) ?> (<?= e($c['state']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">Event Date</label>
                                            <input type="date" name="event_date" value="<?= e($formData['event_date']) ?>" min="<?= date('Y-m-d') ?>" class="form-control sd-form-control">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold">Estimated Guests</label>
                                            <input type="number" name="guest_count" min="10" max="10000" value="<?= e($formData['guest_count']) ?>" class="form-control sd-form-control" placeholder="e.g. 250">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Target Budget Range</label>
                                            <select name="estimated_budget" class="form-select sd-form-control">
                                                <option value="">-- Select Range --</option>
                                                <?php foreach (['₹25,000 – ₹60,000', '₹60,000 – ₹1,25,000', '₹1,25,000 – ₹2,50,000', '₹2,50,000 – ₹5,00,000', '₹5,00,000+'] as $b): ?>
                                                    <option value="<?= e($b) ?>" <?= $formData['estimated_budget'] === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Venue Name / Location</label>
                                            <input type="text" name="venue_address" value="<?= e($formData['venue_address']) ?>" class="form-control sd-form-control" placeholder="Hotel, lawn, resort, or residence">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Customizations &amp; Notes</label>
                                            <textarea name="message" rows="3" class="form-control sd-form-control" placeholder="Color palette tweaks, stage sizing, floral preferences..."><?= e($formData['message']) ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Venue / Reference Photo (Optional, JPG/PNG/WebP max 5MB)</label>
                                            <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control sd-form-control">
                                        </div>
                                        <div class="col-12 pt-2">
                                            <p class="small text-muted-ink mb-2">
                                                Submitting agrees to our <a href="<?= e(base_url('privacy-policy.php')) ?>" class="text-champagne-dark">Privacy Policy</a> and <a href="<?= e(base_url('terms.php')) ?>" class="text-champagne-dark">Terms of Service</a>.
                                            </p>
                                            <button type="submit" class="btn sd-btn-primary px-5 py-3">Submit Design Inquiry</button>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
