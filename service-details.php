<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/inquiry_handler.php';
start_secure_session();

$slug = trim((string) ($_GET['slug'] ?? ''));
$isAdminPreview = isset($_GET['preview']) && $_GET['preview'] === '1' && current_admin() !== null;
$service = $slug !== '' ? get_service_by_slug($slug, $isAdminPreview) : null;

if (!$service && $slug === '') {
    $allSrv = get_services(null, false);
    if (!empty($allSrv[0]['slug'])) {
        $service = get_service_by_slug((string) $allSrv[0]['slug'], $isAdminPreview);
    }
}

if (!$service) {
    http_response_code(404);
}

$selectedCity = get_selected_city();
$allCities = get_active_cities();
$inquiryResult = [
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

if ($service && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $inquiryResult = process_public_inquiry([
        'city_id'           => $selectedCity ? (string) $selectedCity['id'] : '',
        'event_category_id' => (string) ($service['event_category_id'] ?? ''),
        'service_id'        => (string) $service['id'],
    ], 'service-details.php', $allCities);
}

$formData = $inquiryResult['data'];
$errors = $inquiryResult['errors'];
$successRef = $inquiryResult['ok'] ? $inquiryResult['reference_code'] : null;

$pageKey = 'services';
$seoOverrides = [];
if ($service) {
    $kwList = array_filter([
        trim((string) ($service['seo_focus_keyword'] ?? '')),
        trim((string) ($service['seo_secondary_keywords'] ?? '')),
    ]);
    $seoTitle = trim((string) ($service['seo_title'] ?? '')) ?: ($service['name'] . ' | ' . get_setting('site_name', 'Sushil Decor'));
    $seoDesc = trim((string) ($service['seo_description'] ?? '')) ?: trim((string) ($service['short_description'] ?? ''));
    $ogImg = trim((string) ($service['og_image'] ?? '')) ?: ($service['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg');
    $canonical = trim((string) ($service['canonical_url'] ?? '')) ?: absolute_url('service-details.php?slug=' . rawurlencode((string) $service['slug']));

    $seoOverrides = [
        'meta_title'       => $seoTitle,
        'meta_description' => $seoDesc,
        'meta_keywords'    => implode(', ', $kwList),
        'og_title'         => trim((string) ($service['og_title'] ?? '')) ?: $seoTitle,
        'og_description'   => trim((string) ($service['og_description'] ?? '')) ?: $seoDesc,
        'og_image'         => $ogImg,
        'canonical_url'    => $canonical,
        'robots_directive' => $isAdminPreview && ($service['status'] ?? '') !== 'active'
            ? 'noindex, nofollow'
            : (trim((string) ($service['robots_directive'] ?? '')) ?: 'index, follow'),
    ];

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => absolute_url('services.php')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $service['name'], 'item' => $canonical],
    ];

    $serviceSchema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Service',
        'name'        => $service['name'],
        'description' => $seoDesc ?: $service['full_description'],
        'serviceType' => $service['name'],
        'url'         => $canonical,
        'image'       => absolute_url($service['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg'),
        'provider'    => [
            '@type'     => 'LocalBusiness',
            'name'      => get_setting('site_name', 'Sushil Decor'),
            'telephone' => get_setting('contact_phone', '+91 98200 45120'),
            'email'     => get_setting('contact_email', 'concierge@sushildecor.com'),
        ],
        'areaServed'  => [
            '@type' => 'Place',
            'name'  => $service['service_location'] ?: 'Ahmedabad, Gujarat',
        ],
    ];
    if ($service['starting_price'] !== null && (float) $service['starting_price'] > 0) {
        $serviceSchema['offers'] = [
            '@type'         => 'Offer',
            'priceCurrency' => 'INR',
            'price'         => number_format((float) $service['starting_price'], 2, '.', ''),
            'availability'  => 'https://schema.org/InStock',
        ];
    }

    $jsonLdBlocks = [
        [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ],
        $serviceSchema,
    ];

    if (!empty($service['faqs'])) {
        $jsonLdBlocks[] = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_map(static fn(array $faq) => [
                '@type'          => 'Question',
                'name'           => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $service['faqs']),
        ];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$service): ?>
    <section class="py-6">
        <div class="container-xl text-center">
            <h1 class="sd-section-title mb-3">Service Not Found</h1>
            <p class="text-muted-ink mb-4">This decoration service is currently unavailable or unpublished.</p>
            <a href="<?= e(base_url('services.php')) ?>" class="btn sd-btn-primary">Browse All Services</a>
        </div>
    </section>
<?php else: ?>
    <?php
    $coverPath = $service['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg';
    $coverAlt = trim((string) ($service['cover_image_alt'] ?? '')) ?: $service['name'];
    $gallery = $service['images'] ?: [['image_path' => $coverPath, 'alt_text' => $coverAlt, 'caption' => $service['name']]];
    $primarySrc = asset_url($gallery[0]['image_path'] ?: $coverPath);
    $primaryAlt = trim((string) ($gallery[0]['alt_text'] ?? '')) ?: $coverAlt;
    $locationLabel = trim((string) ($service['service_location'] ?? '')) ?: 'Ahmedabad, Gujarat';
    $waDigits = preg_replace('/\D/', '', get_setting('contact_whatsapp', '+919820045120'));
    ?>

    <?php if ($isAdminPreview && ($service['status'] ?? '') !== 'active'): ?>
        <div class="bg-dark text-white py-2 small text-center">
            <strong>Admin Draft Preview:</strong> This service is currently saved as <em>Draft</em> and is hidden from public visitors &amp; sitemap.
            <a href="<?= e(base_url('admin/services/index.php?edit=' . (int) $service['id'])) ?>" class="text-warning text-decoration-underline ms-2">Return to Editor</a>
        </div>
    <?php endif; ?>

    <section class="py-5">
        <div class="container-xl">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted-ink">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(base_url('services.php')) ?>" class="text-decoration-none text-muted-ink">Services</a></li>
                    <li class="breadcrumb-item active text-espresso"><?= e($service['name']) ?></li>
                </ol>
            </nav>

            <div class="row g-5 align-items-start">
                <!-- Left Column: Primary Featured Showcase & Thumbnails -->
                <div class="col-lg-7">
                    <div class="rounded-4 overflow-hidden border sd-border-subtle bg-white shadow-sm mb-3">
                        <img src="<?= e($primarySrc) ?>" alt="<?= e($primaryAlt) ?>" id="mainDesignImage" class="img-fluid w-100" style="aspect-ratio: 4/3; object-fit: cover;">
                    </div>
                    <?php if (count($gallery) > 1): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($gallery as $i => $img): ?>
                                <?php
                                $full = asset_url($img['image_path']);
                                $thumbAlt = trim((string) ($img['alt_text'] ?? '')) ?: $service['name'];
                                ?>
                                <button type="button" class="sd-thumb-btn <?= $i === 0 ? 'active' : '' ?>" data-full-src="<?= e($full) ?>">
                                    <img src="<?= e($full) ?>" alt="<?= e($thumbAlt) ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column: Service Summary, Investment & CTAs -->
                <div class="col-lg-5">
                    <div class="sd-form-card p-4 p-lg-5">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="sd-eyebrow"><?= e($service['category_name'] ?: 'Celebration Service') ?></span>
                            <span class="sd-badge-soft d-inline-flex align-items-center gap-1">
                                <i data-lucide="map-pin" class="sd-icon-xs"></i>
                                <?= e($locationLabel) ?>
                            </span>
                        </div>

                        <h1 class="font-editorial display-5 fw-semibold mb-2"><?= e($service['name']) ?></h1>
                        <?php if (!empty($service['short_description'])): ?>
                            <p class="text-muted-ink mb-4"><?= e($service['short_description']) ?></p>
                        <?php endif; ?>

                        <div class="p-3 rounded-3 bg-sand mb-4">
                            <div class="small text-muted-ink">Starting Package Investment</div>
                            <div class="font-editorial fs-2 fw-bold text-espresso">
                                <?= e(format_inr($service['starting_price'] !== null ? (float) $service['starting_price'] : null)) ?>
                            </div>
                            <div class="small text-muted-ink">Tailored to your venue size, floral palette, and date in <?= e($locationLabel) ?>.</div>
                        </div>

                        <?php if (!empty($service['cities'])): ?>
                            <div class="mb-4">
                                <div class="small text-muted-ink mb-2">Available Cities</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($service['cities'] as $sc): ?>
                                        <span class="sd-city-badge"><?= e($sc['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-grid gap-2">
                            <a href="#service-inquiry" class="btn sd-btn-primary py-3">
                                Request Proposal for <?= e($service['name']) ?>
                            </a>
                            <a href="<?= e(base_url('booking.php?service=' . urlencode($service['slug']))) ?>" class="btn sd-btn-outline py-3">
                                Reserve Date &amp; Check Availability
                            </a>
                            <?php if ($waDigits !== ''): ?>
                                <a href="https://wa.me/<?= e($waDigits) ?>?text=<?= rawurlencode('Hello Sushil Decor, I would like to inquire about ' . $service['name'] . ' (' . $locationLabel . ').') ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="btn sd-btn-soft py-2 d-inline-flex align-items-center justify-content-center gap-2">
                                    <i data-lucide="message-circle" class="sd-icon-xs"></i>
                                    <span>Discuss on WhatsApp</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Full Service Story / Overview -->
            <?php if (!empty($service['full_description'])): ?>
                <div class="mt-5 pt-4 border-top sd-border-subtle">
                    <span class="sd-eyebrow d-block mb-2">Service Overview</span>
                    <h2 class="font-editorial display-6 mb-3">Thoughtful Execution for <?= e($service['name']) ?></h2>
                    <div class="text-muted-ink" style="max-width: 820px; line-height: 1.8;">
                        <?= nl2br(e($service['full_description'])) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- What's Included, Key Features & Why Choose Us -->
            <?php if ($service['included_list'] !== [] || $service['features_list'] !== [] || $service['why_choose_list'] !== []): ?>
                <div class="mt-5 pt-4 border-top sd-border-subtle">
                    <div class="row g-4">
                        <?php if ($service['included_list'] !== []): ?>
                            <div class="col-lg-4">
                                <div class="sd-service-card h-100">
                                    <div class="sd-service-icon"><i data-lucide="layers" class="sd-icon-md"></i></div>
                                    <h2 class="font-editorial fs-3 mb-3">What&rsquo;s Included</h2>
                                    <ul class="list-unstyled small text-muted-ink mb-0">
                                        <?php foreach ($service['included_list'] as $incItem): ?>
                                            <li class="d-flex align-items-start gap-2 mb-2">
                                                <i data-lucide="check-circle-2" class="sd-icon-xs text-champagne-dark mt-1 flex-shrink-0"></i>
                                                <span><?= e($incItem) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($service['features_list'] !== []): ?>
                            <div class="col-lg-4">
                                <div class="sd-service-card h-100">
                                    <div class="sd-service-icon"><i data-lucide="sparkles" class="sd-icon-md"></i></div>
                                    <h2 class="font-editorial fs-3 mb-3">Key Features</h2>
                                    <ul class="list-unstyled small text-muted-ink mb-0">
                                        <?php foreach ($service['features_list'] as $featItem): ?>
                                            <li class="d-flex align-items-start gap-2 mb-2">
                                                <i data-lucide="star" class="sd-icon-xs text-champagne-dark mt-1 flex-shrink-0"></i>
                                                <span><?= e($featItem) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($service['why_choose_list'] !== []): ?>
                            <div class="col-lg-4">
                                <div class="sd-service-card h-100">
                                    <div class="sd-service-icon"><i data-lucide="shield-check" class="sd-icon-md"></i></div>
                                    <h2 class="font-editorial fs-3 mb-3">Why Choose Sushil Decor</h2>
                                    <ul class="list-unstyled small text-muted-ink mb-0">
                                        <?php foreach ($service['why_choose_list'] as $whyItem): ?>
                                            <li class="d-flex align-items-start gap-2 mb-2">
                                                <i data-lucide="award" class="sd-icon-xs text-champagne-dark mt-1 flex-shrink-0"></i>
                                                <span><?= e($whyItem) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Service Inspiration Gallery Grid (Lightbox Enabled) -->
            <?php if (count($gallery) > 1): ?>
                <div class="mt-5 pt-4 border-top sd-border-subtle">
                    <span class="sd-eyebrow d-block mb-2">Visual Inspiration</span>
                    <h2 class="font-editorial display-6 mb-4">Recent Styling &amp; Detail Views</h2>
                    <div class="row g-3">
                        <?php foreach ($gallery as $gImg): ?>
                            <?php
                            $gSrc = asset_url($gImg['image_path']);
                            $gAlt = trim((string) ($gImg['alt_text'] ?? '')) ?: $service['name'];
                            $gCap = trim((string) ($gImg['caption'] ?? '')) ?: $service['name'];
                            ?>
                            <div class="col-6 col-md-4">
                                <button type="button"
                                        class="btn p-0 border-0 w-100 text-start sd-gallery-tile sd-lightbox-trigger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#galleryLightboxModal"
                                        data-img-src="<?= e($gSrc) ?>"
                                        data-img-title="<?= e($service['name']) ?>"
                                        data-img-caption="<?= e($gCap) ?>">
                                    <img src="<?= e($gSrc) ?>" alt="<?= e($gAlt) ?>" class="img-fluid w-100 rounded-3" style="aspect-ratio: 4/3; object-fit: cover;" loading="lazy">
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Service FAQs -->
            <?php if (!empty($service['faqs'])): ?>
                <div class="mt-5 pt-4 border-top sd-border-subtle">
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-4">
                            <span class="sd-eyebrow d-block mb-2">Answers Before You Book</span>
                            <h2 class="font-editorial display-6 mb-2">Frequently Asked Questions</h2>
                            <p class="small text-muted-ink mb-0">Everything hosts commonly ask about planning <?= e($service['name']) ?> in <?= e($locationLabel) ?>.</p>
                        </div>
                        <div class="col-lg-8">
                            <div class="accordion sd-accordion" id="serviceFaqAccordion">
                                <?php foreach ($service['faqs'] as $fIdx => $faq): ?>
                                    <div class="accordion-item">
                                        <h3 class="accordion-header">
                                            <button class="accordion-button <?= $fIdx > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#sfaq<?= $fIdx ?>">
                                                <?= e($faq['question']) ?>
                                            </button>
                                        </h3>
                                        <div id="sfaq<?= $fIdx ?>" class="accordion-collapse collapse <?= $fIdx === 0 ? 'show' : '' ?>" data-bs-parent="#serviceFaqAccordion">
                                            <div class="accordion-body small text-muted-ink">
                                                <?= e($faq['answer']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Service Inquiry CTA Form -->
            <div class="mt-5 pt-5 border-top sd-border-subtle" id="service-inquiry">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="sd-form-card p-4 p-lg-5">
                            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                                <div>
                                    <span class="sd-eyebrow d-block mb-1">Custom Service Brief</span>
                                    <h2 class="font-editorial display-6 mb-1">Request Quote for &ldquo;<?= e($service['name']) ?>&rdquo;</h2>
                                    <p class="small text-muted-ink mb-0">Share your city, date, and venue requirements to receive a tailored proposal.</p>
                                </div>
                                <?php if ($service['starting_price'] !== null): ?>
                                    <span class="badge bg-sand text-espresso border px-3 py-2">
                                        From <?= e(format_inr((float) $service['starting_price'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($successRef !== null): ?>
                                <div class="sd-celebration-card p-4 p-md-5 text-center" data-sd-celebrate="1" role="status" aria-live="polite">
                                    <div class="sd-check-circle mx-auto mb-3">
                                        <svg class="sd-check-svg" width="26" height="26" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <span class="sd-eyebrow d-block mb-1">Service Inquiry Logged Successfully</span>
                                    <h3 class="font-editorial fs-2 mb-2 text-espresso">Your celebration journey starts here!</h3>
                                    <p class="small text-muted-ink mb-2">Thank you for choosing Sushil Decor. We&rsquo;ve received your inquiry for <strong><?= e($service['name']) ?></strong> and will connect with you shortly.</p>
                                    <p class="mb-3">Reference Number: <strong><?= e($successRef) ?></strong></p>
                                    <a href="<?= e(base_url('services.php')) ?>" class="btn sd-btn-primary btn-sm">Explore More Services</a>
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

                                <form method="post" action="service-details.php?slug=<?= e(urlencode($service['slug'])) ?>#service-inquiry" enctype="multipart/form-data" class="sd-validate-form" novalidate>
                                    <?= csrf_field() ?>
                                    <div class="sd-honeypot-field" aria-hidden="true">
                                        <label for="website_hp_service">Leave this field empty</label>
                                        <input type="text" name="website_hp" id="website_hp_service" tabindex="-1" autocomplete="off">
                                    </div>
                                    <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                                    <input type="hidden" name="event_category_id" value="<?= (int) ($service['event_category_id'] ?? 0) ?>">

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
                                            <input type="number" name="guest_count" min="10" max="10000" value="<?= e($formData['guest_count']) ?>" class="form-control sd-form-control" placeholder="e.g. 150">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Target Budget Range</label>
                                            <select name="estimated_budget" class="form-select sd-form-control">
                                                <option value="">-- Select Range --</option>
                                                <?php foreach (['₹8,000 – ₹25,000', '₹25,000 – ₹60,000', '₹60,000 – ₹1,25,000', '₹1,25,000 – ₹2,50,000', '₹2,50,000+'] as $b): ?>
                                                    <option value="<?= e($b) ?>" <?= $formData['estimated_budget'] === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Venue Name / Area</label>
                                            <input type="text" name="venue_address" value="<?= e($formData['venue_address']) ?>" class="form-control sd-form-control" placeholder="e.g. Sindhu Bhavan Road, Satellite, Hotel Lawn">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Requirements &amp; Colour Preferences</label>
                                            <textarea name="message" rows="3" class="form-control sd-form-control" placeholder="Theme preferences, stage size, timings..."><?= e($formData['message']) ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-semibold">Venue / Inspiration Photo (Optional, JPG/PNG/WebP max 5MB)</label>
                                            <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control sd-form-control">
                                        </div>
                                        <div class="col-12 pt-2">
                                            <p class="small text-muted-ink mb-2">
                                                Submitting agrees to our <a href="<?= e(base_url('privacy-policy.php')) ?>" class="text-champagne-dark">Privacy Policy</a> and <a href="<?= e(base_url('terms.php')) ?>" class="text-champagne-dark">Terms of Service</a>.
                                            </p>
                                            <button type="submit" class="btn sd-btn-primary px-5 py-3">Submit Service Inquiry</button>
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

