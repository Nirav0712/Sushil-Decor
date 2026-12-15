<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/services/NotificationService.php';
start_secure_session();

$cities = get_active_cities();
$plans = db()->query('SELECT * FROM membership_plans WHERE status = "active" ORDER BY priority_rank ASC')->fetchAll();
$errors = [];

$form = [
    'company_name'     => '',
    'owner_name'       => '',
    'email'            => '',
    'phone'            => '',
    'whatsapp_number'  => '',
    'primary_city_id'  => '',
    'plan_id'          => (string) ($plans[0]['id'] ?? ''),
    'gst_number'       => '',
    'experience_years' => '3',
    'address'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $rate = check_rate_limit('company_register', FORM_MAX_ATTEMPTS, FORM_WINDOW_SECONDS);
    if (!$rate['allowed']) {
        $errors[] = 'Too many registration requests. Please wait a few minutes.';
    }

    foreach ($form as $k => $v) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');

    if (strlen($form['company_name']) < 2) $errors[] = 'Company name is required.';
    if (strlen($form['owner_name']) < 2) $errors[] = 'Owner name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if (!is_valid_phone($form['phone'])) $errors[] = 'Valid phone number is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ((int) $form['primary_city_id'] <= 0) $errors[] = 'Select your primary service city.';
    if ((int) $form['plan_id'] <= 0) $errors[] = 'Select a partner account category.';

    if ($errors === []) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $companyCode = 'SD-CMP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('
                INSERT INTO companies
                (company_code, company_name, owner_name, email, phone, whatsapp_number, password_hash,
                 primary_city_id, address, gst_number, experience_years, current_plan_id, is_verified, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "pending_verification")
            ');
            $ins->execute([
                $companyCode,
                $form['company_name'],
                $form['owner_name'],
                strtolower($form['email']),
                clean_phone($form['phone']),
                $form['whatsapp_number'] ? clean_phone($form['whatsapp_number']) : clean_phone($form['phone']),
                $hash,
                (int) $form['primary_city_id'],
                $form['address'],
                $form['gst_number'] ?: null,
                max(0, (int) $form['experience_years']),
                (int) $form['plan_id'],
            ]);
            $companyId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO company_cities (company_id, city_id, is_primary, status) VALUES (?, ?, 1, "active")')
                ->execute([$companyId, (int) $form['primary_city_id']]);

            $pdo->commit();

            NotificationService::notifyAdmin(
                'company_registration',
                'New Partner Registration: ' . $form['company_name'],
                sprintf('%s (%s) registered and awaits Super Admin verification & activation.', $form['company_name'], $companyCode),
                'company',
                $companyId,
                'admin/companies/index.php'
            );

            attempt_company_login($form['email'], $password);
            header('Location: ' . base_url('company/dashboard.php?registered=1'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Registration failed (email may already be registered).';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Registration | Sushil Decor</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="sd-body py-5 px-3">
    <div class="container" style="max-width: 780px;">
        <div class="text-center mb-4">
            <span class="sd-brand-monogram mb-2">SD</span>
            <h1 class="font-editorial display-5 mb-1">Apply as an Execution Partner</h1>
            <p class="text-muted-ink">Private onboarding: Company Registration &rarr; Unique Company ID &rarr; Super Admin Approval &amp; Activation (No Online Payment Required)</p>
        </div>

        <div class="sd-form-card p-4 p-md-5">
            <?php if ($errors !== []): ?>
                <div class="alert alert-danger small rounded-3">
                    <ul class="mb-0 ps-3"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php" class="sd-validate-form" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Studio / Company Name *</label>
                        <input type="text" name="company_name" value="<?= e($form['company_name']) ?>" class="form-control sd-form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Principal / Owner Name *</label>
                        <input type="text" name="owner_name" value="<?= e($form['owner_name']) ?>" class="form-control sd-form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Business Email *</label>
                        <input type="email" name="email" value="<?= e($form['email']) ?>" class="form-control sd-form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password (min 8 chars) *</label>
                        <input type="password" name="password" class="form-control sd-form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Primary Phone *</label>
                        <input type="tel" name="phone" value="<?= e($form['phone']) ?>" class="form-control sd-form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">WhatsApp Alert Number</label>
                        <input type="tel" name="whatsapp_number" value="<?= e($form['whatsapp_number']) ?>" class="form-control sd-form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Primary Operating City *</label>
                        <select name="primary_city_id" class="form-select sd-form-control" required>
                            <option value="">-- Select City --</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= $form['primary_city_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Years in Operation</label>
                        <input type="number" name="experience_years" min="0" value="<?= e($form['experience_years']) ?>" class="form-control sd-form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Preferred Account Category (Admin-Approved) *</label>
                        <div class="row g-2">
                            <?php foreach ($plans as $plan): ?>
                                <div class="col-md-4">
                                    <label class="d-block border rounded-3 p-3 h-100 bg-light">
                                        <input type="radio" name="plan_id" value="<?= (int) $plan['id'] ?>" <?= $form['plan_id'] === (string) $plan['id'] ? 'checked' : '' ?>>
                                        <strong class="ms-1"><?= e($plan['name']) ?></strong>
                                        <div class="small text-champagne fw-semibold mt-1">Priority Rank #<?= (int) $plan['priority_rank'] ?></div>
                                        <div class="small text-muted-ink mt-1"><?= e($plan['description']) ?></div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Studio Address</label>
                        <input type="text" name="address" value="<?= e($form['address']) ?>" class="form-control sd-form-control">
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn sd-btn-primary w-100 py-3">Submit Partner Registration for Approval</button>
                    </div>
                </div>
            </form>
            <div class="text-center mt-3 small">
                Already registered? <a href="<?= e(base_url('company/login.php')) ?>" class="text-champagne fw-semibold">Partner Login</a>
            </div>
        </div>
    </div>
    <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
