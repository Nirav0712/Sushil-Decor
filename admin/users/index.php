<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Admin Users & Roles', 'users', ['super_admin']);
$pdo = db();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = clean_phone((string) ($_POST['phone'] ?? ''));
        $role = in_array($_POST['role'] ?? '', ['super_admin', 'operations_manager', 'content_editor', 'support'], true) ? (string) $_POST['role'] : 'operations_manager';
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $error = 'Provide valid name, email, and password (min 8 chars).';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO admin_users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, "active")')
                    ->execute([$name, $email, $phone ?: null, $hash, $role]);
                $flash = "Admin user '{$name}' created.";
            } catch (Throwable $e) {
                $error = 'Email already exists for an admin user.';
            }
        }
    } elseif ($action === 'update_role') {
        $uid = (int) ($_POST['id'] ?? 0);
        $role = (string) ($_POST['role'] ?? '');
        $status = (string) ($_POST['status'] ?? '');
        if ($uid === (int) $admin['id'] && $status !== 'active') {
            $error = 'You cannot deactivate your own active session account.';
        } elseif ($uid > 0 && in_array($role, ['super_admin', 'operations_manager', 'content_editor', 'support'], true) && in_array($status, ['active', 'inactive', 'suspended'], true)) {
            $pdo->prepare('UPDATE admin_users SET role = ?, status = ? WHERE id = ?')->execute([$role, $status, $uid]);
            $flash = 'Admin user role/status updated.';
        }
    } elseif ($action === 'reset_password') {
        $uid = (int) ($_POST['id'] ?? 0);
        $newPass = (string) ($_POST['new_password'] ?? '');
        if ($uid > 0 && strlen($newPass) >= 8) {
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $uid]);
            $flash = 'Password updated securely.';
        } else {
            $error = 'New password must be at least 8 characters.';
        }
    }
}

$users = $pdo->query('SELECT id, full_name, email, phone, role, status, last_login_at, created_at FROM admin_users ORDER BY id ASC')->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Add Admin Team Member</h2>
            <form method="post" class="d-grid gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control sd-input" required></div>
                <div><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control sd-input" required></div>
                <div><label class="form-label small fw-semibold">Phone</label><input type="tel" name="phone" class="form-control sd-input"></div>
                <div>
                    <label class="form-label small fw-semibold">Role *</label>
                    <select name="role" class="form-select sd-input">
                        <option value="operations_manager">Operations Manager</option>
                        <option value="content_editor">Content Editor</option>
                        <option value="support">Support Desk</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">Initial Password (min 8 chars) *</label><input type="password" name="password" class="form-control sd-input" required></div>
                <button type="submit" class="btn sd-btn-dark">Create Admin Account</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom"><h2 class="h6 fw-bold mb-0">Authorized Administrators (<?= count($users) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table sd-table mb-0 small">
                    <thead><tr><th>Admin</th><th>Role &amp; Status</th><th>Last Login</th><th>Security</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <strong><?= e($u['full_name']) ?></strong>
                                    <?= (int) $u['id'] === (int) $admin['id'] ? '<span class="sd-pill sd-pill-accent ms-1">You</span>' : '' ?><br>
                                    <span class="text-muted"><?= e($u['email']) ?></span>
                                </td>
                                <td>
                                    <form method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <select name="role" class="form-select form-select-sm sd-input">
                                            <?php foreach (['super_admin', 'operations_manager', 'content_editor', 'support'] as $r): ?>
                                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status" class="form-select form-select-sm sd-input">
                                            <?php foreach (['active', 'inactive', 'suspended'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $u['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm sd-btn-soft">Save</button>
                                    </form>
                                </td>
                                <td class="text-muted"><?= e($u['last_login_at'] ?: 'Never') ?></td>
                                <td>
                                    <form method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="password" name="new_password" class="form-control form-control-sm sd-input" placeholder="New password..." style="max-width:130px;">
                                        <button type="submit" class="btn btn-sm sd-btn-soft">Reset</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php admin_render_footer(); ?>

