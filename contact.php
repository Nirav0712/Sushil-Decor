<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/inquiry_handler.php';
start_secure_session();

$pageKey = 'contact';
$selectedCity = get_selected_city();
$allCities = get_active_cities();
$categories = get_event_categories(false);
$services = get_services(null, false);

$preCategorySlug = trim((string) ($_GET['category'] ?? ''));
$preServiceSlug = trim((string) ($_GET['service'] ?? ''));

$preCategoryId = '';
foreach ($categories as $c) {
    if ($c['slug'] === $preCategorySlug) {
        $preCategoryId = (string) $c['id'];
        break;
    }
}
$preServiceId = '';
foreach ($services as $s) {
    if ($s['slug'] === $preServiceSlug) {
        $preServiceId = (string) $s['id'];
        break;
    }
}

$result = process_public_inquiry([
    'city_id'           => $selectedCity ? (string) $selectedCity['id'] : '',
    'event_category_id' => $preCategoryId,
    'service_id'        => $preServiceId,
], 'contact.php', $allCities);

$formData = $result['data'];
$errors = $result['errors'];
$successRef = $result['ok'] ? $result['reference_code'] : null;

$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Contact & Inquiry', 'item' => absolute_url('contact.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <span class="sd-eyebrow d-block mb-2">Concierge &amp; Inquiry Desk</span>
        <h1 class="sd-section-title mb-2">Connect With Our Atelier</h1>
        <p class="sd-section-subtitle mb-0">Send us your celebration inquiry directly through our contact form, or connect with our partner onboarding desk.</p>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="phone" class="sd-icon-md"></i></div>
                    <h3 class="font-editorial fs-3 mb-2">Concierge Line</h3>
                    <p class="small text-muted-ink mb-2">Mon–Sun, 9:30 AM – 8:30 PM IST</p>
                    <div class="fw-semibold text-espresso"><?= e(get_setting('contact_phone', '+91 98200 45120')) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="mail" class="sd-icon-md"></i></div>
                    <h3 class="font-editorial fs-3 mb-2">Email Concierge</h3>
                    <p class="small text-muted-ink mb-2">For moodboards, venue floorplans &amp; press</p>
                    <div class="fw-semibold text-espresso"><?= e(get_setting('contact_email', 'concierge@sushildecor.com')) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sd-service-card">
                    <div class="sd-service-icon"><i data-lucide="map-pin" class="sd-icon-md"></i></div>
                    <h3 class="font-editorial fs-3 mb-2">Flagship Atelier</h3>
                    <p class="small text-muted-ink mb-2">By prior consultation appointment</p>
                    <div class="fw-semibold text-espresso"><?= e(get_setting('office_address', 'Atelier 14, Kala Ghoda Art Precinct, Fort, Mumbai 400001')) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-5 align-items-start" id="contact-form">
            <div class="col-lg-8">
                <div class="sd-form-card p-4 p-lg-5">
                    <span class="sd-eyebrow d-block mb-2">Direct Contact &amp; Decor Inquiry</span>
                    <h2 class="font-editorial display-6 mb-2">Send Us Your Celebration Brief</h2>
                    <p class="small text-muted-ink mb-4">Your inquiry creates a priority concierge brief for your selected city. Looking for a specific design? Open any design from <a href="<?= e(base_url('events.php')) ?>" class="text-champagne-dark fw-semibold">Designs &amp; Events</a> to inquire directly inside that design.</p>

                    <?php if ($successRef !== null): ?>
                        <div class="sd-celebration-card p-4 p-md-5 text-center" data-sd-celebrate="1" role="status" aria-live="polite">
                            <div class="sd-check-circle mx-auto mb-3">
                                <svg class="sd-check-svg" width="26" height="26" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <span class="sd-eyebrow d-block mb-1">Inquiry Received Successfully</span>
                            <h3 class="font-editorial fs-2 mb-2 text-espresso">Your celebration journey starts here!</h3>
                            <p class="small text-muted-ink mb-2">Thank you for choosing Sushil Decor. We&rsquo;ve received your request and will connect with you soon.</p>
                            <p class="mb-3">Your reference number is <strong><?= e($successRef) ?></strong>.</p>
                            <a href="<?= e(base_url('events.php')) ?>" class="btn sd-btn-primary btn-sm">Explore Decoration Designs</a>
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

                        <form method="post" action="contact.php#contact-form" enctype="multipart/form-data" class="sd-validate-form" novalidate>
                            <?= csrf_field() ?>
                            <div class="sd-honeypot-field" aria-hidden="true">
                                <label for="website_hp_contact">Leave this field empty</label>
                                <input type="text" name="website_hp" id="website_hp_contact" tabindex="-1" autocomplete="off">
                            </div>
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
                                    <input type="tel" name="customer_whatsapp" value="<?= e($formData['customer_whatsapp']) ?>" class="form-control sd-form-control" placeholder="Same as phone if left blank">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Email Address</label>
                                    <input type="email" name="customer_email" value="<?= e($formData['customer_email']) ?>" class="form-control sd-form-control">
                                </div>
                                <div class="col-md-6">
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
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Event Date</label>
                                    <input type="date" name="event_date" value="<?= e($formData['event_date']) ?>" min="<?= date('Y-m-d') ?>" class="form-control sd-form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Event Category</label>
                                    <select name="event_category_id" class="form-select sd-form-control">
                                        <option value="">-- Select Occasion --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= (int) $cat['id'] ?>" <?= $formData['event_category_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                                                <?= e($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Service Focus</label>
                                    <select name="service_id" class="form-select sd-form-control">
                                        <option value="">-- Optional Service --</option>
                                        <?php foreach ($services as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>" <?= $formData['service_id'] === (string) $s['id'] ? 'selected' : '' ?>>
                                                <?= e($s['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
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
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Venue Name / Location</label>
                                    <input type="text" name="venue_address" value="<?= e($formData['venue_address']) ?>" class="form-control sd-form-control" placeholder="Hotel, lawn, farmhouse, or residential venue">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Message &amp; Styling Brief</label>
                                    <textarea name="message" rows="4" class="form-control sd-form-control" placeholder="Share your celebration details, color palette, or requirements..."><?= e($formData['message']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Reference Image (Optional, JPG/PNG/WebP max 5MB)</label>
                                    <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control sd-form-control">
                                </div>
                                <div class="col-12 pt-2">
                                    <p class="small text-muted-ink mb-3">
                                        By submitting this inquiry, you agree to our
                                        <a href="<?= e(base_url('privacy-policy.php')) ?>" class="text-champagne-dark">Privacy Policy</a> and
                                        <a href="<?= e(base_url('terms.php')) ?>" class="text-champagne-dark">Terms of Service</a>.
                                    </p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn sd-btn-primary px-5 py-3">Send Inquiry via Contact Form</button>
                                        <?php $waDigits = preg_replace('/\D+/', '', (string) get_setting('contact_whatsapp', get_setting('contact_phone', ''))); ?>
                                        <?php if (strlen($waDigits) >= 10): ?>
                                            <a href="https://wa.me/<?= e($waDigits) ?>?text=<?= urlencode('Hello Sushil Decor, I would like to discuss event decoration.') ?>" target="_blank" rel="noopener noreferrer" class="btn sd-btn-outline px-4 py-3 d-inline-flex align-items-center gap-2">
                                                <i data-lucide="message-circle" class="sd-icon-xs"></i>
                                                Chat on WhatsApp
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="sd-form-card p-4 p-lg-5 bg-sand mb-4">
                    <span class="sd-eyebrow d-block mb-2">For Decoration Studios</span>
                    <h3 class="font-editorial fs-2 mb-3">Execution Partner Network</h3>
                    <p class="small text-muted-ink mb-4">Apply for a private Partner Company ID and receive priority city leads once verified by Super Admin.</p>
                    <div class="d-grid gap-2">
                        <a href="<?= e(base_url('company/register.php')) ?>" class="btn sd-btn-champagne">Register Company</a>
                        <a href="<?= e(base_url('company/login.php')) ?>" class="btn sd-btn-outline bg-white">Partner Login</a>
                    </div>
                </div>
                <div class="sd-service-card h-auto">
                    <span class="sd-eyebrow d-block mb-2">Need a Date Reservation?</span>
                    <h4 class="font-editorial fs-3 mb-2">Book Consultation</h4>
                    <p class="small text-muted-ink mb-3">Lock in your celebration date and time slot directly.</p>
                    <a href="<?= e(base_url('booking.php')) ?>" class="btn sd-btn-outline btn-sm">Go to Date Booking &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
