/* ==========================================================================
   GYMIT — Universal Contextual Quick-Create System
   Allows creating Coaches, Categories, Outlets, Membership Plans, Finance
   Types & Exercises inline without losing active form or modal state.
   ========================================================================== */
(function () {
    'use strict';

    const DEFINITIONS = {
        coach: {
            title: 'Add New Coach',
            subtitle: 'Create a coach immediately and select them in your current form.',
            fields: [
                { name: 'name', label: 'Coach Full Name', type: 'text', required: true, placeholder: 'e.g. Vikram Sen' },
                { name: 'email', label: 'Email Address', type: 'email', required: true, placeholder: 'coach@yourgym.com' },
                { name: 'phone_number', label: 'Mobile Number', type: 'text', required: false, placeholder: 'Optional phone' },
                { name: 'qualification', label: 'Specialisation', type: 'text', required: false, placeholder: 'e.g. Strength & HIIT' },
                { name: 'availability', label: 'Availability / Hours', type: 'text', required: false, placeholder: 'e.g. Mon–Sat, 6 AM – 2 PM' },
            ],
        },
        category: {
            title: 'Add New Category',
            subtitle: 'Create a category for members or classes without leaving this screen.',
            fields: [
                { name: 'title', label: 'Category Name', type: 'text', required: true, placeholder: 'e.g. Strength Training, Yoga, General' },
            ],
        },
        outlet: {
            title: 'Add New Outlet / Branch',
            subtitle: 'Register a gym location and assign it right away.',
            fields: [
                { name: 'name', label: 'Outlet Name', type: 'text', required: true, placeholder: 'e.g. Downtown Flagship' },
                { name: 'address', label: 'Address', type: 'text', required: false, placeholder: 'Street address' },
                { name: 'city', label: 'City', type: 'text', required: false, placeholder: 'City' },
                { name: 'phone', label: 'Contact Phone', type: 'text', required: false, placeholder: 'Phone number' },
            ],
        },
        membership_plan: {
            title: 'Add Membership Plan',
            subtitle: 'Create an active membership plan and select it immediately.',
            fields: [
                { name: 'title', label: 'Plan Name', type: 'text', required: true, placeholder: 'e.g. Monthly Pro Access' },
                {
                    name: 'package',
                    label: 'Billing Duration',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'monthly', label: 'Monthly' },
                        { value: 'quarterly', label: 'Quarterly (3 Months)' },
                        { value: 'half_yearly', label: 'Half-Yearly (6 Months)' },
                        { value: 'yearly', label: 'Annual (12 Months)' },
                        { value: 'lifetime', label: 'Lifetime' },
                    ],
                },
                { name: 'amount', label: 'Price / Fee', type: 'number', required: true, placeholder: 'e.g. 50' },
            ],
        },
        finance_type: {
            title: 'Add Billing / Expense Category',
            subtitle: 'Create an invoice or expense category inline.',
            fields: [
                { name: 'title', label: 'Category Title', type: 'text', required: true, placeholder: 'e.g. Personal Training Fee' },
                {
                    name: 'type',
                    label: 'Applies To',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'invoice', label: 'Invoice / Income' },
                        { value: 'expense', label: 'Expense' },
                    ],
                },
            ],
        },
        exercise: {
            title: 'Add Exercise',
            subtitle: 'Add an exercise to your gym library and select it immediately.',
            fields: [
                { name: 'title', label: 'Exercise Name', type: 'text', required: true, placeholder: 'e.g. Barbell Back Squat' },
            ],
        },
    };

    let activeTargetSelector = null;
    let activeEntity = null;

    function getModalEl() {
        return document.getElementById('gmQuickCreateOverlay');
    }

    function closeQuickModal() {
        const overlay = getModalEl();
        if (overlay) overlay.style.display = 'none';
    }

    function openQuickModal(entity, targetSelector) {
        const def = DEFINITIONS[entity];
        const overlay = getModalEl();
        if (!def || !overlay) return;

        activeEntity = entity;
        activeTargetSelector = targetSelector;

        document.getElementById('gmQcTitle').textContent = def.title;
        document.getElementById('gmQcSubtitle').textContent = def.subtitle;
        const errBox = document.getElementById('gmQcError');
        errBox.style.display = 'none';
        errBox.textContent = '';

        const fieldsHost = document.getElementById('gmQcFields');
        fieldsHost.innerHTML = def.fields.map(function (f) {
            if (f.type === 'select') {
                const opts = f.options.map(o => `<option value="${o.value}">${o.label}</option>`).join('');
                return `
                    <div class="mb-3">
                        <label class="form-label">${f.label}${f.required ? ' <span class="text-danger">*</span>' : ''}</label>
                        <select name="${f.name}" class="form-select" ${f.required ? 'required' : ''}>${opts}</select>
                    </div>
                `;
            }
            return `
                <div class="mb-3">
                    <label class="form-label">${f.label}${f.required ? ' <span class="text-danger">*</span>' : ''}</label>
                    <input type="${f.type}" name="${f.name}" class="form-control" placeholder="${f.placeholder || ''}" ${f.required ? 'required' : ''} ${f.type === 'number' ? 'min="0" step="0.01"' : ''}>
                </div>
            `;
        }).join('');

        overlay.style.display = 'flex';
        const firstInput = fieldsHost.querySelector('input, select');
        if (firstInput) firstInput.focus();
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-gm-quick-create]');
        if (trigger) {
            e.preventDefault();
            openQuickModal(
                trigger.getAttribute('data-gm-quick-create'),
                trigger.getAttribute('data-target-select')
            );
            return;
        }

        if (e.target.closest('[data-gm-qc-close]') || e.target.id === 'gmQuickCreateOverlay') {
            closeQuickModal();
        }
    });

    document.addEventListener('submit', async function (e) {
        if (e.target.id !== 'gmQuickCreateForm') return;
        e.preventDefault();

        const submitBtn = document.getElementById('gmQcSubmitBtn');
        const errBox = document.getElementById('gmQcError');
        const formData = new FormData(e.target);
        const payload = Object.fromEntries(formData.entries());
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        submitBtn.disabled = true;
        errBox.style.display = 'none';

        try {
            const baseUrl = document.getElementById('gmQuickCreateOverlay')?.getAttribute('data-endpoint-base') || '/quick-create';
            const res = await fetch(`${baseUrl}/${activeEntity}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (!res.ok || !json.ok) {
                const msg = json.message || Object.values(json.errors || {}).flat().join(' ') || 'Unable to create record.';
                errBox.textContent = msg;
                errBox.style.display = 'block';
                return;
            }

            // Inject option into target <select> (supports standard & multiple & Select2!)
            if (activeTargetSelector) {
                document.querySelectorAll(activeTargetSelector).forEach(function (selectEl) {
                    let existing = Array.from(selectEl.options).find(o => String(o.value) === String(json.id));
                    if (!existing) {
                        existing = new Option(json.label, json.id, true, true);
                        selectEl.add(existing);
                    } else {
                        existing.selected = true;
                    }

                    if (window.jQuery && window.jQuery(selectEl).hasClass('select2-hidden-accessible')) {
                        window.jQuery(selectEl).trigger('change');
                    } else {
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }

            closeQuickModal();
        } catch (_) {
            errBox.textContent = 'Network error while saving. Please try again.';
            errBox.style.display = 'block';
        } finally {
            submitBtn.disabled = false;
        }
    });
})();
