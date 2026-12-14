<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
start_secure_session();

if (current_admin()) {
    header('Location: ' . base_url('admin/index.php'));
    exit;
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $res = attempt_admin_login($email, $password);
    if ($res['ok']) {
        header('Location: ' . base_url('admin/index.php'));
        exit;
    }
    $error = $res['error'] ?? 'Authentication failed.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login | Sushil Decor</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="sd-body d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="sd-form-card p-4 p-md-5 w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <span class="sd-brand-monogram mb-2">SD</span>
            <h1 class="font-editorial fs-2 mb-1">Super Admin Console</h1>
            <p class="small text-muted-ink mb-0">Protected platform &amp; lead orchestration access</p>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger small rounded-3"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Admin Email</label>
                <input type="email" name="email" value="<?= e($email) ?>" class="form-control sd-form-control" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control sd-form-control" required>
            </div>
            <button type="submit" class="btn sd-btn-primary w-100 py-2">Sign In to Admin Panel</button>
        </form>
        <div class="text-center mt-4 small">
            <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted-ink">&larr; Back to Public Website</a>
        </div>
    </div>
</body>
</html>

