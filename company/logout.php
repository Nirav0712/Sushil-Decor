<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
logout_company();
header('Location: ' . base_url('company/login.php'));
exit;

