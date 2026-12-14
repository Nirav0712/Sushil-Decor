<?php
declare(strict_types=1);

/**
 * Legacy inquiry route: forwards cleanly to design-specific inquiry (if ?design=...)
 * or the Contact form (#contact-form) so no duplicate menu item is needed.
 */

$designSlug = trim((string) ($_GET['design'] ?? ''));
if ($designSlug !== '') {
    header('Location: design-details.php?slug=' . urlencode($designSlug) . '#design-inquiry', true, 302);
    exit;
}

$params = [];
foreach (['service', 'category', 'city'] as $key) {
    if (!empty($_GET[$key])) {
        $params[$key] = (string) $_GET[$key];
    }
}
$qs = $params !== [] ? ('?' . http_build_query($params)) : '';
header('Location: contact.php' . $qs . '#contact-form', true, 302);
exit;
