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

            const formattedNotes = 'GYMIT OS Demo Lead | Outlets: ' + outlets + (extraNotes ? ' | Notes: ' + extraNotes : '');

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
})();
