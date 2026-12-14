<?php
declare(strict_types=1);

require_once __DIR__ . '/services/LeadDistributionService.php';

/**
 * Shared public inquiry submission handler used by contact.php, design-details.php, and inquiry.php.
 *
 * @return array{ok: bool, reference_code: ?string, errors: array, data: array}
 */
function process_public_inquiry(array $defaults, string $sourcePage, array $allCities): array
{
    $formData = array_merge([
        'customer_name'     => '',
        'customer_email'    => '',
        'customer_phone'    => '',
        'customer_whatsapp' => '',
        'city_id'           => '',
        'event_category_id' => '',
        'design_id'         => '',
        'service_id'        => '',
        'event_date'        => '',
        'guest_count'       => '',
        'estimated_budget'  => '',
        'venue_address'     => '',
        'message'           => '',
    ], $defaults);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return ['ok' => false, 'reference_code' => null, 'errors' => [], 'data' => $formData];
    }

    require_valid_csrf();
    $errors = [];

    // Honeypot spam trap
    if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
        $errors[] = 'Your submission could not be verified. Please refresh and try again.';
    }

    $rate = check_rate_limit('public_inquiry', FORM_MAX_ATTEMPTS, FORM_WINDOW_SECONDS);
    if (!$rate['allowed']) {
        $errors[] = 'Too many inquiries submitted from your connection. Please try again in a few minutes.';
    }

    foreach ($formData as $k => $v) {
        if (isset($_POST[$k])) {
            $formData[$k] = trim((string) $_POST[$k]);
        }
    }

    if (strlen($formData['customer_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!is_valid_phone($formData['customer_phone'])) {
        $errors[] = 'Please provide a valid 10-15 digit contact phone number.';
    }
    if ($formData['customer_email'] !== '' && !filter_var($formData['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($formData['event_date'] !== '') {
        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $formData['event_date']);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $formData['event_date']) {
            $errors[] = 'Please enter a valid event date.';
        }
    }

    $cityId = (int) $formData['city_id'];
    $cityName = '';
    foreach ($allCities as $c) {
        if ((int) $c['id'] === $cityId) {
            $cityName = $c['name'];
            break;
        }
    }
    if ($cityName === '') {
        $errors[] = 'Please select your celebration city.';
    }

    $attachmentPath = null;
    if (!empty($_FILES['attachment']['name'])) {
        $uploadRes = handle_secure_image_upload($_FILES['attachment'], 'inquiries');
        if (!$uploadRes['ok']) {
            $errors[] = $uploadRes['error'] ?? 'Invalid reference image.';
        } else {
            $attachmentPath = $uploadRes['path'];
        }
    }

    if ($errors !== []) {
        return ['ok' => false, 'reference_code' => null, 'errors' => $errors, 'data' => $formData];
    }

    try {
        $pdo = db();
        $cleanCustomerPhone = clean_phone($formData['customer_phone']);

        // Short-window duplicate submission prevention
        $dupStmt = $pdo->prepare('
            SELECT reference_code
            FROM inquiries
            WHERE customer_phone = ?
              AND city_id = ?
              AND source_page = ?
              AND created_at >= DATE_SUB(NOW(), INTERVAL 120 SECOND)
            LIMIT 1
        ');
        $dupStmt->execute([$cleanCustomerPhone, $cityId, $sourcePage]);
        $existingRef = $dupStmt->fetchColumn();
        if ($existingRef !== false) {
            return [
                'ok'             => false,
                'reference_code' => null,
                'errors'         => ['A similar inquiry (' . $existingRef . ') was already submitted moments ago. Our concierge team already has your request.'],
                'data'           => $formData,
            ];
        }

        $refCode = generate_unique_code('INQ');
        $stmt = $pdo->prepare('
            INSERT INTO inquiries
            (reference_code, customer_name, customer_email, customer_phone, customer_whatsapp,
             city_id, city_name, event_category_id, design_id, service_id,
             event_date, guest_count, estimated_budget, venue_address, message,
             attachment_path, source_page, status, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "new", ?)
        ');
        $stmt->execute([
            $refCode,
            $formData['customer_name'],
            $formData['customer_email'] ?: null,
            $cleanCustomerPhone,
            $formData['customer_whatsapp'] ? clean_phone($formData['customer_whatsapp']) : $cleanCustomerPhone,
            $cityId,
            $cityName,
            $formData['event_category_id'] !== '' ? (int) $formData['event_category_id'] : null,
            $formData['design_id'] !== '' ? (int) $formData['design_id'] : null,
            $formData['service_id'] !== '' ? (int) $formData['service_id'] : null,
            $formData['event_date'] !== '' ? $formData['event_date'] : null,
            $formData['guest_count'] !== '' ? (int) $formData['guest_count'] : null,
            $formData['estimated_budget'] ?: null,
            $formData['venue_address'] ?: null,
            $formData['message'] ?: null,
            $attachmentPath,
            $sourcePage,
            client_ip(),
        ]);
        $inquiryId = (int) $pdo->lastInsertId();
        LeadDistributionService::createLeadFromInquiry($inquiryId);

        return ['ok' => true, 'reference_code' => $refCode, 'errors' => [], 'data' => $formData];
    } catch (Throwable $e) {
        error_log('[Public Inquiry Error] ' . $e->getMessage());
        return [
            'ok'             => false,
            'reference_code' => null,
            'errors'         => ['We could not record your inquiry right now. Please try again shortly.'],
            'data'           => $formData,
        ];
    }
}

