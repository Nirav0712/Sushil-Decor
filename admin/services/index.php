<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_layout.php';
$admin = admin_render_header('Services Management', 'services');
$pdo = db();
$flash = null;
$error = null;

$categories = get_event_categories(false);
$cities = get_active_cities();

function sanitize_service_slug(string $input): string
{
    return strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $input), '-'));
}

function make_unique_service_slug(string $baseInput, ?int $excludeId = null): string
{
    $base = sanitize_service_slug($baseInput) ?: 'service';
    $slug = $base;
    $i = 2;
    $pdo = db();
    while (true) {
        $sql = 'SELECT id FROM services WHERE slug = ?';
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function safe_delete_service_upload(?string $relPath): void
{
    if ($relPath === null || $relPath === '') {
        return;
    }
    if (!str_starts_with($relPath, 'uploads/services/') || str_contains($relPath, '..')) {
        return;
    }
    $full = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (is_file($full)) {
        @unlink($full);
    }
}

$allowedRobots = ['index, follow', 'noindex, follow', 'noindex, nofollow'];
$postedDraft = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $catId = ($_POST['event_category_id'] ?? '') !== '' ? (int) $_POST['event_category_id'] : null;
        $location = trim((string) ($_POST['service_location'] ?? 'Ahmedabad, Gujarat')) ?: 'Ahmedabad, Gujarat';
        $shortDesc = trim((string) ($_POST['short_description'] ?? ''));
        $fullDesc = trim((string) ($_POST['full_description'] ?? ''));
        $includedDetails = trim((string) ($_POST['included_details'] ?? ''));
        $keyFeatures = trim((string) ($_POST['key_features'] ?? ''));
        $whyChooseUs = trim((string) ($_POST['why_choose_us'] ?? ''));
        $startingPrice = ($_POST['starting_price'] ?? '') !== '' ? (float) $_POST['starting_price'] : null;
        $iconName = preg_replace('/[^a-z0-9-]/i', '', trim((string) ($_POST['icon_name'] ?? 'flower-2'))) ?: 'flower-2';
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        // SEO inputs
        $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
        $seoDesc = trim((string) ($_POST['seo_description'] ?? ''));
        $focusKeyword = trim((string) ($_POST['seo_focus_keyword'] ?? ''));
        $secondaryKeywords = trim((string) ($_POST['seo_secondary_keywords'] ?? ''));
        $canonicalUrl = trim((string) ($_POST['canonical_url'] ?? ''));
        $coverAlt = trim((string) ($_POST['cover_image_alt'] ?? ''));
        $ogTitle = trim((string) ($_POST['og_title'] ?? ''));
        $ogDesc = trim((string) ($_POST['og_description'] ?? ''));
        $robots = in_array($_POST['robots_directive'] ?? 'index, follow', $allowedRobots, true)
            ? (string) $_POST['robots_directive']
            : 'index, follow';
        $selectedCityIds = array_values(array_unique(array_filter(array_map('intval', $_POST['city_ids'] ?? []), static fn(int $id) => $id > 0)));

        // Collect dynamic FAQs safely
        $faqQuestions = $_POST['faq_q'] ?? [];
        $faqAnswers = $_POST['faq_a'] ?? [];
        $faqs = [];
        if (is_array($faqQuestions) && is_array($faqAnswers)) {
            $count = max(count($faqQuestions), count($faqAnswers));
            for ($i = 0; $i < $count; $i++) {
                $q = trim((string) ($faqQuestions[$i] ?? ''));
                $a = trim((string) ($faqAnswers[$i] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                } elseif ($q !== '' || $a !== '') {
                    $error = 'Each FAQ entry must include both a question and an answer.';
                }
            }
        }
        $faqsJson = $faqs !== [] ? json_encode($faqs, JSON_UNESCAPED_UNICODE) : null;

        // Fetch authoritative existing images so failed updates never erase existing assets
        $existingRow = null;
        if ($editId > 0) {
            $exStmt = $pdo->prepare('SELECT cover_image, og_image FROM services WHERE id = ? LIMIT 1');
            $exStmt->execute([$editId]);
            $existingRow = $exStmt->fetch() ?: null;
        }
        $existingCover = $existingRow ? (string) ($existingRow['cover_image'] ?? '') : trim((string) ($_POST['existing_cover_image'] ?? ''));
        $existingOg = $existingRow ? (string) ($existingRow['og_image'] ?? '') : trim((string) ($_POST['existing_og_image'] ?? ''));

        // Basic validation
        if (!$error && strlen($name) < 2) {
            $error = 'Service name must be at least 2 characters.';
        }
        if (!$error && $startingPrice !== null && $startingPrice < 0) {
            $error = 'Starting price cannot be negative.';
        }
        if (!$error && $canonicalUrl !== '') {
            if (!filter_var($canonicalUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $canonicalUrl)) {
                $error = 'Canonical URL must be empty or a valid http/https URL.';
            }
        }

        // Duplicate slug prevention
        $finalSlug = '';
        if (!$error) {
            if ($rawSlug !== '') {
                $candidateSlug = sanitize_service_slug($rawSlug);
                if ($candidateSlug === '') {
                    $error = 'URL slug must contain letters or numbers.';
                } else {
                    $dupSql = 'SELECT id FROM services WHERE slug = ?';
                    $dupParams = [$candidateSlug];
                    if ($editId > 0) {
                        $dupSql .= ' AND id <> ?';
                        $dupParams[] = $editId;
                    }
                    $dupStmt = $pdo->prepare($dupSql . ' LIMIT 1');
                    $dupStmt->execute($dupParams);
                    if ($dupStmt->fetch()) {
                        $error = "Duplicate URL slug '{$candidateSlug}' already exists. Please choose a unique slug.";
                    } else {
                        $finalSlug = $candidateSlug;
                    }
                }
            } else {
                $finalSlug = make_unique_service_slug($name, $editId > 0 ? $editId : null);
            }
        }

        // Cover image handling (preserve existing if upload fails or no new file selected)
        $coverImage = $existingCover;
        $removeCover = isset($_POST['remove_cover_image']);
        if (!$error && !empty($_FILES['cover_image']['name'])) {
            $up = handle_secure_image_upload($_FILES['cover_image'], 'services');
            if ($up['ok']) {
                $coverImage = $up['path'];
            } else {
                $error = $up['error'] ?? 'Failed to upload featured cover image.';
            }
        } elseif (!$error && $removeCover) {
            $coverImage = '';
        }
        if ($coverImage === '' && $editId === 0) {
            $coverImage = 'assets/images/designs/design-ivory-garden.jpg';
        }

        // OG image handling
        $ogImage = trim((string) ($_POST['og_image_path'] ?? $existingOg));
        if (!$error && $ogImage !== '' && str_contains($ogImage, '..')) {
            $error = 'Invalid Open Graph image path.';
        }
        if (!$error && $ogImage !== '' && !preg_match('#^((uploads|assets)/[a-zA-Z0-9/_.-]+|https?://)#i', $ogImage)) {
            $error = 'Open Graph image path must be a relative uploads/assets path or valid http/https URL.';
        }
        if (!$error && !empty($_FILES['og_image_file']['name'])) {
            $upOg = handle_secure_image_upload($_FILES['og_image_file'], 'services');
            if ($upOg['ok']) {
                $ogImage = $upOg['path'];
            } else {
                $error = $upOg['error'] ?? 'Failed to upload Open Graph image.';
            }
        } elseif (!$error && isset($_POST['remove_og_image'])) {
            $ogImage = '';
        }

        // Stage multiple gallery uploads BEFORE committing DB changes (validate all cleanly)
        $uploadedGalleryPaths = [];
        if (!$error && !empty($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
            foreach ($_FILES['gallery_images']['name'] as $idx => $origName) {
                if (trim((string) $origName) === '') {
                    continue;
                }
                $singleFile = [
                    'name'     => $_FILES['gallery_images']['name'][$idx] ?? '',
                    'type'     => $_FILES['gallery_images']['type'][$idx] ?? '',
                    'tmp_name' => $_FILES['gallery_images']['tmp_name'][$idx] ?? '',
                    'error'    => $_FILES['gallery_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES['gallery_images']['size'][$idx] ?? 0,
                ];
                $upGal = handle_secure_image_upload($singleFile, 'services');
                if ($upGal['ok']) {
                    $uploadedGalleryPaths[] = [
                        'path' => $upGal['path'],
                        'alt'  => $coverAlt ?: $name,
                    ];
                } else {
                    $error = 'Gallery image (' . e((string) $origName) . '): ' . ($upGal['error'] ?? 'Upload failed.');
                    break;
                }
            }
        }

        if ($error !== null) {
            // Roll back any newly uploaded files if validation failed so orphaned files don't accumulate
            if ($coverImage !== $existingCover && str_starts_with($coverImage, 'uploads/services/')) {
                safe_delete_service_upload($coverImage);
                $coverImage = $existingCover;
            }
            if ($ogImage !== $existingOg && str_starts_with($ogImage, 'uploads/services/')) {
                safe_delete_service_upload($ogImage);
                $ogImage = $existingOg;
            }
            foreach ($uploadedGalleryPaths as $ug) {
                safe_delete_service_upload($ug['path']);
            }
            $postedDraft = [
                'id'                     => $editId,
                'name'                   => $name,
                'slug'                   => $rawSlug,
                'event_category_id'      => $catId,
                'service_location'       => $location,
                'short_description'      => $shortDesc,
                'full_description'       => $fullDesc,
                'included_details'       => $includedDetails,
                'key_features'           => $keyFeatures,
                'why_choose_us'          => $whyChooseUs,
                'faqs_json'              => $faqsJson,
                'icon_name'              => $iconName,
                'cover_image'            => $existingCover,
                'cover_image_alt'        => $coverAlt,
                'starting_price'         => $startingPrice,
                'is_featured'            => $isFeatured,
                'sort_order'             => $sortOrder,
                'status'                 => $status,
                'seo_title'              => $seoTitle,
                'seo_description'        => $seoDesc,
                'seo_focus_keyword'      => $focusKeyword,
                'seo_secondary_keywords' => $secondaryKeywords,
                'canonical_url'          => $canonicalUrl,
                'og_title'               => $ogTitle,
                'og_description'         => $ogDesc,
                'og_image'               => $existingOg,
                'robots_directive'       => $robots,
            ];
        } else {
            try {
                $pdo->beginTransaction();
                if ($editId > 0) {
                    $stmt = $pdo->prepare('
                        UPDATE services
                        SET name = ?, slug = ?, event_category_id = ?, service_location = ?,
                            short_description = ?, full_description = ?, included_details = ?,
                            key_features = ?, why_choose_us = ?, faqs_json = ?,
                            icon_name = ?, cover_image = ?, cover_image_alt = ?, starting_price = ?,
                            is_featured = ?, seo_title = ?, seo_description = ?,
                            seo_focus_keyword = ?, seo_secondary_keywords = ?, canonical_url = ?,
                            og_title = ?, og_description = ?, og_image = ?, robots_directive = ?,
                            status = ?, sort_order = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([
                        $name, $finalSlug, $catId, $location,
                        $shortDesc ?: null, $fullDesc ?: null, $includedDetails ?: null,
                        $keyFeatures ?: null, $whyChooseUs ?: null, $faqsJson,
                        $iconName, $coverImage ?: null, $coverAlt ?: null, $startingPrice,
                        $isFeatured, $seoTitle ?: null, $seoDesc ?: null,
                        $focusKeyword ?: null, $secondaryKeywords ?: null, $canonicalUrl ?: null,
                        $ogTitle ?: null, $ogDesc ?: null, $ogImage ?: null, $robots,
                        $status, $sortOrder, $editId,
                    ]);
                    $serviceId = $editId;
                    if ($coverImage !== $existingCover && $existingCover !== '') {
                        $pdo->prepare('UPDATE service_images SET is_primary = 0 WHERE service_id = ?')->execute([$serviceId]);
                    }
                    $flash = "Service '{$name}' updated cleanly.";
                } else {
                    $stmt = $pdo->prepare('
                        INSERT INTO services
                        (name, slug, event_category_id, service_location, short_description, full_description,
                         included_details, key_features, why_choose_us, faqs_json,
                         icon_name, cover_image, cover_image_alt, starting_price, is_featured,
                         seo_title, seo_description, seo_focus_keyword, seo_secondary_keywords, canonical_url,
                         og_title, og_description, og_image, robots_directive, status, sort_order)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $name, $finalSlug, $catId, $location, $shortDesc ?: null, $fullDesc ?: null,
                        $includedDetails ?: null, $keyFeatures ?: null, $whyChooseUs ?: null, $faqsJson,
                        $iconName, $coverImage ?: null, $coverAlt ?: null, $startingPrice, $isFeatured,
                        $seoTitle ?: null, $seoDesc ?: null, $focusKeyword ?: null, $secondaryKeywords ?: null, $canonicalUrl ?: null,
                        $ogTitle ?: null, $ogDesc ?: null, $ogImage ?: null, $robots, $status, $sortOrder,
                    ]);
                    $serviceId = (int) $pdo->lastInsertId();
                    $flash = "Service '{$name}' created (" . ($status === 'active' ? 'Published' : 'Draft') . ').';
                }

                // Ensure primary cover exists inside service_images when a new cover was uploaded/inserted
                if ($coverImage !== '' && ($editId === 0 || $coverImage !== $existingCover)) {
                    $pdo->prepare('UPDATE service_images SET is_primary = 0 WHERE service_id = ?')->execute([$serviceId]);
                    $pdo->prepare('INSERT INTO service_images (service_id, image_path, alt_text, caption, is_primary, sort_order, status) VALUES (?, ?, ?, ?, 1, 1, "active")')
                        ->execute([$serviceId, $coverImage, $coverAlt ?: $name, $name . ' - Featured Cover']);
                }

                // Append newly uploaded gallery images
                if ($uploadedGalleryPaths !== []) {
                    $maxSort = (int) $pdo->query("SELECT COALESCE(MAX(sort_order), 1) FROM service_images WHERE service_id = {$serviceId}")->fetchColumn();
                    $galIns = $pdo->prepare('INSERT INTO service_images (service_id, image_path, alt_text, is_primary, sort_order, status) VALUES (?, ?, ?, 0, ?, "active")');
                    foreach ($uploadedGalleryPaths as $ug) {
                        $maxSort++;
                        $galIns->execute([$serviceId, $ug['path'], $ug['alt'], $maxSort]);
                    }
                }

                // Sync available cities
                $pdo->prepare('DELETE FROM service_cities WHERE service_id = ?')->execute([$serviceId]);
                if ($selectedCityIds !== []) {
                    $scIns = $pdo->prepare('INSERT INTO service_cities (service_id, city_id, is_available, status) VALUES (?, ?, 1, "active")');
                    foreach ($selectedCityIds as $cid) {
                        $scIns->execute([$serviceId, $cid]);
                    }
                }

                $pdo->commit();
                $_GET['edit'] = (string) $serviceId;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[Admin Services Save] ' . $e->getMessage());
                $error = 'Database error while saving service.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE services SET status = IF(status = "active", "inactive", "active") WHERE id = ?')->execute([$id]);
            $flash = 'Service publication status updated.';
        }
    } elseif ($action === 'update_order') {
        $id = (int) ($_POST['id'] ?? 0);
        $order = max(0, (int) ($_POST['sort_order'] ?? 0));
        if ($id > 0) {
            $pdo->prepare('UPDATE services SET sort_order = ? WHERE id = ?')->execute([$order, $id]);
            $flash = 'Display order updated.';
        }
    } elseif ($action === 'set_primary_gallery_image') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        if ($serviceId > 0 && $imageId > 0) {
            $imgStmt = $pdo->prepare('SELECT image_path, alt_text FROM service_images WHERE id = ? AND service_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $serviceId]);
            $imgRow = $imgStmt->fetch();
            if ($imgRow) {
                $pdo->prepare('UPDATE service_images SET is_primary = IF(id = ?, 1, 0) WHERE service_id = ?')->execute([$imageId, $serviceId]);
                $pdo->prepare('UPDATE services SET cover_image = ?, cover_image_alt = COALESCE(NULLIF(?, ""), cover_image_alt) WHERE id = ?')
                    ->execute([$imgRow['image_path'], (string) ($imgRow['alt_text'] ?? ''), $serviceId]);
                $flash = 'Featured cover updated from gallery.';
                $_GET['edit'] = (string) $serviceId;
            }
        }
    } elseif ($action === 'update_gallery_meta') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $alt = trim((string) ($_POST['alt_text'] ?? ''));
        $caption = trim((string) ($_POST['caption'] ?? ''));
        if ($serviceId > 0 && $imageId > 0) {
            $pdo->prepare('UPDATE service_images SET alt_text = ?, caption = ? WHERE id = ? AND service_id = ?')
                ->execute([$alt ?: null, $caption ?: null, $imageId, $serviceId]);
            $flash = 'Gallery image metadata saved.';
            $_GET['edit'] = (string) $serviceId;
        }
    } elseif ($action === 'delete_gallery_image') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $imageId = (int) ($_POST['image_id'] ?? 0);
        if ($serviceId > 0 && $imageId > 0) {
            $imgStmt = $pdo->prepare('SELECT image_path, is_primary FROM service_images WHERE id = ? AND service_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $serviceId]);
            $imgRow = $imgStmt->fetch();
            if ($imgRow) {
                $pdo->prepare('DELETE FROM service_images WHERE id = ? AND service_id = ?')->execute([$imageId, $serviceId]);
                safe_delete_service_upload((string) ($imgRow['image_path'] ?? ''));
                $flash = 'Gallery image removed.';
            }
            $_GET['edit'] = (string) $serviceId;
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $srvStmt = $pdo->prepare('SELECT cover_image, og_image FROM services WHERE id = ? LIMIT 1');
            $srvStmt->execute([$id]);
            $srvRow = $srvStmt->fetch();
            $galStmt = $pdo->prepare('SELECT image_path FROM service_images WHERE service_id = ?');
            $galStmt->execute([$id]);
            $galPaths = $galStmt->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);

            if ($srvRow) {
                safe_delete_service_upload((string) ($srvRow['cover_image'] ?? ''));
                safe_delete_service_upload((string) ($srvRow['og_image'] ?? ''));
            }
            foreach ($galPaths as $gp) {
                safe_delete_service_upload((string) $gp);
            }
            $flash = 'Service and its uploaded assets deleted.';
        }
    }
}

$editingService = $postedDraft;
$editingCityIds = $postedDraft ? array_map('intval', $_POST['city_ids'] ?? []) : [];
$editingGallery = [];

if ($editingService === null && isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editingService = $stmt->fetch() ?: null;
    if ($editingService) {
        $cStmt = $pdo->prepare('SELECT city_id FROM service_cities WHERE service_id = ? AND is_available = 1');
        $cStmt->execute([$editingService['id']]);
        $editingCityIds = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
if ($editingService && (int) ($editingService['id'] ?? 0) > 0) {
    $editingGallery = get_service_images((int) $editingService['id']);
}

$editingFaqs = $editingService ? parse_service_faqs($editingService['faqs_json'] ?? null) : [['question' => '', 'answer' => '']];
if ($editingFaqs === []) {
    $editingFaqs = [['question' => '', 'answer' => '']];
}

// Filtering on services table
$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
$searchFilter = trim((string) ($_GET['q'] ?? ''));
$where = [];
$bindParams = [];
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 's.status = ?';
    $bindParams[] = $statusFilter;
}
if ($searchFilter !== '') {
    $where[] = '(s.name LIKE ? OR s.slug LIKE ? OR s.service_location LIKE ?)';
    $like = '%' . $searchFilter . '%';
    $bindParams[] = $like;
    $bindParams[] = $like;
    $bindParams[] = $like;
}
$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$listStmt = $pdo->prepare("
    SELECT s.*, ec.name AS category_name,
           (SELECT COUNT(*) FROM service_cities sc WHERE sc.service_id = s.id AND sc.is_available = 1) AS cities_count,
           (SELECT COUNT(*) FROM service_images si WHERE si.service_id = s.id AND si.status = 'active') AS gallery_count
    FROM services s
    LEFT JOIN event_categories ec ON ec.id = s.event_category_id
    {$whereSql}
    ORDER BY s.sort_order ASC, s.id DESC
");
$listStmt->execute($bindParams);
$services = $listStmt->fetchAll();
?>
<?php if ($flash): ?><div class="alert alert-success small border-0 shadow-sm"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger small border-0 shadow-sm"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Comprehensive Service & SEO Editor -->
    <div class="col-xl-5">
        <div class="sd-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0"><?= $editingService && (int) ($editingService['id'] ?? 0) > 0 ? 'Edit Celebration Service' : 'Add New Celebration Service' ?></h2>
                    <div class="small text-muted-ink">Manage content, gallery media, Ahmedabad &amp; multi-city coverage, and SEO.</div>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($editingService && !empty($editingService['slug'])): ?>
                        <a href="<?= e(base_url('service-details.php?slug=' . urlencode((string) $editingService['slug']) . '&preview=1')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                            Preview
                        </a>
                    <?php endif; ?>
                    <?php if ($editingService): ?>
                        <a href="<?= e(base_url('admin/services/index.php')) ?>" class="btn btn-sm sd-btn-soft">+ New</a>
                    <?php endif; ?>
                </div>
            </div>

            <form method="post" action="index.php<?= $editingService && (int) ($editingService['id'] ?? 0) > 0 ? '?edit=' . (int) $editingService['id'] : '' ?>" enctype="multipart/form-data" id="serviceMainForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editingService['id'] ?? 0) ?>">
                <input type="hidden" name="existing_cover_image" value="<?= e($editingService['cover_image'] ?? '') ?>">
                <input type="hidden" name="existing_og_image" value="<?= e($editingService['og_image'] ?? '') ?>">

                <ul class="nav nav-pills nav-fill gap-1 bg-light p-1 rounded mb-3 small" id="srvFormTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1" data-bs-toggle="tab" data-bs-target="#tabBasic" type="button">1. Core Details</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#tabRich" type="button">2. Features &amp; FAQs</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#tabMedia" type="button">3. Images</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#tabSeo" type="button">4. SEO</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: Core Details -->
                    <div class="tab-pane fade show active" id="tabBasic">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Service Name *</label>
                                <input type="text" name="name" id="srvNameInput" value="<?= e($editingService['name'] ?? '') ?>" class="form-control sd-input" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">URL Slug (auto or manual)</label>
                                <input type="text" name="slug" id="srvSlugInput" value="<?= e($editingService['slug'] ?? '') ?>" class="form-control sd-input" placeholder="e.g. birthday-decoration" data-manual="<?= !empty($editingService['slug']) ? '1' : '0' ?>">
                                <div class="form-text" style="font-size:0.72rem;">URL: <code>/services/your-slug</code> or <code>/service-details.php?slug=...</code></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Display Order</label>
                                <input type="number" name="sort_order" min="0" value="<?= (int) ($editingService['sort_order'] ?? 0) ?>" class="form-control sd-input">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Service Category</label>
                                <select name="event_category_id" class="form-select sd-input">
                                    <option value="">-- General Celebration --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($editingService['event_category_id'] ?? 0)) === (int) $cat['id'] ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Primary Target Location</label>
                                <input type="text" name="service_location" value="<?= e($editingService['service_location'] ?? 'Ahmedabad, Gujarat') ?>" class="form-control sd-input" placeholder="Ahmedabad, Gujarat">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Starting Price (INR)</label>
                                <input type="number" name="starting_price" min="0" step="100" value="<?= e((string) ($editingService['starting_price'] ?? '')) ?>" class="form-control sd-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Lucide Icon</label>
                                <input type="text" name="icon_name" value="<?= e($editingService['icon_name'] ?? 'flower-2') ?>" class="form-control sd-input" placeholder="flower-2">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Publication Status</label>
                                <select name="status" class="form-select sd-input">
                                    <option value="active" <?= ($editingService['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Published</option>
                                    <option value="inactive" <?= ($editingService['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Draft</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Short Description</label>
                                <input type="text" name="short_description" maxlength="255" value="<?= e($editingService['short_description'] ?? '') ?>" class="form-control sd-input" placeholder="Concise card summary for homepage &amp; catalog">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Full Description</label>
                                <textarea name="full_description" rows="4" class="form-control sd-input"><?= e($editingService['full_description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Available Cities</label>
                                <div class="d-flex flex-wrap gap-2 p-2 border rounded bg-light" style="max-height: 115px; overflow-y: auto;">
                                    <?php foreach ($cities as $c): ?>
                                        <?php
                                        if ($editingService) {
                                            $checked = in_array((int) $c['id'], $editingCityIds, true);
                                        } else {
                                            $checked = ($c['slug'] === 'ahmedabad');
                                        }
                                        ?>
                                        <label class="form-check form-check-inline small m-0">
                                            <input class="form-check-input" type="checkbox" name="city_ids[]" value="<?= (int) $c['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                                            <span class="form-check-label"><?= e($c['name']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="srvFeatured" <?= !isset($editingService) || !empty($editingService['is_featured']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="srvFeatured">Feature on Homepage Service Grid</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: Rich Features, Inclusions, Why Choose Us & FAQs -->
                    <div class="tab-pane fade" id="tabRich">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">What&rsquo;s Included (one item per line)</label>
                                <textarea name="included_details" rows="3" class="form-control sd-input" placeholder="Custom backdrop framing&#10;Fresh floral styling&#10;Warm evening lighting"><?= e($editingService['included_details'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Key Features (one item per line)</label>
                                <textarea name="key_features" rows="3" class="form-control sd-input" placeholder="Customisable colour palette&#10;3-hour setup turnaround"><?= e($editingService['key_features'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Why Choose Us (one item per line)</label>
                                <textarea name="why_choose_us" rows="3" class="form-control sd-input" placeholder="Verified local production teams&#10;Transparent pricing"><?= e($editingService['why_choose_us'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12 border-top pt-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label small fw-semibold mb-0">FAQs (Generates FAQ Schema automatically)</label>
                                    <button type="button" class="btn btn-sm sd-btn-soft" id="addFaqRowBtn">+ Add FAQ</button>
                                </div>
                                <div id="faqRowsContainer" class="d-flex flex-column gap-2">
                                    <?php foreach ($editingFaqs as $faqItem): ?>
                                        <div class="p-2 border rounded bg-light faq-item-row">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small fw-semibold text-muted-ink">Question &amp; Answer</span>
                                                <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none remove-faq-row">Remove</button>
                                            </div>
                                            <input type="text" name="faq_q[]" value="<?= e($faqItem['question']) ?>" class="form-control sd-input form-control-sm mb-1" placeholder="FAQ Question">
                                            <textarea name="faq_a[]" rows="2" class="form-control sd-input form-control-sm" placeholder="Clear customer-friendly answer"><?= e($faqItem['answer']) ?></textarea>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: Featured Cover & Multiple Gallery Images -->
                    <div class="tab-pane fade" id="tabMedia">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Main Featured Image (JPG/PNG/WebP max 5MB)</label>
                                <input type="file" name="cover_image" id="coverFileInput" accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                                <div class="mt-2 d-flex align-items-center gap-3">
                                    <?php $curCover = trim((string) ($editingService['cover_image'] ?? '')); ?>
                                    <img src="<?= $curCover !== '' ? e(asset_url($curCover)) : '' ?>"
                                         id="coverLivePreview"
                                         alt="Cover preview"
                                         class="rounded border <?= $curCover === '' ? 'd-none' : '' ?>"
                                         style="width:88px;height:66px;object-fit:cover;">
                                    <?php if ($curCover !== ''): ?>
                                        <div class="small">
                                            <div class="text-muted-ink text-truncate" style="max-width:220px;"><?= e($curCover) ?></div>
                                            <label class="form-check small mt-1">
                                                <input type="checkbox" name="remove_cover_image" class="form-check-input">
                                                <span class="form-check-label text-danger">Remove current cover image</span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Featured Image Alt Text (SEO)</label>
                                <input type="text" name="cover_image_alt" value="<?= e($editingService['cover_image_alt'] ?? '') ?>" class="form-control sd-input" placeholder="Descriptive alt text for image accessibility &amp; SEO">
                            </div>
                            <div class="col-12 border-top pt-2">
                                <label class="form-label small fw-semibold">Add Multiple Gallery Images</label>
                                <input type="file" name="gallery_images[]" id="galleryMultiInput" multiple accept="image/jpeg,image/png,image/webp" class="form-control sd-input">
                                <div class="form-text" style="font-size:0.72rem;">Selected images are securely validated, optimized, and attached when you save.</div>
                                <div id="galleryStagedPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: Independent SEO Settings -->
                    <div class="tab-pane fade" id="tabSeo">
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label small fw-semibold">SEO Meta Title</label>
                                    <span class="small text-muted-ink" id="seoTitleCount">0 / 60</span>
                                </div>
                                <input type="text" name="seo_title" id="seoTitleInput" maxlength="180" value="<?= e($editingService['seo_title'] ?? '') ?>" class="form-control sd-input" placeholder="e.g. Birthday Decoration in Ahmedabad | Sushil Decor">
                            </div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label small fw-semibold">Meta Description</label>
                                    <span class="small text-muted-ink" id="seoDescCount">0 / 160</span>
                                </div>
                                <textarea name="seo_description" id="seoDescInput" rows="2" maxlength="320" class="form-control sd-input" placeholder="Natural 140–160 char summary encouraging clicks"><?= e($editingService['seo_description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Focus Keyword</label>
                                <input type="text" name="seo_focus_keyword" value="<?= e($editingService['seo_focus_keyword'] ?? '') ?>" class="form-control sd-input">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Robots Directive</label>
                                <select name="robots_directive" class="form-select sd-input">
                                    <?php foreach ($allowedRobots as $rob): ?>
                                        <option value="<?= e($rob) ?>" <?= ($editingService['robots_directive'] ?? 'index, follow') === $rob ? 'selected' : '' ?>><?= e($rob) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Secondary Keywords (comma separated)</label>
                                <input type="text" name="seo_secondary_keywords" value="<?= e($editingService['seo_secondary_keywords'] ?? '') ?>" class="form-control sd-input">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Canonical URL Override (optional)</label>
                                <input type="url" name="canonical_url" value="<?= e($editingService['canonical_url'] ?? '') ?>" class="form-control sd-input" placeholder="Leave blank to use automatic service canonical URL">
                            </div>
                            <div class="col-12 border-top pt-2">
                                <label class="form-label small fw-semibold">Open Graph Title</label>
                                <input type="text" name="og_title" value="<?= e($editingService['og_title'] ?? '') ?>" class="form-control sd-input">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Open Graph Description</label>
                                <textarea name="og_description" rows="2" class="form-control sd-input"><?= e($editingService['og_description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Open Graph Image (Upload or Path)</label>
                                <input type="file" name="og_image_file" id="ogFileInput" accept="image/jpeg,image/png,image/webp" class="form-control sd-input mb-2">
                                <input type="text" name="og_image_path" value="<?= e($editingService['og_image'] ?? '') ?>" class="form-control sd-input form-control-sm" placeholder="Optional path (defaults to featured cover)">
                                <?php $curOg = trim((string) ($editingService['og_image'] ?? '')); ?>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <img src="<?= $curOg !== '' ? e(asset_url($curOg)) : '' ?>" id="ogLivePreview" alt="OG preview" class="rounded border <?= $curOg === '' ? 'd-none' : '' ?>" style="width:72px;height:48px;object-fit:cover;">
                                    <?php if ($curOg !== ''): ?>
                                        <label class="form-check small m-0">
                                            <input type="checkbox" name="remove_og_image" class="form-check-input">
                                            <span class="form-check-label text-danger">Remove custom OG image</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <button type="submit" class="btn sd-btn-dark w-100 py-2">
                        <?= $editingService && (int) ($editingService['id'] ?? 0) > 0 ? 'Save Service & SEO Changes' : 'Save Service' ?>
                    </button>
                </div>
            </form>

            <!-- Existing Gallery Management Panel (Separate forms — never nested) -->
            <?php if ($editingService && (int) ($editingService['id'] ?? 0) > 0): ?>
                <div class="mt-4 pt-3 border-top">
                    <h3 class="h6 fw-bold mb-2">Existing Gallery Images (<?= count($editingGallery) ?>)</h3>
                    <?php if ($editingGallery === []): ?>
                        <p class="small text-muted-ink mb-0">No gallery photos attached yet. Use Tab 3 (&ldquo;Images&rdquo;) to upload multiple gallery photos.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($editingGallery as $gImg): ?>
                                <div class="p-2 border rounded bg-light d-flex flex-column gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(asset_url($gImg['image_path'])) ?>" alt="<?= e($gImg['alt_text'] ?? '') ?>" class="rounded" style="width:60px;height:45px;object-fit:cover;">
                                        <div class="flex-grow-1 small">
                                            <div class="fw-semibold text-truncate" style="max-width:190px;"><?= e(basename($gImg['image_path'])) ?></div>
                                            <?php if ((int) $gImg['is_primary'] === 1): ?>
                                                <span class="badge bg-success">Primary Cover</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <?php if ((int) $gImg['is_primary'] !== 1): ?>
                                                <form method="post" action="index.php?edit=<?= (int) $editingService['id'] ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="set_primary_gallery_image">
                                                    <input type="hidden" name="service_id" value="<?= (int) $editingService['id'] ?>">
                                                    <input type="hidden" name="image_id" value="<?= (int) $gImg['id'] ?>">
                                                    <button type="submit" class="btn btn-sm sd-btn-soft">Set Cover</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="index.php?edit=<?= (int) $editingService['id'] ?>" onsubmit="return confirm('Remove this gallery image?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_gallery_image">
                                                <input type="hidden" name="service_id" value="<?= (int) $editingService['id'] ?>">
                                                <input type="hidden" name="image_id" value="<?= (int) $gImg['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                            </form>
                                        </div>
                                    </div>
                                    <form method="post" action="index.php?edit=<?= (int) $editingService['id'] ?>" class="row g-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_gallery_meta">
                                        <input type="hidden" name="service_id" value="<?= (int) $editingService['id'] ?>">
                                        <input type="hidden" name="image_id" value="<?= (int) $gImg['id'] ?>">
                                        <div class="col-5">
                                            <input type="text" name="alt_text" value="<?= e($gImg['alt_text'] ?? '') ?>" class="form-control form-control-sm" placeholder="Alt text">
                                        </div>
                                        <div class="col-5">
                                            <input type="text" name="caption" value="<?= e($gImg['caption'] ?? '') ?>" class="form-control form-control-sm" placeholder="Caption">
                                        </div>
                                        <div class="col-2">
                                            <button type="submit" class="btn btn-sm sd-btn-soft w-100">Save</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Services Table with Search, Filter, Order & Publish Toggle -->
    <div class="col-xl-7">
        <div class="sd-card p-0 overflow-hidden">
            <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Celebration Services (<?= count($services) ?>)</h2>
                    <div class="small text-muted-ink">Only Published services appear on website &amp; XML sitemap.</div>
                </div>
                <form method="get" action="index.php" class="d-flex flex-wrap gap-2">
                    <select name="status" class="form-select form-select-sm sd-input" style="width:auto;" onchange="this.form.submit()">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Published</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Draft</option>
                    </select>
                    <input type="search" name="q" value="<?= e($searchFilter) ?>" class="form-control form-control-sm sd-input" style="max-width:190px;" placeholder="Search service or city..." data-table-filter="#servicesTbody">
                    <button type="submit" class="btn btn-sm sd-btn-soft">Filter</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table sd-table small mb-0">
                    <thead>
                        <tr>
                            <th style="width:74px;">Order</th>
                            <th>Service</th>
                            <th>Price</th>
                            <th>Media</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="servicesTbody">
                        <?php if ($services === []): ?>
                            <tr><td colspan="6" class="text-center text-muted-ink py-4">No matching services found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($services as $s): ?>
                                <tr>
                                    <td>
                                        <form method="post" class="d-flex gap-1 align-items-center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_order">
                                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                            <input type="number" name="sort_order" min="0" value="<?= (int) $s['sort_order'] ?>" class="form-control form-control-sm px-1 text-center" style="width:48px;">
                                            <button type="submit" class="btn btn-sm sd-btn-soft px-1" title="Save Order">✓</button>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(asset_url($s['cover_image'] ?: 'assets/images/designs/design-ivory-garden.jpg')) ?>" alt="" class="rounded flex-shrink-0" style="width:48px;height:36px;object-fit:cover;">
                                            <div>
                                                <strong><?= e($s['name']) ?></strong>
                                                <?php if ((int) $s['is_featured'] === 1): ?>
                                                    <span class="badge bg-warning text-dark ms-1">Featured</span>
                                                <?php endif; ?>
                                                <div class="text-muted-ink" style="font-size:0.75rem;">
                                                    <code>/<?= e($s['slug']) ?></code> &bull; <?= e($s['service_location'] ?: 'Ahmedabad, Gujarat') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= e(format_inr($s['starting_price'] !== null ? (float) $s['starting_price'] : null)) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= (int) $s['gallery_count'] ?> img</span>
                                        <span class="badge bg-light text-dark border"><?= (int) $s['cities_count'] ?> city</span>
                                    </td>
                                    <td>
                                        <?php if ($s['status'] === 'active'): ?>
                                            <span class="sd-pill sd-pill-success">Published</span>
                                        <?php else: ?>
                                            <span class="sd-pill sd-pill-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="<?= e(base_url('admin/services/index.php?edit=' . (int) $s['id'])) ?>" class="btn btn-sm sd-btn-soft">Edit</a>
                                            <a href="<?= e(base_url('service-details.php?slug=' . urlencode($s['slug']) . '&preview=1')) ?>" target="_blank" rel="noopener" class="btn btn-sm sd-btn-soft" title="Preview">View</a>
                                            <form method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm sd-btn-soft">
                                                    <?= $s['status'] === 'active' ? 'Unpublish' : 'Publish' ?>
                                                </button>
                                            </form>
                                            <form method="post" onsubmit="return confirm('Delete this service permanently?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    // Auto-slug generator from Service Name until manually edited
    const nameInput = document.getElementById('srvNameInput');
    const slugInput = document.getElementById('srvSlugInput');
    if (nameInput && slugInput) {
        slugInput.addEventListener('input', () => {
            slugInput.dataset.manual = slugInput.value.trim() !== '' ? '1' : '0';
        });
        nameInput.addEventListener('input', () => {
            if (slugInput.dataset.manual === '1') return;
            slugInput.value = nameInput.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
    }

    // Live image FileReader previews before upload
    const wireSinglePreview = (inputId, imgId) => {
        const inp = document.getElementById(inputId);
        const img = document.getElementById(imgId);
        if (!inp || !img) return;
        inp.addEventListener('change', () => {
            const file = inp.files && inp.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                img.src = ev.target.result;
                img.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    };
    wireSinglePreview('coverFileInput', 'coverLivePreview');
    wireSinglePreview('ogFileInput', 'ogLivePreview');

    const galInput = document.getElementById('galleryMultiInput');
    const galPreview = document.getElementById('galleryStagedPreview');
    if (galInput && galPreview) {
        galInput.addEventListener('change', () => {
            galPreview.innerHTML = '';
            Array.from(galInput.files || []).forEach((file) => {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    const thumb = document.createElement('img');
                    thumb.src = ev.target.result;
                    thumb.className = 'rounded border';
                    thumb.style.cssText = 'width:68px;height:52px;object-fit:cover;';
                    galPreview.appendChild(thumb);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // Dynamic FAQ rows
    const faqContainer = document.getElementById('faqRowsContainer');
    const addFaqBtn = document.getElementById('addFaqRowBtn');
    if (faqContainer && addFaqBtn) {
        addFaqBtn.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'p-2 border rounded bg-light faq-item-row';
            row.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted-ink">Question &amp; Answer</span>
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none remove-faq-row">Remove</button>
                </div>
                <input type="text" name="faq_q[]" class="form-control sd-input form-control-sm mb-1" placeholder="FAQ Question">
                <textarea name="faq_a[]" rows="2" class="form-control sd-input form-control-sm" placeholder="Clear customer-friendly answer"></textarea>
            `;
            faqContainer.appendChild(row);
        });
        faqContainer.addEventListener('click', (e) => {
            const btn = e.target.closest('.remove-faq-row');
            if (!btn) return;
            const rows = faqContainer.querySelectorAll('.faq-item-row');
            if (rows.length > 1) {
                btn.closest('.faq-item-row').remove();
            } else {
                const r = btn.closest('.faq-item-row');
                r.querySelectorAll('input, textarea').forEach((el) => { el.value = ''; });
            }
        });
    }

    // SEO character counters
    const bindCounter = (inputId, labelId, recMax) => {
        const el = document.getElementById(inputId);
        const lbl = document.getElementById(labelId);
        if (!el || !lbl) return;
        const upd = () => {
            const len = el.value.length;
            lbl.textContent = `${len} / ${recMax} rec.`;
            lbl.className = len > recMax ? 'small text-warning fw-semibold' : 'small text-muted-ink';
        };
        el.addEventListener('input', upd);
        upd();
    };
    bindCounter('seoTitleInput', 'seoTitleCount', 60);
    bindCounter('seoDescInput', 'seoDescCount', 160);
})();
</script>
<?php admin_render_footer(); ?>
