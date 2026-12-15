<?php
declare(strict_types=1);

$allCities = $allCities ?? get_active_cities();
$selectedCity = $selectedCity ?? get_selected_city();
$footerCategories = get_event_categories(false);
$footerServices = get_services(null, false);
$siteName = get_setting('site_name', 'Sushil Decor');
$waDigits = preg_replace('/\D/', '', get_setting('contact_whatsapp', '+919820045120'));
$igUrl = trim(get_setting('social_instagram', ''));
$fbUrl = trim(get_setting('social_facebook', ''));
?>
</main>

<!-- Section 12: Deep Wine & Antique Gold Indian Luxury Footer -->
<footer class="sd-footer pt-6 pb-4">
    <div class="container-xl">
        <div class="row g-4 g-lg-5 pb-5 border-bottom sd-border-subtle">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="sd-brand-monogram">SD</span>
                    <div>
                        <span class="sd-brand-name d-block"><?= e($siteName) ?></span>
                        <span class="sd-brand-sub d-block">The Art of Celebrations</span>
                    </div>
                </div>
                <p class="text-muted-ink mb-4 pe-lg-4 small" style="line-height: 1.7;">
                    <?= e(get_setting('footer_about', 'The Art of Celebrations — Where Every Celebration Becomes a Beautiful Memory. Curated Indian wedding, haldi, birthday, and milestone decoration experiences.')) ?>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="btn sd-footer-btn-outline btn-sm">Plan Celebration</a>
                    <?php if ($waDigits !== ''): ?>
                        <a href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener noreferrer" class="btn sd-footer-btn-outline btn-sm d-inline-flex align-items-center gap-1">
                            <i data-lucide="message-circle" class="sd-icon-xs"></i>
                            <span>WhatsApp</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($igUrl !== ''): ?>
                        <a href="<?= e($igUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn sd-footer-btn-outline btn-sm" aria-label="Instagram">Instagram</a>
                    <?php endif; ?>
                    <?php if ($fbUrl !== ''): ?>
                        <a href="<?= e($fbUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn sd-footer-btn-outline btn-sm" aria-label="Facebook">Facebook</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h6 class="sd-footer-heading">Explore</h6>
                <ul class="list-unstyled sd-footer-links">
                    <li><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(base_url('events.php')) ?>">Decoration Designs</a></li>
                    <li><a href="<?= e(base_url('services.php')) ?>">City Services</a></li>
                    <li><a href="<?= e(base_url('gallery.php')) ?>">Inspiration Gallery</a></li>
                    <li><a href="<?= e(base_url('about.php')) ?>">About Our Atelier</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <h6 class="sd-footer-heading">Celebrations &amp; Services</h6>
                <ul class="list-unstyled sd-footer-links">
                    <?php foreach (array_slice($footerCategories, 0, 4) as $cat): ?>
                        <li>
                            <a href="<?= e(base_url('event-details.php?slug=' . urlencode($cat['slug']))) ?>">
                                <?= e($cat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php foreach (array_slice($footerServices, 0, 2) as $fs): ?>
                        <li>
                            <a href="<?= e(base_url('service-details.php?slug=' . urlencode($fs['slug']))) ?>">
                                <?= e($fs['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="col-md-5 col-lg-3">
                <h6 class="sd-footer-heading">Design Concierge</h6>
                <ul class="list-unstyled sd-footer-contact mb-3">
                    <li>
                        <i data-lucide="phone" class="sd-icon-xs" style="color: #E7C98B;"></i>
                        <span><?= e(get_setting('contact_phone', '+91 98200 45120')) ?></span>
                    </li>
                    <li>
                        <i data-lucide="mail" class="sd-icon-xs" style="color: #E7C98B;"></i>
                        <span><?= e(get_setting('contact_email', 'concierge@sushildecor.com')) ?></span>
                    </li>
                    <li>
                        <i data-lucide="map-pin" class="sd-icon-xs" style="color: #E7C98B;"></i>
                        <span><?= e(get_setting('office_address', 'Atelier 14, Kala Ghoda Art Precinct, Mumbai')) ?></span>
                    </li>
                </ul>
                <div class="small">
                    <a href="<?= e(base_url('company/login.php')) ?>" class="sd-footer-legal me-3">Partner Dashboard</a>
                    <a href="<?= e(base_url('admin/login.php')) ?>" class="sd-footer-legal">Admin Console</a>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-4 gap-2 small">
            <p class="mb-0 text-muted-ink">&copy; <?= date('Y') ?> <?= e($siteName) ?>. The Art of Celebrations.</p>
            <div class="d-flex flex-wrap gap-4">
                <a href="<?= e(base_url('contact.php#contact-form')) ?>" class="sd-footer-legal">Contact Inquiry</a>
                <a href="<?= e(base_url('booking.php')) ?>" class="sd-footer-legal">Booking Request</a>
                <a href="<?= e(base_url('privacy-policy.php')) ?>" class="sd-footer-legal">Privacy Policy</a>
                <a href="<?= e(base_url('terms.php')) ?>" class="sd-footer-legal">Terms &amp; Conditions</a>
            </div>
        </div>
    </div>
</footer>

<!-- Searchable City Detection & Selector Modal -->
<div class="modal fade" id="citySelectorModal" tabindex="-1" aria-labelledby="citySelectorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sd-modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <span class="sd-eyebrow d-block mb-1">Location Personalization</span>
                    <h5 class="modal-title font-editorial fs-3 mb-0" id="citySelectorModalLabel">Choose Your Celebration City</h5>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Geolocation Trigger + Live Status -->
                <div class="sd-geo-banner p-3 rounded-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="sd-geo-icon">
                            <i data-lucide="navigation" class="sd-icon-sm text-champagne"></i>
                        </div>
                        <div>
                            <div class="fw-semibold small text-espresso">Detect My Current City</div>
                            <div class="small text-muted-ink" id="geoStatusText">
                                Use browser location with your permission to discover services available near your venue.
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn sd-btn-outline btn-sm flex-shrink-0 d-inline-flex align-items-center gap-2" id="detectLocationBtn">
                        <i data-lucide="crosshair" class="sd-icon-xs"></i>
                        <span>Detect Location</span>
                    </button>
                </div>

                <!-- Manual Search Input -->
                <div class="input-group sd-search-group mb-4">
                    <span class="input-group-text bg-transparent border-end-0">
                        <i data-lucide="search" class="sd-icon-sm text-muted-ink"></i>
                    </span>
                    <input type="text"
                           class="form-control border-start-0 shadow-none"
                           id="citySearchInput"
                           placeholder="Search city or state (e.g., Mumbai, Jaipur, Bengaluru, Udaipur)..."
                           autocomplete="off">
                </div>

                <!-- City Grid -->
                <div class="row g-2" id="cityModalGrid">
                    <?php foreach ($allCities as $city): ?>
                        <?php $isSelected = $selectedCity && $selectedCity['slug'] === $city['slug']; ?>
                        <div class="col-6 col-md-4 sd-city-item" data-city-search="<?= e(strtolower($city['name'] . ' ' . $city['state'])) ?>">
                            <button type="button"
                                    class="sd-city-option w-100 text-start <?= $isSelected ? 'active' : '' ?>"
                                    data-city-slug="<?= e($city['slug']) ?>"
                                    data-city-id="<?= (int) $city['id'] ?>"
                                    data-city-name="<?= e($city['name']) ?>">
                                <span class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-espresso"><?= e($city['name']) ?></span>
                                    <?php if ((int) $city['is_popular'] === 1): ?>
                                        <span class="sd-badge-soft">Popular</span>
                                    <?php endif; ?>
                                </span>
                                <span class="small text-muted-ink d-block"><?= e($city['state']) ?></span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center py-4 text-muted-ink d-none" id="cityNoMatches">
                    No active cities match your search. Try another city or <a href="<?= e(base_url('contact.php#contact-form')) ?>">send us a message via Contact</a>.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts: Bootstrap 5, Swiper, AOS, GSAP + ScrollTrigger, Lucide -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>

<script src="<?= e(asset_url('assets/js/city-selector.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>

