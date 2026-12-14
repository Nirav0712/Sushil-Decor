<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
logout_admin();
header('Location: ' . base_url('admin/login.php'));
exit;

