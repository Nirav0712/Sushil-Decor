/**
 * Sushil Decor - Frontend Motion, Sliders & UI Interactions
 */
(function () {
    'use strict';

    // 1. Initialize Lucide Icons
    if (window.lucide) {
        window.lucide.createIcons();
    }

    // 2. Sticky Header Scroll Elevation
    const mainHeader = document.getElementById('mainHeader');
    if (mainHeader) {
        const onScroll = () => {
            mainHeader.classList.toggle('is-scrolled', window.scrollY > 24);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // 3. Initialize AOS Scroll Reveals
    if (window.AOS) {
        window.AOS.init({
            duration: 750,
            easing: 'ease-out-cubic',
            once: true,
            offset: 60
        });
    }

    // 4. Hero Swiper Slider
    const heroEl = document.querySelector('.sd-hero-swiper');
    if (heroEl && window.Swiper) {
        new window.Swiper(heroEl, {
            loop: heroEl.querySelectorAll('.swiper-slide').length > 1,
            speed: 950,
            effect: 'fade',
            fadeEffect: { crossFade: true },
            autoplay: {
                delay: 5500,
                disableOnInteraction: false
            },
            navigation: {
                nextEl: '.sd-hero-next',
                prevEl: '.sd-hero-prev'
            },
            pagination: {
                el: '.sd-hero-pagination',
                clickable: true
            }
        });
    }

    // 5. Featured Designs Carousel (if present)
    const designsSwiperEl = document.querySelector('.sd-designs-swiper');
    if (designsSwiperEl && window.Swiper) {
        new window.Swiper(designsSwiperEl, {
            slidesPerView: 1.15,
            spaceBetween: 20,
            grabCursor: true,
            pagination: {
                el: '.sd-designs-pagination',
                clickable: true
            },
            breakpoints: {
                768: { slidesPerView: 2.2, spaceBetween: 24 },
                1200: { slidesPerView: 3, spaceBetween: 28 }
            }
        });
    }

    // 6. GSAP Entrance & Parallax Polish
    if (window.gsap) {
        if (window.ScrollTrigger) {
            window.gsap.registerPlugin(window.ScrollTrigger);
        }

        const heroElements = document.querySelectorAll('.swiper-slide-active .gsap-hero-stagger');
        if (heroElements.length > 0) {
            window.gsap.from(heroElements, {
                y: 26,
                opacity: 0,
                duration: 0.85,
                stagger: 0.12,
                ease: 'power3.out',
                clearProps: 'transform'
            });
        }
    }

    // 7. Design Detail Image Switcher
    const mainDesignImage = document.getElementById('mainDesignImage');
    const thumbButtons = document.querySelectorAll('.sd-thumb-btn');
    if (mainDesignImage && thumbButtons.length > 0) {
        thumbButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextSrc = btn.dataset.fullSrc;
                if (nextSrc) {
                    mainDesignImage.src = nextSrc;
                    thumbButtons.forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                }
            });
        });
    }

    // 8. Gallery Lightbox Modal (with Prev/Next & Keyboard Arrow Navigation)
    const galleryModalEl = document.getElementById('galleryLightboxModal');
    if (galleryModalEl) {
        const img = galleryModalEl.querySelector('#lightboxImage');
        const title = galleryModalEl.querySelector('#lightboxTitle');
        const caption = galleryModalEl.querySelector('#lightboxCaption');
        const counter = galleryModalEl.querySelector('#lightboxCounter');
        const prevBtn = galleryModalEl.querySelector('#lightboxPrevBtn');
        const nextBtn = galleryModalEl.querySelector('#lightboxNextBtn');
        let triggers = [];
        let currentIndex = 0;

        const showIndex = (idx) => {
            if (!triggers.length) return;
            currentIndex = (idx + triggers.length) % triggers.length;
            const item = triggers[currentIndex];
            if (img) {
                img.src = item.dataset.imgSrc || '';
                img.alt = item.dataset.imgTitle || 'Gallery inspiration';
            }
            if (title) title.textContent = item.dataset.imgTitle || '';
            if (caption) caption.textContent = item.dataset.imgCaption || '';
            if (counter) {
                counter.textContent = triggers.length > 1 ? `${currentIndex + 1} / ${triggers.length}` : '';
                counter.style.display = triggers.length > 1 ? '' : 'none';
            }
        };

        galleryModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;
            triggers = Array.from(document.querySelectorAll('[data-bs-target="#galleryLightboxModal"], .sd-lightbox-trigger'));
            const foundIdx = triggers.indexOf(trigger);
            if (foundIdx === -1) {
                triggers = [trigger];
                currentIndex = 0;
            } else {
                currentIndex = foundIdx;
            }
            const showNav = triggers.length > 1;
            if (prevBtn) prevBtn.style.display = showNav ? '' : 'none';
            if (nextBtn) nextBtn.style.display = showNav ? '' : 'none';
            showIndex(currentIndex);
        });

        if (prevBtn) {
            prevBtn.addEventListener('click', () => showIndex(currentIndex - 1));
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => showIndex(currentIndex + 1));
        }
        document.addEventListener('keydown', (e) => {
            if (!galleryModalEl.classList.contains('show')) return;
            if (e.key === 'ArrowLeft') showIndex(currentIndex - 1);
            if (e.key === 'ArrowRight') showIndex(currentIndex + 1);
        });
    }

    // 9. Public Form Validation & Duplicate-Submit Protection
    document.querySelectorAll('form.sd-validate-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const phoneInput = form.querySelector('input[name="customer_phone"]');
            if (phoneInput && phoneInput.value.trim() !== '') {
                const digits = phoneInput.value.replace(/\D/g, '');
                if (digits.length < 10 || digits.length > 15) {
                    phoneInput.setCustomValidity('Please enter a valid 10 to 15 digit phone number.');
                } else {
                    phoneInput.setCustomValidity('');
                }
            }

            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                if (submitBtn.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                submitBtn.dataset.submitting = '1';
                submitBtn.disabled = true;
                const origText = submitBtn.textContent.trim();
                submitBtn.textContent = origText ? 'Submitting...' : 'Submitting...';
            }
        });

        form.querySelectorAll('input[name="customer_phone"]').forEach((el) => {
            el.addEventListener('input', () => el.setCustomValidity(''));
        });
    });
})();

