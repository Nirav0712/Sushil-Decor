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
                submitBtn.dataset.origHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting...';
            }
        });

        form.querySelectorAll('input[name="customer_phone"]').forEach((el) => {
            el.addEventListener('input', () => el.setCustomValidity(''));
        });
    });

    // Restore submit button state if returning via browser bfcache
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('form.sd-validate-form button[type="submit"]').forEach((btn) => {
            btn.disabled = false;
            delete btn.dataset.submitting;
            if (btn.dataset.origHtml) {
                btn.innerHTML = btn.dataset.origHtml;
            }
        });
    });

    // 10. IntersectionObserver Smooth Reveals
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealEls = document.querySelectorAll('.sd-reveal');
    if (revealEls.length > 0) {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach((el) => el.classList.add('is-visible'));
        } else {
            const obs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            revealEls.forEach((el) => obs.observe(el));
        }
    }

    // 11. Floating Celebration Atmosphere: Scroll Particles & Scroll-Reverse Balloon
    const atmosphereLayer = document.getElementById('sdAtmosphereLayer');
    const reverseBalloon = document.getElementById('sdReverseBalloon');
    if (atmosphereLayer && !prefersReducedMotion) {
        const isMobile = window.innerWidth < 768;
        const maxPool = isMobile ? 4 : 10;
        const particleColors = ['#B89152', '#E9A52B', '#EBCFC8', '#A8AD91'];
        const particles = [];
        let lastScrollY = window.scrollY;
        let lastParticleAt = 0;

        // Capped pool of subtle floating gold/floral particles (no unlimited DOM nodes)
        for (let i = 0; i < maxPool; i++) {
            const dot = document.createElement('span');
            dot.className = 'sd-gold-particle';
            dot.style.background = particleColors[i % particleColors.length];
            atmosphereLayer.appendChild(dot);
            particles.push({ el: dot, active: false });
        }

        const spawnScrollParticle = () => {
            if (document.hidden) return;
            const now = performance.now();
            if (now - lastParticleAt < (isMobile ? 750 : 380)) return;
            const slot = particles.find((p) => !p.active);
            if (!slot) return;
            lastParticleAt = now;
            slot.active = true;
            const x = 6 + Math.random() * 88;
            const y = 30 + Math.random() * 55;
            const driftX = (Math.random() - 0.5) * 34;
            slot.el.style.left = x + '%';
            slot.el.style.top = y + '%';
            slot.el.style.opacity = '0.55';
            slot.el.style.transform = 'translate3d(0, 0, 0) scale(1)';
            slot.el.style.transition = 'transform 2.4s ease-out, opacity 2.4s ease-out';
            requestAnimationFrame(() => {
                slot.el.style.transform = `translate3d(${driftX}px, -48px, 0) scale(0.4)`;
                slot.el.style.opacity = '0';
            });
            setTimeout(() => { slot.active = false; }, 2450);
        };

        // Scroll-Reverse Signature Balloon (follows upward scroll with smooth rAF interpolation)
        let reverseTargetY = 0;
        let reverseCurrentY = 0;
        let reverseOpacity = 0;
        let reverseTimer = null;
        let rafRunning = false;

        const tickReverseBalloon = () => {
            if (!reverseBalloon || document.hidden) {
                rafRunning = false;
                return;
            }
            reverseCurrentY += (reverseTargetY - reverseCurrentY) * 0.08;
            const swayX = Math.sin(performance.now() / 650) * 8;
            reverseBalloon.style.opacity = String(reverseOpacity);
            reverseBalloon.style.transform = `translate3d(${swayX.toFixed(1)}px, ${reverseCurrentY.toFixed(1)}px, 0)`;

            if (reverseOpacity > 0.01 || Math.abs(reverseTargetY - reverseCurrentY) > 0.5) {
                requestAnimationFrame(tickReverseBalloon);
            } else {
                rafRunning = false;
            }
        };

        window.addEventListener('scroll', () => {
            const curY = window.scrollY;
            const delta = curY - lastScrollY;
            lastScrollY = curY;

            if (delta > 10 && curY > 140) {
                spawnScrollParticle();
            }

            if (reverseBalloon && !isMobile) {
                if (delta < -6 && curY > 180) {
                    reverseOpacity = 0.62;
                    reverseTargetY = Math.max(-90, Math.min(20, reverseTargetY + delta * 0.25));
                    if (!rafRunning) {
                        rafRunning = true;
                        requestAnimationFrame(tickReverseBalloon);
                    }
                    clearTimeout(reverseTimer);
                    reverseTimer = setTimeout(() => {
                        reverseOpacity = 0;
                        reverseTargetY = 0;
                    }, 1400);
                } else if (curY <= 120) {
                    reverseOpacity = 0;
                }
            }
        }, { passive: true });
    }

    // 12. Server-Confirmed Form Success Celebration Burst (ONLY runs when server renders data-sd-celebrate="1")
    document.querySelectorAll('[data-sd-celebrate="1"]').forEach((card) => {
        if (prefersReducedMotion) return;
        const colors = ['#B89152', '#E9A52B', '#EBCFC8', '#A9573F', '#A8AD91'];
        for (let i = 0; i < 16; i++) {
            const petal = document.createElement('span');
            petal.className = 'sd-petal-burst';
            const angle = (Math.PI * 2 * i) / 16;
            const dist = 42 + Math.random() * 68;
            petal.style.left = (25 + Math.random() * 50) + '%';
            petal.style.top = (25 + Math.random() * 40) + '%';
            petal.style.background = colors[i % colors.length];
            petal.style.setProperty('--tx', (Math.cos(angle) * dist).toFixed(1) + 'px');
            petal.style.setProperty('--ty', (Math.sin(angle) * dist - 22).toFixed(1) + 'px');
            petal.style.animationDelay = (i * 0.04) + 's';
            card.appendChild(petal);
            setTimeout(() => petal.remove(), 1900);
        }
    });
})();

