<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Compute base URL path cleanly for both root domain and subdirectory hosting.
 */
function base_url(string $path = ''): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($scriptName));
    // Strip known sub-app prefixes when building asset/public links
    $dir = preg_replace('#/(admin|company|api)(/.*)?$#', '', $dir);
    $base = ($dir === '/' || $dir === '.' || $dir === '\\') ? '' : rtrim((string) $dir, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function asset_url(string $path): string
{
    return base_url(ltrim($path, '/'));
}

/**
 * Compute absolute URL for canonical tags, OpenGraph, and XML sitemap.
 */
function absolute_url(string $path = ''): string
{
    $cfgUrl = rtrim((string) (app_config()['url'] ?? ''), '/');
    if ($cfgUrl === '') {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === '443')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $scheme = $isHttps ? 'https' : 'http';
        $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $cfgUrl = $scheme . '://' . $host;
    }
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? $cfgUrl . '/' : $cfgUrl . '/' . $cleanPath;
}

/**
 * Format INR currency nicely (e.g. Rs. 1,45,000 -> ₹1,45,000).
 */
function format_inr(?float $amount): string
{
    if ($amount === null) {
        return 'On Request';
    }
    $num = (int) round($amount);
    $str = (string) $num;
    if (strlen($str) <= 3) {
        return '₹' . $str;
    }
    $last3 = substr($str, -3);
    $rest = substr($str, 0, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    return '₹' . $rest . ',' . $last3;
}

/**
 * Fetch website setting value with fallback.
 */
function get_setting(string $key, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM website_settings WHERE status = "active"')->fetchAll();
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return $settings[$key] ?? $default;
}

/**
 * Fetch SEO metadata for a given page key.
 */
function get_seo_meta(string $pageKey, array $overrides = []): array
{
    $defaults = [
        'meta_title'       => get_setting('site_name', 'Sushil Decor') . ' | Luxury Event & Floral Scenography',
        'meta_description' => 'Curated luxury wedding mandaps, haldi courtyards, and bespoke celebration styling across India.',
        'meta_keywords'    => 'luxury wedding decor, mandap design, event decoration',
        'og_image'         => 'assets/images/hero/hero-mandap.jpg',
        'canonical_url'    => '',
        'robots_directive' => 'index, follow',
    ];

    try {
        $stmt = db()->prepare('SELECT meta_title, meta_description, meta_keywords, og_title, og_description, og_image, canonical_url, robots_directive FROM seo_settings WHERE page_key = ? AND status = "active" LIMIT 1');
        $stmt->execute([$pageKey]);
        $row = $stmt->fetch();
        if ($row) {
            foreach ($row as $k => $v) {
                if (!empty($v)) {
                    $defaults[$k] = $v;
                }
            }
        }
    } catch (Throwable $e) {
        // Use defaults cleanly
    }

    return array_merge($defaults, array_filter($overrides, static fn($v) => $v !== null && $v !== ''));
}

/**
 * Fetch all active cities.
 */
function get_active_cities(): array
{
    try {
        return db()->query('SELECT id, name, slug, state, latitude, longitude, tagline, is_popular FROM cities WHERE status = "active" ORDER BY sort_order ASC, name ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Get currently selected city from query param, cookie, or session.
 * Never assumes a default city like Ahmedabad; returns null if none chosen yet.
 */
function get_selected_city(): ?array
{
    start_secure_session();
    $cities = get_active_cities();
    if ($cities === []) {
        return null;
    }

    $bySlug = [];
    foreach ($cities as $c) {
        $bySlug[$c['slug']] = $c;
    }

    if (!empty($_GET['city']) && isset($bySlug[$_GET['city']])) {
        $chosen = $bySlug[$_GET['city']];
        $_SESSION[SESSION_CITY_KEY] = $chosen['slug'];
        return $chosen;
    }

    if (!empty($_SESSION[SESSION_CITY_KEY]) && isset($bySlug[$_SESSION[SESSION_CITY_KEY]])) {
        return $bySlug[$_SESSION[SESSION_CITY_KEY]];
    }

    if (!empty($_COOKIE['sd_city']) && isset($bySlug[$_COOKIE['sd_city']])) {
        $_SESSION[SESSION_CITY_KEY] = $_COOKIE['sd_city'];
        return $bySlug[$_COOKIE['sd_city']];
    }

    return null;
}

function get_hero_slides(): array
{
    try {
        return db()->query('SELECT * FROM hero_slides WHERE status = "active" ORDER BY sort_order ASC, id ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_event_categories(bool $featuredOnly = false): array
{
    try {
        $sql = 'SELECT ec.*, (SELECT COUNT(*) FROM decoration_designs dd WHERE dd.category_id = ec.id AND dd.status = "active") AS designs_count
                FROM event_categories ec WHERE ec.status = "active"';
        if ($featuredOnly) {
            $sql .= ' AND ec.is_featured = 1';
        }
        $sql .= ' ORDER BY ec.sort_order ASC, ec.id ASC';
        return db()->query($sql)->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_decoration_designs(?string $categorySlug = null, bool $featuredOnly = false, int $limit = 24): array
{
    try {
        $params = [];
        $sql = 'SELECT dd.*, ec.name AS category_name, ec.slug AS category_slug
                FROM decoration_designs dd
                INNER JOIN event_categories ec ON ec.id = dd.category_id
                WHERE dd.status = "active" AND ec.status = "active"';
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= ' AND ec.slug = ?';
            $params[] = $categorySlug;
        }
        if ($featuredOnly) {
            $sql .= ' AND dd.is_featured = 1';
        }
        $sql .= ' ORDER BY dd.sort_order ASC, dd.id DESC LIMIT ' . max(1, $limit);

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_design_by_slug(string $slug): ?array
{
    try {
        $stmt = db()->prepare('
            SELECT dd.*, ec.name AS category_name, ec.slug AS category_slug
            FROM decoration_designs dd
            INNER JOIN event_categories ec ON ec.id = dd.category_id
            WHERE dd.slug = ? AND dd.status = "active" LIMIT 1
        ');
        $stmt->execute([$slug]);
        $design = $stmt->fetch();
        if (!$design) {
            return null;
        }

        // Increment view count softly
        db()->prepare('UPDATE decoration_designs SET views_count = views_count + 1 WHERE id = ?')->execute([$design['id']]);

        $imgStmt = db()->prepare('SELECT * FROM design_images WHERE design_id = ? AND status = "active" ORDER BY is_primary DESC, sort_order ASC');
        $imgStmt->execute([$design['id']]);
        $design['images'] = $imgStmt->fetchAll();

        $incStmt = db()->prepare('SELECT * FROM design_inclusions WHERE design_id = ? AND status = "active" ORDER BY sort_order ASC');
        $incStmt->execute([$design['id']]);
        $design['inclusions'] = $incStmt->fetchAll();

        return $design;
    } catch (Throwable $e) {
        return null;
    }
}

function get_services(?int $cityId = null, bool $featuredOnly = false): array
{
    try {
        $params = [];
        if ($cityId !== null) {
            $sql = 'SELECT s.*, ec.name AS category_name, ec.slug AS category_slug,
                           sc.custom_starting_price, COALESCE(sc.custom_starting_price, s.starting_price) AS effective_price
                    FROM services s
                    LEFT JOIN event_categories ec ON ec.id = s.event_category_id
                    INNER JOIN service_cities sc ON sc.service_id = s.id
                    WHERE s.status = "active" AND sc.status = "active" AND sc.is_available = 1 AND sc.city_id = ?';
            $params[] = $cityId;
        } else {
            $sql = 'SELECT s.*, ec.name AS category_name, ec.slug AS category_slug,
                           s.starting_price AS effective_price
                    FROM services s
                    LEFT JOIN event_categories ec ON ec.id = s.event_category_id
                    WHERE s.status = "active"';
        }
        if ($featuredOnly) {
            $sql .= ' AND s.is_featured = 1';
        }
        $sql .= ' ORDER BY s.sort_order ASC, s.id DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_services_by_category(int $categoryId): array
{
    try {
        $stmt = db()->prepare('
            SELECT s.*, ec.name AS category_name, ec.slug AS category_slug, s.starting_price AS effective_price
            FROM services s
            LEFT JOIN event_categories ec ON ec.id = s.event_category_id
            WHERE s.status = "active" AND s.event_category_id = ?
            ORDER BY s.sort_order ASC, s.id DESC
        ');
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Batch load active city names mapped by service_id (avoids N+1 queries on services.php).
 *
 * @return array<int, array<int, array{name: string, slug: string}>>
 */
function get_service_city_map(): array
{
    $map = [];
    try {
        $rows = db()->query('
            SELECT sc.service_id, c.name, c.slug
            FROM service_cities sc
            INNER JOIN cities c ON c.id = sc.city_id
            WHERE sc.status = "active" AND sc.is_available = 1 AND c.status = "active"
            ORDER BY c.sort_order ASC, c.name ASC
        ')->fetchAll();
        foreach ($rows as $r) {
            $map[(int) $r['service_id']][] = ['name' => $r['name'], 'slug' => $r['slug']];
        }
    } catch (Throwable $e) {
        return [];
    }
    return $map;
}

function get_gallery_categories(): array
{
    try {
        return db()->query('SELECT * FROM gallery_categories WHERE status = "active" ORDER BY sort_order ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_gallery_images(?string $categorySlug = null, bool $featuredOnly = false, int $limit = 30): array
{
    try {
        $params = [];
        $sql = 'SELECT gi.*, gc.name AS category_name, gc.slug AS category_slug
                FROM gallery_images gi
                INNER JOIN gallery_categories gc ON gc.id = gi.gallery_category_id
                WHERE gi.status = "active" AND gc.status = "active"';
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= ' AND gc.slug = ?';
            $params[] = $categorySlug;
        }
        if ($featuredOnly) {
            $sql .= ' AND gi.is_featured = 1';
        }
        $sql .= ' ORDER BY gi.sort_order ASC, gi.id DESC LIMIT ' . max(1, $limit);

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function generate_unique_code(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/**
 * Return CMS-editable Owner Introduction section configuration with safe non-fabricated defaults.
 *
 * @return array{section_title: string, section_subtitle: string, owner_name: string, owner_role: string, owner_photo: string, owner_story: string, owner_closing: string}
 */
function get_owner_story_config(): array
{
    $defaultStory = "Behind every beautiful celebration is a vision, a passion, and a commitment to making every detail special.\n\n"
        . "At Sushil Decor, we believe that decoration is more than arranging flowers, colours, and beautiful elements. It is about understanding emotions, celebrating relationships, and creating an atmosphere that people remember long after the occasion is over.\n\n"
        . "Our approach is simple: listen carefully, understand your vision, and transform it into a thoughtfully designed celebration.\n\n"
        . "Whether it is an intimate family gathering, a joyful birthday, a traditional Haldi ceremony, or a grand wedding celebration, every event deserves personal attention and creative care.";

    return [
        'section_title'    => get_setting('owner_section_title', 'A Little About the Heart Behind Every Celebration'),
        'section_subtitle' => get_setting('owner_section_subtitle', 'Every Beautiful Celebration Begins With a Personal Touch.'),
        'owner_name'       => get_setting('owner_name', 'Founder & Creative Director'),
        'owner_role'       => get_setting('owner_role', 'Sushil Decor Studio'),
        'owner_photo'      => get_setting('owner_photo', ''),
        'owner_story'      => get_setting('owner_story', $defaultStory),
        'owner_closing'    => get_setting('owner_closing', 'Because your special moments deserve something truly special.'),
    ];
}

/**
 * Map a celebration category slug/name to its contextual Indian visual styling theme.
 *
 * @return array{class: string, label: string}
 */
function get_celebration_theme(string $slug, string $name = ''): array
{
    $haystack = strtolower($slug . ' ' . $name);
    if (str_contains($haystack, 'haldi') || str_contains($haystack, 'mehendi') || str_contains($haystack, 'kumkum')) {
        return ['class' => 'sd-cat-theme-haldi', 'label' => 'Turmeric & Marigold'];
    }
    if (str_contains($haystack, 'wedding') || str_contains($haystack, 'mandap') || str_contains($haystack, 'reception')) {
        return ['class' => 'sd-cat-theme-wedding', 'label' => 'Royal Floral Heritage'];
    }
    if (str_contains($haystack, 'engagement') || str_contains($haystack, 'ring')) {
        return ['class' => 'sd-cat-theme-engagement', 'label' => 'Romantic Contemporary'];
    }
    if (str_contains($haystack, 'baby') || str_contains($haystack, 'godh')) {
        return ['class' => 'sd-cat-theme-baby', 'label' => 'Blush & Sage Botanicals'];
    }
    if (str_contains($haystack, 'kid')) {
        return ['class' => 'sd-cat-theme-kids', 'label' => 'Pastel Storybook'];
    }
    if (str_contains($haystack, 'birthday') || str_contains($haystack, 'anniversary')) {
        return ['class' => 'sd-cat-theme-birthday', 'label' => 'Bespoke Milestone'];
    }
    if (str_contains($haystack, 'corporate') || str_contains($haystack, 'gala')) {
        return ['class' => 'sd-cat-theme-corporate', 'label' => 'Architectural Modern'];
    }
    return ['class' => 'sd-cat-theme-festive', 'label' => 'Sacred & Festive'];
}

/**
 * Fetch active gallery images attached to a given service ID.
 */
function get_service_images(int $serviceId): array
{
    try {
        $stmt = db()->prepare('
            SELECT id, service_id, image_path, alt_text, caption, is_primary, sort_order
            FROM service_images
            WHERE service_id = ? AND status = "active"
            ORDER BY is_primary DESC, sort_order ASC, id ASC
        ');
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Split newline-delimited admin text into clean trimmed non-empty list items.
 *
 * @return array<int, string>
 */
function parse_multiline_items(?string $text): array
{
    if ($text === null || trim($text) === '') {
        return [];
    }
    $lines = preg_split("/\r\n|\n|\r/", $text) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t !== '') {
            $clean[] = $t;
        }
    }
    return $clean;
}

/**
 * Decode JSON FAQs safely into valid question/answer pairs.
 *
 * @return array<int, array{question: string, answer: string}>
 */
function parse_service_faqs(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [];
    }
    $valid = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $q = trim((string) ($item['question'] ?? ''));
        $a = trim((string) ($item['answer'] ?? ''));
        if ($q !== '' && $a !== '') {
            $valid[] = ['question' => $q, 'answer' => $a];
        }
    }
    return $valid;
}

/**
 * Fetch a single dynamic service by URL slug (with gallery images, cities, and FAQs).
 * Unpublished ('inactive' / draft) services are never exposed unless $includeDrafts is true (admin preview).
 */
function get_service_by_slug(string $slug, bool $includeDrafts = false): ?array
{
    $cleanSlug = trim($slug);
    if ($cleanSlug === '') {
        return null;
    }

    try {
        $sql = '
            SELECT s.*, ec.name AS category_name, ec.slug AS category_slug
            FROM services s
            LEFT JOIN event_categories ec ON ec.id = s.event_category_id
            WHERE s.slug = ?';
        if (!$includeDrafts) {
            $sql .= ' AND s.status = "active"';
        }
        $sql .= ' LIMIT 1';

        $stmt = db()->prepare($sql);
        $stmt->execute([$cleanSlug]);
        $service = $stmt->fetch();
        if (!$service) {
            return null;
        }

        $serviceId = (int) $service['id'];
        $service['images'] = get_service_images($serviceId);
        $service['faqs'] = parse_service_faqs($service['faqs_json'] ?? null);
        $service['included_list'] = parse_multiline_items($service['included_details'] ?? null);
        $service['features_list'] = parse_multiline_items($service['key_features'] ?? null);
        $service['why_choose_list'] = parse_multiline_items($service['why_choose_us'] ?? null);

        $cityStmt = db()->prepare('
            SELECT c.id, c.name, c.slug, c.state, sc.custom_starting_price
            FROM service_cities sc
            INNER JOIN cities c ON c.id = sc.city_id
            WHERE sc.service_id = ? AND sc.status = "active" AND sc.is_available = 1 AND c.status = "active"
            ORDER BY c.sort_order ASC, c.name ASC
        ');
        $cityStmt->execute([$serviceId]);
        $service['cities'] = $cityStmt->fetchAll();

        return $service;
    } catch (Throwable $e) {
        return null;
    }
}


