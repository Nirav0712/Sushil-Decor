<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'gallery';
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$galleryCategories = get_gallery_categories();
$galleryImages = get_gallery_images($selectedCategory !== '' ? $selectedCategory : null, false, 60);

$jsonLdBlocks = [[
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('index.php')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Inspiration Gallery', 'item' => absolute_url('gallery.php')],
    ],
]];

require_once __DIR__ . '/includes/header.php';
?>

<section class="sd-page-hero">
    <div class="container-xl">
        <div class="row align-items-end g-4">
            <div class="col-lg-8">
                <span class="sd-eyebrow d-block mb-2">Editorial Archive</span>
                <h1 class="sd-section-title mb-2">Inspiration Gallery</h1>
                <p class="sd-section-subtitle mb-0">Explore sunlit mandaps, floral tablescapes, marigold courtyards, and grand ceremony entrances.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="btn sd-btn-primary">Request Custom Moodboard</a>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="<?= e(base_url('gallery.php')) ?>" class="btn btn-sm <?= $selectedCategory === '' ? 'sd-btn-primary' : 'sd-btn-outline' ?>">All Collections</a>
            <?php foreach ($galleryCategories as $gcat): ?>
                <a href="<?= e(base_url('gallery.php?category=' . urlencode($gcat['slug']))) ?>"
                   class="btn btn-sm <?= $selectedCategory === $gcat['slug'] ? 'sd-btn-primary' : 'sd-btn-outline' ?>">
                    <?= e($gcat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-6">
    <div class="container-xl">
        <div class="row g-4">
            <?php foreach ($galleryImages as $idx => $img): ?>
                <div class="col-sm-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($idx % 3) * 60 ?>">
                    <div class="sd-card-editorial">
                        <a href="#galleryLightboxModal"
                           data-bs-toggle="modal"
                           data-img-src="<?= e(asset_url($img['image_path'])) ?>"
                           data-img-title="<?= e($img['title']) ?>"
                           data-img-caption="<?= e($img['caption']) ?>"
                           class="sd-card-media d-block text-decoration-none sd-lightbox-trigger">
                            <img src="<?= e(asset_url($img['image_path'])) ?>" alt="<?= e($img['title']) ?>" loading="lazy">
                            <span class="sd-tag-pill"><?= e($img['category_name']) ?></span>
                        </a>
                        <div class="p-3 px-4">
                            <h3 class="font-editorial fs-4 mb-1"><?= e($img['title']) ?></h3>
                            <p class="small text-muted-ink mb-0"><?= e($img['caption']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Lightbox Modal -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sd-modal-content border-0 overflow-hidden">
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3 bg-white rounded-circle p-2 shadow-sm" style="z-index: 6;" data-bs-dismiss="modal" aria-label="Close"></button>
                <button type="button" id="lightboxPrevBtn" class="sd-lightbox-nav sd-lightbox-prev" aria-label="Previous image">
                    <i data-lucide="chevron-left" class="sd-icon-sm"></i>
                </button>
                <button type="button" id="lightboxNextBtn" class="sd-lightbox-nav sd-lightbox-next" aria-label="Next image">
                    <i data-lucide="chevron-right" class="sd-icon-sm"></i>
                </button>
                <img src="" alt="" id="lightboxImage" class="img-fluid w-100" style="max-height: 75vh; object-fit: cover;">
                <div class="p-4 bg-white d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h5 class="font-editorial fs-3 mb-1" id="lightboxTitle"></h5>
                        <p class="small text-muted-ink mb-0" id="lightboxCaption"></p>
                    </div>
                    <span class="badge bg-sand text-espresso border rounded-pill px-3 py-2 small" id="lightboxCounter"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

