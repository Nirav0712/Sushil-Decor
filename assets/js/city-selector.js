/**
 * Sushil Decor - City Detection & Manual Searchable Selector
 * Never assumes a default city (e.g. Ahmedabad). Uses browser Geolocation API
 * with user permission and delegates reverse-geocoding strictly to server PHP endpoint.
 */
(function () {
    'use strict';

    const body = document.body;
    const baseUrl = body ? (body.dataset.baseUrl || '/') : '/';
    const headerCityLabel = document.getElementById('headerCityLabel');
    const detectBtn = document.getElementById('detectLocationBtn');
    const detectBannerBtn = document.getElementById('discoveryDetectBtn');
    const geoStatusText = document.getElementById('geoStatusText');
    const citySearchInput = document.getElementById('citySearchInput');
    const cityModalEl = document.getElementById('citySelectorModal');
    const cityNoMatches = document.getElementById('cityNoMatches');

    function apiPath(endpoint) {
        return baseUrl.replace(/\/+$/, '') + '/' + endpoint.replace(/^\/+/, '');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function formatInr(val) {
        if (val === null || val === undefined || val === '') return 'On Request';
        const num = Math.round(Number(val));
        if (Number.isNaN(num)) return 'On Request';
        return '₹' + num.toLocaleString('en-IN');
    }

    function updateActiveCityUI(city, services) {
        if (headerCityLabel) {
            headerCityLabel.textContent = city ? city.name : 'Select City';
        }
        document.body.dataset.selectedCity = city ? city.slug : '';

        // Highlight active items in modal and homepage discovery strip
        document.querySelectorAll('.sd-city-option').forEach((btn) => {
            btn.classList.toggle('active', Boolean(city && btn.dataset.citySlug === city.slug));
        });
        document.querySelectorAll('.sd-city-chip').forEach((chip) => {
            chip.classList.toggle('active', Boolean(city && chip.dataset.citySlug === city.slug));
        });

        // Update discovery subtitle if present
        const discoveryHeading = document.getElementById('cityDiscoveryTitle');
        const discoveryMeta = document.getElementById('cityDiscoveryMeta');
        const discoveryServicesGrid = document.getElementById('cityDiscoveryServices');

        if (discoveryHeading) {
            discoveryHeading.textContent = city
                ? 'Curated Services Available in ' + city.name
                : 'Select a City to Discover Available Services';
        }
        if (discoveryMeta) {
            discoveryMeta.textContent = city
                ? (city.tagline || ('Verified floral, stage & hospitality execution teams in ' + city.name + ', ' + city.state + '.'))
                : 'Choose your celebration city or allow location detection to see tailored services and regional starting budgets.';
        }

        if (discoveryServicesGrid && Array.isArray(services)) {
            if (services.length === 0) {
                discoveryServicesGrid.innerHTML = '<div class="col-12"><div class="alert alert-light border text-muted-ink mb-0">No active services matched for this city yet. Submit a custom inquiry and our concierge will assist.</div></div>';
            } else {
                discoveryServicesGrid.innerHTML = services.slice(0, 6).map((srv) => {
                    const imgPath = srv.cover_image || 'assets/images/designs/design-ivory-garden.jpg';
                    const imgSrc = /^https?:\/\//i.test(imgPath) ? imgPath : apiPath(imgPath);
                    const detailHref = `${apiPath('service-details.php')}?slug=${encodeURIComponent(srv.slug)}`;
                    return `
                    <div class="col-md-6 col-lg-4">
                        <article class="sd-card-editorial">
                            <a href="${detailHref}" class="sd-card-media d-block">
                                <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(srv.cover_image_alt || srv.name)}" loading="lazy">
                                ${city ? `<span class="sd-tag-pill">${escapeHtml(city.name)}</span>` : ''}
                            </a>
                            <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-champagne-dark d-inline-flex align-items-center gap-1 small fw-semibold">
                                            <i data-lucide="${escapeHtml(srv.icon_name || 'sparkles')}" class="sd-icon-xs"></i>
                                            ${escapeHtml(srv.category_name || 'Celebration Decor')}
                                        </span>
                                        <span class="sd-price-badge">From ${escapeHtml(formatInr(srv.effective_price || srv.starting_price))}</span>
                                    </div>
                                    <h5 class="font-editorial fs-4 mt-1 mb-2">
                                        <a href="${detailHref}" class="text-espresso text-decoration-none">${escapeHtml(srv.name)}</a>
                                    </h5>
                                    <p class="small text-muted-ink mb-3">${escapeHtml(srv.short_description || '')}</p>
                                </div>
                                <a href="${detailHref}" class="small fw-semibold text-champagne-dark text-decoration-none d-inline-flex align-items-center gap-1">
                                    <span>Explore Service &amp; Inquire</span>
                                    <i data-lucide="arrow-up-right" class="sd-icon-xs"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                `;
                }).join('');
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            }
        }

        // Pre-select city dropdowns on inquiry / booking forms if present
        document.querySelectorAll('select[name="city_id"]').forEach((sel) => {
            if (city && city.id) {
                sel.value = String(city.id);
            }
        });
    }

    async function selectCityBySlug(slug) {
        try {
            const res = await fetch(apiPath('api/set-city.php'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slug })
            });
            const data = await res.json();
            if (data.ok) {
                updateActiveCityUI(data.city, data.services);
                if (cityModalEl && window.bootstrap) {
                    const modalInstance = window.bootstrap.Modal.getInstance(cityModalEl);
                    if (modalInstance) modalInstance.hide();
                }
                // Reload services.php when viewing city-filtered services page so server-side query updates cleanly
                if (window.location.pathname.endsWith('services.php')) {
                    const url = new URL(window.location.href);
                    if (slug) url.searchParams.set('city', slug);
                    else url.searchParams.delete('city');
                    window.location.href = url.toString();
                }
            }
        } catch (err) {
            console.error('City selection failed:', err);
        }
    }

    function setGeoFeedback(message, isError) {
        if (geoStatusText) {
            geoStatusText.textContent = message;
            geoStatusText.classList.toggle('text-danger', Boolean(isError));
        }
        const inlineFeedback = document.getElementById('discoveryGeoStatus');
        if (inlineFeedback) {
            inlineFeedback.textContent = message;
            inlineFeedback.classList.remove('d-none');
            inlineFeedback.classList.toggle('text-danger', Boolean(isError));
        }
    }

    function runGeolocationDetection(triggerBtn) {
        if (!navigator.geolocation) {
            setGeoFeedback('Geolocation is not supported by your browser. Please search and select a city manually.', true);
            return;
        }

        const originalHtml = triggerBtn ? triggerBtn.innerHTML : '';
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.textContent = 'Detecting...';
        }
        setGeoFeedback('Requesting location permission from your browser...', false);

        navigator.geolocation.getCurrentPosition(
            async (position) => {
                try {
                    setGeoFeedback('Identifying your city...', false);
                    const res = await fetch(apiPath('api/reverse-geocode.php'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        })
                    });
                    const data = await res.json();
                    if (data.matched && data.city) {
                        setGeoFeedback('Detected ' + data.city.name + '. Showing services available in your city.', false);
                        updateActiveCityUI(data.city, data.services || []);
                        if (cityModalEl && window.bootstrap) {
                            const inst = window.bootstrap.Modal.getInstance(cityModalEl);
                            if (inst) setTimeout(() => inst.hide(), 750);
                        }
                    } else {
                        setGeoFeedback(data.message || 'Location detected, please pick the nearest service city below.', false);
                    }
                } catch (err) {
                    setGeoFeedback('Could not resolve your city automatically. Please choose from the city list.', true);
                } finally {
                    if (triggerBtn) {
                        triggerBtn.disabled = false;
                        triggerBtn.innerHTML = originalHtml;
                        if (window.lucide) window.lucide.createIcons();
                    }
                }
            },
            (geoError) => {
                let msg = 'Location permission was declined. Please choose your city manually below.';
                if (geoError && geoError.code === geoError.TIMEOUT) {
                    msg = 'Location request timed out. Please select your city manually.';
                }
                setGeoFeedback(msg, true);
                if (triggerBtn) {
                    triggerBtn.disabled = false;
                    triggerBtn.innerHTML = originalHtml;
                    if (window.lucide) window.lucide.createIcons();
                }
            },
            { enableHighAccuracy: false, timeout: 9000, maximumAge: 300000 }
        );
    }

    // Bind manual modal city buttons
    document.querySelectorAll('.sd-city-option').forEach((btn) => {
        btn.addEventListener('click', () => selectCityBySlug(btn.dataset.citySlug || ''));
    });

    // Bind homepage city discovery chips
    document.querySelectorAll('.sd-city-chip').forEach((chip) => {
        chip.addEventListener('click', () => selectCityBySlug(chip.dataset.citySlug || ''));
    });

    // Bind geolocation triggers
    if (detectBtn) {
        detectBtn.addEventListener('click', () => runGeolocationDetection(detectBtn));
    }
    if (detectBannerBtn) {
        detectBannerBtn.addEventListener('click', () => runGeolocationDetection(detectBannerBtn));
    }

    // Searchable city filter inside modal
    if (citySearchInput) {
        citySearchInput.addEventListener('input', () => {
            const term = citySearchInput.value.trim().toLowerCase();
            let visibleCount = 0;
            document.querySelectorAll('.sd-city-item').forEach((item) => {
                const haystack = item.dataset.citySearch || '';
                const match = term === '' || haystack.includes(term);
                item.classList.toggle('d-none', !match);
                if (match) visibleCount++;
            });
            if (cityNoMatches) {
                cityNoMatches.classList.toggle('d-none', visibleCount > 0);
            }
        });
    }
})();

