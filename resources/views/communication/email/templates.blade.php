@extends('layouts.app')
@section('page-title', __('Email Template Centre'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('automation.index') }}">{{ __('Automation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Email Templates') }}</li>
@endsection

@php
    $templateVariables = [
        'member_name' => 'Member Name',
        'gym_name' => 'Gym Name',
        'membership_plan' => 'Membership Plan',
        'start_date' => 'Start Date',
        'expiry_date' => 'Expiry Date',
        'days_remaining' => 'Days Remaining',
        'offer_title' => 'Offer Title',
        'discount_code' => 'Discount Code',
        'valid_until' => 'Offer Valid Until',
        'login_url' => 'Member Portal URL',
    ];
@endphp

@section('content')
<div class="gm-module-shell">
    <x-gymit.communication-nav />

    <div>
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">{{ __('Search templates') }}</label>
                        <input name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('Search by name or subject') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Category') }}</label>
                        <select name="category" class="form-select">
                            <option value="">{{ __('All Categories') }}</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c }}" {{ request('category') === $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Status') }}</label>
                        <select name="status" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach (['draft', 'active', 'archived'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-secondary w-100">{{ __('Filter') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-0">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Email Templates') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Create, edit, and preview branded email templates with dynamic member variables') }}</p>
                </div>
                <button type="button" class="btn btn-primary" id="gmBtnNewEmailTpl">
                    <i class="ti ti-plus me-1"></i>{{ __('Create Template') }}
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Subject') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Updated') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $t)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-white">{{ $t->name }}</div>
                                    @if (!empty($t->internal_description))
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($t->internal_description, 70) }}</div>
                                    @endif
                                </td>
                                <td><span class="badge bg-dark border border-secondary text-light">{{ $t->category ?: '—' }}</span></td>
                                <td class="text-wrap" style="max-width: 280px;">{{ $t->subject }}</td>
                                <td><x-gymit.status-badge :status="$t->status" /></td>
                                <td class="small text-muted">{{ optional($t->updated_at)->format('d M Y, H:i') ?: '—' }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-light me-1 gm-tpl-edit"
                                        data-template='@json($t)' title="{{ __('Edit') }}">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info me-1 gm-tpl-preview"
                                        data-id="{{ $t->id }}" title="{{ __('Preview') }}">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-1 gm-tpl-duplicate"
                                        data-id="{{ $t->id }}" title="{{ __('Duplicate') }}">
                                        <i class="ti ti-copy"></i>
                                    </button>
                                    @if ($t->status !== 'archived')
                                        <button type="button" class="btn btn-sm btn-outline-danger gm-tpl-archive"
                                            data-id="{{ $t->id }}" title="{{ __('Archive') }}">
                                            <i class="ti ti-archive"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-mail"
                                        :title="__('No email templates found')"
                                        :description="__('Create active email templates to power automated member onboarding, validity warnings, and promotional offers.')"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($templates->hasPages())
                <div class="card-footer">{{ $templates->links() }}</div>
            @endif
        </div>
    </div>
</div>

{{-- Create / Edit Email Template Modal --}}
<div class="modal fade" id="gmEmailTplModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="gmEmailTplModalTitle">{{ __('Create Email Template') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <form id="gmEmailTplForm">
                <div class="modal-body">
                    <input type="hidden" id="gmTplId" value="">

                    <div id="gmTplPresetBar" class="mb-3 p-3 rounded border" style="background: rgba(57,230,0,0.05); border-color: var(--gm-border, #303847) !important;">
                        <div class="small fw-semibold text-white mb-2">{{ __('Quick-fill from a starter template:') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($defaultPresets as $idx => $preset)
                                <button type="button" class="btn btn-sm btn-outline-primary gm-tpl-preset" data-preset-idx="{{ $idx }}">
                                    <i class="ti ti-star me-1"></i>{{ $preset['name'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div id="gmTplAlert" class="alert alert-danger d-none py-2 small"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Template Name') }} <span class="text-danger">*</span></label>
                            <input type="text" id="gmTplName" class="form-control" required placeholder="{{ __('e.g. Welcome Onboarding') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Category') }}</label>
                            <select id="gmTplCategory" class="form-select">
                                @foreach ($categories as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Status') }}</label>
                            <select id="gmTplStatus" class="form-select">
                                <option value="active">{{ __('Active') }}</option>
                                <option value="draft">{{ __('Draft') }}</option>
                                <option value="archived">{{ __('Archived') }}</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Email Subject') }} <span class="text-danger">*</span></label>
                            <input type="text" id="gmTplSubject" class="form-control" required placeholder="{{ __('Welcome to') }} @{{gym_name}}, @{{member_name}}!">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Preheader (inbox preview text)') }}</label>
                            <input type="text" id="gmTplPreheader" class="form-control" placeholder="{{ __('Short summary shown next to the subject line') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Internal Description') }}</label>
                            <input type="text" id="gmTplDesc" class="form-control" placeholder="{{ __('When should this template be used?') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label d-flex justify-content-between align-items-center">
                                <span>{{ __('Insert Dynamic Variable') }}</span>
                                <span class="small text-muted">{{ __('Click a chip to insert into the focused field') }}</span>
                            </label>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($templateVariables as $varKey => $varLabel)
                                    @php $varToken = '{' . '{' . $varKey . '}' . '}'; @endphp
                                    <button type="button" class="btn btn-sm btn-outline-secondary gm-var-chip"
                                        data-var="{{ $varToken }}"
                                        title="{{ $varLabel }}"
                                        style="font-family: 'JetBrains Mono', monospace; font-size: 11.5px;">
                                        {{ $varToken }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Email Body (HTML supported)') }} <span class="text-danger">*</span></label>
                            <textarea id="gmTplBody" class="form-control" rows="10" required
                                style="font-family: 'JetBrains Mono', monospace; font-size: 12.5px;"
                                placeholder="<p>Hi @{{member_name}},</p>"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="gmTplSubmitBtn">{{ __('Save Template') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Preview Modal --}}
<div class="modal fade" id="gmEmailPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">{{ __('Template Preview') }}</h5>
                    <small class="text-muted" id="gmPreviewSubject"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body bg-white text-dark rounded-bottom p-4" id="gmPreviewHtml"></div>
        </div>
    </div>
</div>
@endsection

@php
    $tplJsConfig = [
        'storeUrl' => route('communication.email.templates.store'),
        'baseUrl' => route('communication.email.templates'),
        'loginUrl' => route('login'),
        'presets' => $defaultPresets,
        'gymName' => !empty(getSettingsValByName('company_name'))
            ? getSettingsValByName('company_name')
            : (!empty(getSettingsValByName('app_name')) ? getSettingsValByName('app_name') : 'Bengrid'),
        'createTitle' => __('Create Email Template'),
        'editTitle' => __('Edit Email Template'),
        'archiveConfirm' => __('Archive this email template?'),
    ];
@endphp
@push('script-page')
<script>
(function () {
    const cfg = @json($tplJsConfig);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const storeUrl = cfg.storeUrl;
    const baseUrl = cfg.baseUrl;
    const presets = cfg.presets || [];
    const gymName = cfg.gymName || 'Bengrid';

    const modalEl = document.getElementById('gmEmailTplModal');
    const previewEl = document.getElementById('gmEmailPreviewModal');
    const form = document.getElementById('gmEmailTplForm');
    const alertBox = document.getElementById('gmTplAlert');
    const submitBtn = document.getElementById('gmTplSubmitBtn');

    const fields = {
        id: document.getElementById('gmTplId'),
        name: document.getElementById('gmTplName'),
        category: document.getElementById('gmTplCategory'),
        status: document.getElementById('gmTplStatus'),
        subject: document.getElementById('gmTplSubject'),
        preheader: document.getElementById('gmTplPreheader'),
        desc: document.getElementById('gmTplDesc'),
        body: document.getElementById('gmTplBody'),
    };

    let lastFocused = fields.body;
    [fields.subject, fields.preheader, fields.body].forEach(el => {
        el.addEventListener('focus', () => { lastFocused = el; });
    });

    function showError(msg) {
        alertBox.textContent = msg || 'Unable to save template.';
        alertBox.classList.remove('d-none');
    }

    function clearError() {
        alertBox.classList.add('d-none');
        alertBox.textContent = '';
    }

    function openCreateModal() {
        clearError();
        document.getElementById('gmEmailTplModalTitle').textContent = cfg.createTitle;
        document.getElementById('gmTplPresetBar').classList.remove('d-none');
        fields.id.value = '';
        fields.name.value = '';
        fields.category.value = 'Welcome Email';
        fields.status.value = 'active';
        fields.subject.value = '';
        fields.preheader.value = '';
        fields.desc.value = '';
        fields.body.value = '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function openEditModal(tpl) {
        clearError();
        document.getElementById('gmEmailTplModalTitle').textContent = cfg.editTitle;
        document.getElementById('gmTplPresetBar').classList.add('d-none');
        fields.id.value = tpl.id || '';
        fields.name.value = tpl.name || '';
        fields.category.value = tpl.category || 'Custom Templates';
        fields.status.value = tpl.status || 'active';
        fields.subject.value = tpl.subject || '';
        fields.preheader.value = tpl.preheader || '';
        fields.desc.value = tpl.internal_description || '';
        fields.body.value = tpl.body_html || '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    document.getElementById('gmBtnNewEmailTpl')?.addEventListener('click', openCreateModal);

    document.querySelectorAll('.gm-tpl-preset').forEach(btn => {
        btn.addEventListener('click', () => {
            const p = presets[parseInt(btn.getAttribute('data-preset-idx'), 10)];
            if (!p) return;
            fields.name.value = p.name;
            fields.category.value = p.category;
            fields.status.value = p.status || 'active';
            fields.subject.value = p.subject;
            fields.preheader.value = p.preheader || '';
            fields.desc.value = p.internal_description || '';
            fields.body.value = p.body_html;
        });
    });

    document.querySelectorAll('.gm-var-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            const token = btn.getAttribute('data-var') || '';
            const target = lastFocused || fields.body;
            const start = target.selectionStart ?? target.value.length;
            const end = target.selectionEnd ?? target.value.length;
            target.value = target.value.slice(0, start) + token + target.value.slice(end);
            target.focus();
            target.setSelectionRange(start + token.length, start + token.length);
        });
    });

    document.querySelectorAll('.gm-tpl-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            try {
                openEditModal(JSON.parse(btn.getAttribute('data-template') || '{}'));
            } catch (e) {}
        });
    });

    document.querySelectorAll('.gm-tpl-preview').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            const res = await fetch(`${baseUrl}/${id}/preview`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    variables: {
                        member_name: 'Alex Morgan',
                        gym_name: gymName,
                        membership_plan: 'Annual Pro Membership',
                        start_date: new Date().toISOString().slice(0, 10),
                        expiry_date: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
                        days_remaining: '7',
                        offer_title: '20% Off Annual Renewal',
                        discount_code: 'FIT20',
                        valid_until: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
                        login_url: cfg.loginUrl,
                    }
                })
            });
            const data = await res.json();
            document.getElementById('gmPreviewSubject').textContent = data.subject || '';
            document.getElementById('gmPreviewHtml').innerHTML = data.html || '';
            bootstrap.Modal.getOrCreateInstance(previewEl).show();
        });
    });

    document.querySelectorAll('.gm-tpl-duplicate').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            const res = await fetch(`${baseUrl}/${id}/duplicate`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            if (res.ok) window.location.reload();
        });
    });

    document.querySelectorAll('.gm-tpl-archive').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm(cfg.archiveConfirm)) return;
            const id = btn.getAttribute('data-id');
            const res = await fetch(`${baseUrl}/${id}/archive`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            if (res.ok) window.location.reload();
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearError();
        submitBtn.disabled = true;

        const id = fields.id.value.trim();
        const url = id ? `${baseUrl}/${id}` : storeUrl;
        const method = id ? 'PUT' : 'POST';

        try {
            const res = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    name: fields.name.value.trim(),
                    category: fields.category.value,
                    status: fields.status.value,
                    subject: fields.subject.value.trim(),
                    preheader: fields.preheader.value.trim() || null,
                    internal_description: fields.desc.value.trim() || null,
                    body_html: fields.body.value,
                })
            });
            const data = await res.json();
            if (!res.ok) {
                const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : data?.message;
                showError(firstErr || 'Validation failed.');
                submitBtn.disabled = false;
                return;
            }
            window.location.reload();
        } catch (err) {
            showError('Network error while saving template.');
            submitBtn.disabled = false;
        }
    });
})();
</script>
@endpush
