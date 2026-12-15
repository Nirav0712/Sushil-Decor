<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/services/LeadDistributionService.php';
start_secure_session();

$pageKey = 'booking';
$selectedCity = get_selected_city();
$allCities = get_active_cities();
$categories = get_event_categories(false);
$designs = get_decoration_designs(null, false, 100);

$preDesignSlug = trim((string) ($_GET['design'] ?? ''));
$preServiceSlug = trim((string) ($_GET['service'] ?? ''));
$preDesignId = '';
$preCatId = '';
foreach ($designs as $d) {
    if ($d['slug'] === $preDesignSlug) {
        $preDesignId = (string) $d['id'];
        $preCatId = (string) $d['category_id'];
        break;
    }
}
if ($preCatId === '' && $preServiceSlug !== '') {
    $preService = get_service_by_slug($preServiceSlug, false);
    if ($preService && !empty($preService['event_category_id'])) {
        $preCatId = (string) $preService['event_category_id'];
    }
}

$errors = [];
$bookingCode = null;
$form = [
    'customer_name'        => '',
    'customer_email'       => '',
    'customer_phone'       => '',
    'customer_whatsapp'    => '',
    'city_id'              => $selectedCity ? (string) $selectedCity['id'] : '',
    'event_category_id'    => $preCatId,
    'design_id'            => $preDesignId,
    'event_date'           => '',
    'event_time_slot'      => 'Evening / Twilight',
    'venue_name'           => '',
    'venue_address'        => '',
    'guest_count'          => '',
    'budget_range'         => '',
    'special_requirements' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    // Honeypot spam trap
    if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
        $errors[] = 'Your submission could not be verified. Please refresh and try again.';
    }

    $rate = check_rate_limit('public_booking', FORM_MAX_ATTEMPTS, FORM_WINDOW_SECONDS);
    if (!$rate['allowed']) {
        $errors[] = 'Too many booking requests from your connection. Please wait a few minutes.';
    }

    foreach ($form as $k => $v) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    if (strlen($form['customer_name']) < 2) {
        $errors[] = 'Please enter the primary host name.';
    }
    if (!is_valid_phone($form['customer_phone'])) {
        $errors[] = 'Please provide a valid 10-15 digit phone number.';
    }
    if ($form['customer_email'] !== '' && !filter_var($form['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    $parsedDate = $form['event_date'] !== '' ? DateTimeImmutable::createFromFormat('Y-m-d', $form['event_date']) : false;
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $form['event_date'] || strtotime($form['event_date']) < strtotime('today')) {
        $errors[] = 'Please select a valid upcoming celebration date.';
    }

    $cityId = (int) $form['city_id'];
    $cityName = '';
    foreach ($allCities as $c) {
        if ((int) $c['id'] === $cityId) {
            $cityName = $c['name'];
            break;
        }
    }
    if ($cityName === '') {
        $errors[] = 'Please choose your celebration city.';
    }

    if ($errors === []) {
        try {
            $pdo = db();
            $cleanPhone = clean_phone($form['customer_phone']);

            // Short-window duplicate booking request check
            $dupStmt = $pdo->prepare('
                SELECT booking_code
                FROM bookings
                WHERE customer_phone = ?
                  AND city_id = ?
                  AND event_date = ?
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 120 SECOND)
                LIMIT 1
            ');
            $dupStmt->execute([$cleanPhone, $cityId, $form['event_date']]);
            $existingCode = $dupStmt->fetchColumn();
            if ($existingCode !== false) {
                $errors[] = 'A booking request (' . $existingCode . ') for this date and phone number was already submitted moments ago.';
            }

            if ($errors === []) {
                $code = generate_unique_code('BK');
                $stmt = $pdo->prepare('
                    INSERT INTO bookings
                    (booking_code, customer_name, customer_email, customer_phone, customer_whatsapp,
                     city_id, city_name, event_category_id, design_id, event_date, event_time_slot,
                     venue_name, venue_address, guest_count, budget_range, special_requirements, status, ip_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?)
                ');
                $stmt->execute([
                    $code,
                    $form['customer_name'],
                    $form['customer_email'] ?: null,
                    $cleanPhone,
                    $form['customer_whatsapp'] ? clean_phone($form['customer_whatsapp']) : $cleanPhone,
                    $cityId,
                    $cityName,
                    $form['event_category_id'] !== '' ? (int) $form['event_category_id'] : null,
                    $form['design_id'] !== '' ? (int) $form['design_id'] : null,
                    $form['event_date'],
                    $form['event_time_slot'] ?: null,
                    $form['venue_name'] ?: null,
                    $form['venue_address'] ?: null,
                    $form['guest_count'] !== '' ? (int) $form['guest_count'] : null,
                    $form['budget_range'] ?: null,
                    $form['special_requirements'] ?: null,
                    client_ip(),
                ]);
                $bookingId = (int) $pdo->lastInsertId();
                LeadDistributionService::createLeadFromBooking($bookingId);
                $bookingCode = $code;
            }
        } catch (Throwable $e) {
            error_log('[Booking Submit Error] ' . $e->getMessage());
            $errors[] = 'Could not save your booking request. Please try again shortly.';
        }
    }
}

$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Booking Request', 'item' => absolute_url('booking.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <span class="sd-eyebrow d-block mb-2">Booking Request &amp; Date Check</span>
        <h1 class="sd-section-title mb-2">Request Event Booking</h1>
        <p class="sd-section-subtitle mb-0">Share your preferred celebration date and venue details. Requests are reviewed personally by the Sushil Decor team before confirmation — no online checkout or advance payment is collected here.</p>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="sd-form-card p-4 p-lg-5">
                    <?php if ($bookingCode !== null): ?>
                        <div class="sd-celebration-card p-4 p-md-5 text-center" data-sd-celebrate="1" role="status" aria-live="polite">
                            <div class="sd-check-circle mx-auto mb-3">
                                <svg class="sd-check-svg" width="26" height="26" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <span class="badge bg-white text-espresso border mb-2">Status: Pending Concierge Review</span>
                            <h3 class="font-editorial fs-2 mb-2 text-espresso">Your celebration journey starts here!</h3>
                            <p class="small text-muted-ink mb-2">Thank you for choosing Sushil Decor. We&rsquo;ve received your booking request and will connect with you soon.</p>
                            <p class="mb-2">Booking Request Reference ID: <strong><?= e($bookingCode) ?></strong></p>
                            <p class="small text-muted-ink mb-3">Please note that this is an inquiry-stage booking request and <strong>not an automatic confirmation</strong>. Our concierge team will verify venue availability and contact you directly.</p>
                            <a href="<?= e(base_url('index.php')) ?>" class="btn sd-btn-primary btn-sm">Return Home</a>
                        </div>
                    <?php else: ?>
                        <div class="sd-notice-soft p-3 mb-4 d-flex align-items-start gap-2 small">
                            <i data-lucide="info" class="sd-icon-sm text-champagne-dark flex-shrink-0 mt-1"></i>
                            <div>
                                <strong>How Booking Requests Work:</strong> Submitting this form logs a <em>pending</em> date request and is <strong>not</strong> an automatic confirmation. Our concierge reviews venue availability and contacts you directly to confirm scope and scheduling.
                            </div>
                        </div>

                        <?php if ($errors !== []): ?>
                            <div class="alert alert-danger rounded-3">
                                <ul class="mb-0 ps-3 small">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= e($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="booking.php" class="sd-validate-form" novalidate>
                            <?= csrf_field() ?>
                            <div class="sd-honeypot-field" aria-hidden="true">
                                <label for="website_hp_booking">Leave this field empty</label>
                                <input type="text" name="website_hp" id="website_hp_booking" tabindex="-1" autocomplete="off">
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Primary Host Name *</label>
                                    <input type="text" name="customer_name" value="<?= e($form['customer_name']) ?>" class="form-control sd-form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Phone Number *</label>
                                    <input type="tel" name="customer_phone" value="<?= e($form['customer_phone']) ?>" class="form-control sd-form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Email Address</label>
                                    <input type="email" name="customer_email" value="<?= e($form['customer_email']) ?>" class="form-control sd-form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Celebration City *</label>
                                    <select name="city_id" class="form-select sd-form-control" required>
                                        <option value="">-- Choose City --</option>
                                        <?php foreach ($allCities as $c): ?>
                                            <option value="<?= (int) $c['id'] ?>" <?= $form['city_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                                                <?= e($c['name']) ?> (<?= e($c['state']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Event Date *</label>
                                    <input type="date" name="event_date" value="<?= e($form['event_date']) ?>" min="<?= date('Y-m-d') ?>" class="form-control sd-form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Preferred Time Slot</label>
                                    <select name="event_time_slot" class="form-select sd-form-control">
                                        <?php foreach (['Morning Muhurat', 'Afternoon Daytime', 'Evening / Twilight', 'Full Day / Multi-Event'] as $slot): ?>
                                            <option value="<?= e($slot) ?>" <?= $form['event_time_slot'] === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Expected Guest Count</label>
                                    <input type="number" name="guest_count" min="10" value="<?= e($form['guest_count']) ?>" class="form-control sd-form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Event Category</label>
                                    <select name="event_category_id" class="form-select sd-form-control">
                                        <option value="">-- Select Occasion --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= (int) $cat['id'] ?>" <?= $form['event_category_id'] === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Selected Design Concept</label>
                                    <select name="design_id" class="form-select sd-form-control">
                                        <option value="">-- Choose Design (Optional) --</option>
                                        <?php foreach ($designs as $d): ?>
                                            <option value="<?= (int) $d['id'] ?>" <?= $form['design_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Venue Name</label>
                                    <input type="text" name="venue_name" value="<?= e($form['venue_name']) ?>" class="form-control sd-form-control" placeholder="e.g. Taj Lands End / Private Estate">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Budget Range</label>
                                    <select name="budget_range" class="form-select sd-form-control">
                                        <option value="">-- Select Range --</option>
                                        <?php foreach (['₹50,000 – ₹1,00,000', '₹1,00,000 – ₹2,50,000', '₹2,50,000 – ₹5,00,000', '₹5,00,000+'] as $br): ?>
                                            <option value="<?= e($br) ?>" <?= $form['budget_range'] === $br ? 'selected' : '' ?>><?= e($br) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Venue Address &amp; Styling Notes</label>
                                    <textarea name="special_requirements" rows="3" class="form-control sd-form-control" placeholder="Indoor/outdoor notes, setup timing restrictions, floral allergies, etc."><?= e($form['special_requirements']) ?></textarea>
                                </div>
                                <div class="col-12 pt-2">
                                    <p class="small text-muted-ink mb-2">
                                        Submitting agrees to our <a href="<?= e(base_url('privacy-policy.php')) ?>" class="text-champagne-dark">Privacy Policy</a> and <a href="<?= e(base_url('terms.php')) ?>" class="text-champagne-dark">Terms of Service</a>.
                                    </p>
                                    <button type="submit" class="btn sd-btn-primary px-5 py-3">Submit Booking Request</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

