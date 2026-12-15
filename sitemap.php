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
$services = get_services(null, false);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$emittedLocs = [];
$emitUrl = static function (string $loc, string $changefreq, string $priority, ?string $lastmod = null) use (&$emittedLocs): void {
    if (isset($emittedLocs[$loc])) {
        return;
    }
    $emittedLocs[$loc] = true;
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    if ($lastmod !== null && $lastmod !== '') {
        echo '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
    }
    echo '    <changefreq>' . $changefreq . "</changefreq>\n";
    echo '    <priority>' . $priority . "</priority>\n";
    echo "  </url>\n";
};

foreach ($staticRoutes as $item) {
    $emitUrl($item['loc'], $item['changefreq'], $item['priority']);
}

foreach ($categories as $cat) {
    $emitUrl(absolute_url('event-details.php?slug=' . rawurlencode((string) $cat['slug'])), 'weekly', '0.8');
}

foreach ($designs as $des) {
    $lastmod = !empty($des['updated_at']) ? date('Y-m-d', strtotime((string) $des['updated_at'])) : date('Y-m-d');
    $emitUrl(absolute_url('design-details.php?slug=' . rawurlencode((string) $des['slug'])), 'weekly', '0.8', $lastmod);
}

foreach ($services as $srv) {
    $robots = strtolower(trim((string) ($srv['robots_directive'] ?? 'index, follow')));
    if (str_contains($robots, 'noindex')) {
        continue;
    }
    $loc = !empty($srv['canonical_url']) ? trim((string) $srv['canonical_url']) : absolute_url('service-details.php?slug=' . rawurlencode((string) $srv['slug']));
    $lastmod = !empty($srv['updated_at']) ? date('Y-m-d', strtotime((string) $srv['updated_at'])) : date('Y-m-d');
    $emitUrl($loc, 'weekly', '0.9', $lastmod);
}

echo "</urlset>\n";

