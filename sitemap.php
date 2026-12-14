<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$staticRoutes = [
    ['loc' => absolute_url(''), 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => absolute_url('events.php'), 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => absolute_url('services.php'), 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => absolute_url('gallery.php'), 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => absolute_url('about.php'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => absolute_url('contact.php'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => absolute_url('booking.php'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => absolute_url('privacy-policy.php'), 'priority' => '0.4', 'changefreq' => 'yearly'],
    ['loc' => absolute_url('terms.php'), 'priority' => '0.4', 'changefreq' => 'yearly'],
];

$categories = get_event_categories(false);
$designs = get_decoration_designs(null, false, 500);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticRoutes as $item) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo '    <changefreq>' . $item['changefreq'] . "</changefreq>\n";
    echo '    <priority>' . $item['priority'] . "</priority>\n";
    echo "  </url>\n";
}

foreach ($categories as $cat) {
    $loc = absolute_url('event-details.php?slug=' . rawurlencode((string) $cat['slug']));
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

foreach ($designs as $des) {
    $loc = absolute_url('design-details.php?slug=' . rawurlencode((string) $des['slug']));
    $lastmod = !empty($des['updated_at']) ? date('Y-m-d', strtotime((string) $des['updated_at'])) : date('Y-m-d');
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . $lastmod . "</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";

