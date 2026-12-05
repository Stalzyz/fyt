/* ==========================================================================
   GYMIT Landing Page — Interactive Scripts
   ========================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('js-enabled');

    // 1. Sticky Nav Shadow on Scroll
    const nav = document.getElementById('gmNav');
    function onScroll() {
        if (!nav) return;
        if (window.scrollY > 18) {
            nav.classList.add('is-scrolled');
        } else {
            nav.classList.remove('is-scrolled');
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // 2. Mobile Navigation Drawer
    const navToggle = document.getElementById('gmNavToggle');
    const mobileMenu = document.getElementById('gmMobileMenu');
    if (navToggle && mobileMenu) {
        navToggle.addEventListener('click', function () {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            mobileMenu.classList.toggle('is-open', !expanded);
        });

        mobileMenu.querySelectorAll('a, button').forEach(function (el) {
            el.addEventListener('click', function () {
                navToggle.setAttribute('aria-expanded', 'false');
                mobileMenu.classList.remove('is-open');
            });
        });
    }

    // 3. FAQ Accordion
    const faqItems = document.querySelectorAll('.gm-faq-item');
    faqItems.forEach(function (item) {
        const trigger = item.querySelector('.gm-faq-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', function () {
            const isOpen = item.classList.contains('is-open');
            faqItems.forEach(function (other) {
                other.classList.remove('is-open');
                const btn = other.querySelector('.gm-faq-trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // 4. Live Interactive White-Label Branding Customiser
    const brandPreview = document.getElementById('gmBrandPreview');
    const brandNameInput = document.getElementById('gmBrandNameInput');
    const brandNameDisplays = document.querySelectorAll('[data-brand-name]');
    const brandInitial = document.getElementById('gmBrandInitial');
    const swatches = document.querySelectorAll('.gm-swatch');

    swatches.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const color = btn.getAttribute('data-color');
            if (!color || !brandPreview) return;
            swatches.forEach(function (s) { s.classList.remove('is-active'); });
            btn.classList.add('is-active');
            brandPreview.style.setProperty('--preview-accent', color);
        });
    });

    if (brandNameInput) {
        brandNameInput.addEventListener('input', function () {
            const val = brandNameInput.value.trim() || 'APEX ATHLETIC';
            brandNameDisplays.forEach(function (el) {
                el.textContent = val;
            });
            if (brandInitial) {
                brandInitial.textContent = val.charAt(0).toUpperCase();
            }
        });
    }

    // 5. Book a Free Demo Modal
    const demoModal = document.getElementById('gmDemoModal');
    const demoForm = document.getElementById('gmDemoForm');
    const demoSuccess = document.getElementById('gmDemoSuccess');
    const openDemoBtns = document.querySelectorAll('[data-open-demo]');
    const closeDemoBtns = document.querySelectorAll('[data-close-demo]');

    function openDemoModal() {
        if (!demoModal) return;
        demoModal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        const firstInput = demoModal.querySelector('input');
        if (firstInput) firstInput.focus();
    }

    function closeDemoModal() {
        if (!demoModal) return;
        demoModal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    openDemoBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (demoForm) demoForm.style.display = 'block';
            if (demoSuccess) demoSuccess.classList.remove('is-visible');
            openDemoModal();
        });
    });

    closeDemoBtns.forEach(function (btn) {
        btn.addEventListener('click', closeDemoModal);
    });

    if (demoModal) {
        demoModal.addEventListener('click', function (e) {
            if (e.target === demoModal) closeDemoModal();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && demoModal && demoModal.classList.contains('is-open')) {
            closeDemoModal();
        }
    });

    if (demoForm && demoSuccess) {
        demoForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const submitBtn = document.getElementById('gmDemoSubmitBtn');
            const errBox = document.getElementById('gmDemoError');
            const name = (document.getElementById('gmDemoName')?.value || '').trim();
            const company = (document.getElementById('gmDemoGym')?.value || '').trim();
            const phone = (document.getElementById('gmDemoPhone')?.value || '').trim();
            const email = (document.getElementById('gmDemoEmail')?.value || '').trim();
            const outlets = (document.getElementById('gmDemoOutlets')?.value || '1').trim();
            const extraNotes = (document.getElementById('gmDemoNotes')?.value || '').trim();

            if (!name || !company || !phone || !email) {
                if (errBox) {
                    errBox.textContent = 'Please complete all required fields (Name, Gym Name, Phone, Email).';
                    errBox.style.display = 'block';
                }
                return;
            }

            const endpoint = demoForm.getAttribute('data-grekam-api') || 'https://garage.grekam.in/api/public/demo-lead';
            const tenantId = demoForm.getAttribute('data-tenant-id') || 'ws_default_admin';
            const workspaceId = demoForm.getAttribute('data-workspace-id') || 'cmuwlv81q0001l5cnzek4kzme';

            const formattedNotes = 'Bengrid Demo Lead | Outlets: ' + outlets + (extraNotes ? ' | Notes: ' + extraNotes : '');

            if (errBox) errBox.style.display = 'none';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting...';
            }

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: name,
                        company: company,
                        phone: phone,
                        email: email,
                        partnerCode: workspaceId,
                        workspaceId: workspaceId,
                        tenantId: tenantId,
                        roleInterest: 'CRM_CLIENT',
                        notes: formattedNotes,
                    }),
                });

                const data = await res.json().catch(function () { return {}; });
                if (!res.ok || data.success === false) {
                    throw new Error(data.error || data.message || 'Unable to submit your request right now.');
                }

                demoForm.reset();
                demoForm.style.display = 'none';
                demoSuccess.classList.add('is-visible');
            } catch (err) {
                if (errBox) {
                    errBox.textContent = err.message || 'Could not reach the server. Please try again or contact us on WhatsApp.';
                    errBox.style.display = 'block';
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Request Free Demo';
                }
            }
        });
    }

    // 6. Scroll Reveal Observer
    const reveals = document.querySelectorAll('.gm-reveal');
    if ('IntersectionObserver' in window && reveals.length) {
        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
    }
    // 7. Kinetic Curtain Reveal Hero Slideshow (Option 2 — Awwwards style)
    const curtainHero = document.getElementById('gmCurtainHero');
    if (curtainHero) {
        const slides = Array.from(curtainHero.querySelectorAll('.gm-curtain-slide'));
        const prevBtn = document.getElementById('gmHeroPrev');
        const nextBtn = document.getElementById('gmHeroNext');
        const nextPreview = document.getElementById('gmHeroNextPreview');
        const nextThumb = document.getElementById('gmHeroNextThumb');
        const nextLabel = document.getElementById('gmHeroNextLabel');
        const indexEl = document.getElementById('gmHeroIndex');
        const kickerEl = document.getElementById('gmHeroSlideKicker');
        const titleEl = document.getElementById('gmHeroSlideTitle');
        const subEl = document.getElementById('gmHeroSlideSub');
        const progressEl = document.getElementById('gmHeroProgressFill');
        const dots = Array.from(curtainHero.querySelectorAll('.gm-curtain-dot'));

        let current = 0;
        let isAnimating = false;
        let timer = null;
        const DURATION = 5200;

        function pad2(n) {
            return n < 10 ? '0' + n : '' + n;
        }

        function updateMeta(idx) {
            const active = slides[idx];
            const nextIdx = (idx + 1) % slides.length;
            const nextSlide = slides[nextIdx];

            if (indexEl) indexEl.textContent = pad2(idx + 1);

            // Kinetic upward text reveal
            [kickerEl, titleEl, subEl].forEach(function (el) {
                if (!el) return;
                el.classList.remove('is-in');
                void el.offsetWidth;
            });

            if (kickerEl) kickerEl.textContent = active.getAttribute('data-kicker') || '';
            if (titleEl) titleEl.innerHTML = active.getAttribute('data-title') || '';
            if (subEl) subEl.textContent = active.getAttribute('data-sub') || '';

            requestAnimationFrame(function () {
                [kickerEl, titleEl, subEl].forEach(function (el) {
                    if (el) el.classList.add('is-in');
                });
            });

            if (nextThumb && nextSlide) {
                nextThumb.src = nextSlide.getAttribute('data-img') || '';
                nextThumb.alt = nextSlide.getAttribute('data-label') || 'Next';
            }
            if (nextLabel && nextSlide) {
                nextLabel.textContent = nextSlide.getAttribute('data-label') || '';
            }

            dots.forEach(function (d, i) {
                d.classList.toggle('is-active', i === idx);
            });

            if (progressEl) {
                progressEl.style.transition = 'none';
                progressEl.style.transform = 'scaleX(0)';
                void progressEl.offsetWidth;
                progressEl.style.transition = 'transform ' + DURATION + 'ms linear';
                progressEl.style.transform = 'scaleX(1)';
            }
        }

        function goTo(targetIdx) {
            if (isAnimating || targetIdx === current || !slides.length) return;
            isAnimating = true;

            const prevSlide = slides[current];
            const nextSlide = slides[targetIdx];

            slides.forEach(function (s) {
                if (s !== prevSlide && s !== nextSlide) {
                    s.classList.remove('is-active', 'is-under', 'is-entering');
                }
            });

            prevSlide.classList.remove('is-active', 'is-entering');
            prevSlide.classList.add('is-under');

            nextSlide.classList.remove('is-under');
            nextSlide.classList.add('is-entering');
            void nextSlide.offsetWidth;
            nextSlide.classList.add('is-active');

            current = targetIdx;
            updateMeta(current);

            setTimeout(function () {
                prevSlide.classList.remove('is-under');
                nextSlide.classList.remove('is-entering');
                isAnimating = false;
            }, 950);

            resetTimer();
        }

        function next() {
            goTo((current + 1) % slides.length);
        }

        function prev() {
            goTo((current - 1 + slides.length) % slides.length);
        }

        function resetTimer() {
            if (timer) clearInterval(timer);
            timer = setInterval(next, DURATION);
        }

        if (nextBtn) nextBtn.addEventListener('click', next);
        if (prevBtn) prevBtn.addEventListener('click', prev);
        if (nextPreview) nextPreview.addEventListener('click', next);
        dots.forEach(function (d, i) {
            d.addEventListener('click', function () { goTo(i); });
        });

        // Mobile touch swipe support
        let touchStartX = 0;
        curtainHero.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        curtainHero.addEventListener('touchend', function (e) {
            const diff = e.changedTouches[0].screenX - touchStartX;
            if (Math.abs(diff) > 45) {
                if (diff < 0) next();
                else prev();
            }
        }, { passive: true });

        // Initialize slide 0
        if (slides[0]) {
            slides[0].classList.add('is-active');
            updateMeta(0);
            resetTimer();
        }
    }
})();
