@extends('layouts.app')
@section('page-title', __('Guided Gym Setup'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Gym Setup Assistant') }}</li>
@endsection

@section('content')
@php
    $wizardSteps = [
        1 => ['label' => __('1. Gym Profile'), 'icon' => 'ti-building-store'],
        2 => ['label' => __('2. Outlet'), 'icon' => 'ti-map-pin'],
        3 => ['label' => __('3. Plans'), 'icon' => 'ti-id-badge'],
        4 => ['label' => __('4. Team & Coaches'), 'icon' => 'ti-user-star'],
        5 => ['label' => __('5. Members'), 'icon' => 'ti-users'],
        6 => ['label' => __('6. First Class'), 'icon' => 'ti-calendar-event'],
        7 => ['label' => __('7. Checklist'), 'icon' => 'ti-list-check'],
        8 => ['label' => __('8. Ready'), 'icon' => 'ti-rocket'],
    ];
    $primaryOutlet = $outlets->first();
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h2 class="mb-1">{{ __("Welcome to Bengrid! Let's set up your gym.") }}</h2>
        <p class="text-muted mb-0">{{ __('Complete a few simple steps to get your gym ready. You can skip optional steps and finish them later.') }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="gm-badge gm-badge--primary">{{ $checklist['completed_primary'] }} {{ __('of') }} {{ $checklist['total_primary'] }} {{ __('Core Ready') }}</span>
        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-secondary">{{ __('Exit to Dashboard') }}</a>
    </div>
</div>

{{-- Stepper Navigation --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="progress mb-3" style="height: 6px; background: var(--gm-surface-elevated);">
            <div class="progress-bar" role="progressbar" style="width: {{ max(12, round(($step / 8) * 100)) }}%; background: var(--gm-primary);"></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($wizardSteps as $num => $meta)
                <a href="{{ route('onboarding.index', ['step' => $num]) }}"
                   class="btn btn-sm {{ $step === $num ? 'btn-primary' : 'btn-secondary' }} d-inline-flex align-items-center gap-1">
                    <i class="ti {{ $meta['icon'] }}"></i>
                    <span>{{ $meta['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>

{{-- STEP 1: GYM PROFILE --}}
@if ($step === 1)
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">{{ __('Step 1 — Gym Profile') }}</h5>
        <p class="text-muted small mb-0">{{ __('Configure your gym identity, currency, timezone and operating hours.') }}</p>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('onboarding.profile') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Gym Name') }} <span class="text-danger">*</span></label>
                    <input name="company_name" class="form-control" value="{{ old('company_name', $orgSettings['company_name'] ?: $orgSettings['app_name']) }}" placeholder="e.g. Ironhouse Fitness" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Business Type') }}</label>
                    <select name="business_type" class="form-select">
                        @foreach (['Independent Gym', 'Fitness Studio', 'Personal Training Centre', 'Multi-Outlet Gym Chain'] as $bType)
                            <option value="{{ $bType }}" {{ ($orgSettings['business_type'] ?? '') === $bType ? 'selected' : '' }}>{{ $bType }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Contact Number') }}</label>
                    <input name="company_phone" class="form-control" value="{{ old('company_phone', $orgSettings['company_phone'] ?? '') }}" placeholder="+1 555 019 2834">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Business Email') }}</label>
                    <input type="email" name="company_email" class="form-control" value="{{ old('company_email', $orgSettings['company_email'] ?: \Auth::user()->email) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Website (Optional)') }}</label>
                    <input name="company_website" class="form-control" value="{{ old('company_website', $orgSettings['company_website'] ?? '') }}" placeholder="https://yourgym.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Address') }}</label>
                    <input name="company_address" class="form-control" value="{{ old('company_address', $orgSettings['company_address'] ?? '') }}" placeholder="Street, Area, City">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Operating Hours') }}</label>
                    <input name="operating_hours" class="form-control" value="{{ old('operating_hours', $orgSettings['operating_hours'] ?? 'Mon–Sat: 5:30 AM – 10:00 PM') }}">
                </div>
                @php
                    $obCur = strtoupper(trim((string) old('CURRENCY', $orgSettings['CURRENCY'] ?: 'INR')));
                    if (! in_array($obCur, ['INR', 'USD', 'AED', 'EUR'], true)) {
                        $obCur = 'INR';
                    }
                    $obSymMap = ['INR' => '₹', 'USD' => '$', 'AED' => 'د.إ', 'EUR' => '€'];
                    $obSym = $obSymMap[$obCur] ?? '₹';
                @endphp
                <div class="col-md-4">
                    <label class="form-label">{{ __('Currency') }}</label>
                    <select name="CURRENCY" id="onboarding_currency_select" class="form-select"
                        onchange="var m={INR:'₹',USD:'$',AED:'د.إ',EUR:'€'}; var v=m[this.value]||'₹'; var s=document.getElementById('onboarding_currency_symbol'); if(s) s.value=v; var p=document.getElementById('onboarding_currency_symbol_preview'); if(p) p.value=v;">
                        <option value="INR" {{ $obCur === 'INR' ? 'selected' : '' }}>₹ — {{ __('Indian Rupee (INR)') }}</option>
                        <option value="USD" {{ $obCur === 'USD' ? 'selected' : '' }}>$ — {{ __('US Dollar (USD)') }}</option>
                        <option value="AED" {{ $obCur === 'AED' ? 'selected' : '' }}>د.إ — {{ __('UAE Dirham (AED)') }}</option>
                        <option value="EUR" {{ $obCur === 'EUR' ? 'selected' : '' }}>€ — {{ __('Euro (EUR)') }}</option>
                    </select>
                    <input type="hidden" name="CURRENCY_SYMBOL" id="onboarding_currency_symbol" value="{{ $obSym }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Symbol') }}</label>
                    <input type="text" class="form-control" value="{{ $obSym }}" disabled
                        onfocus="this.blur();" id="onboarding_currency_symbol_preview">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Timezone') }}</label>
                    <input name="timezone" class="form-control" value="{{ old('timezone', $orgSettings['timezone'] ?: 'UTC') }}" placeholder="Asia/Kolkata or UTC">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Gym Logo (Optional)') }}</label>
                    <input type="file" name="logo" class="form-control" accept=".png,.jpg,.jpeg">
                </div>
            </div>
            <div class="d-flex justify-content-between mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                <a href="{{ route('onboarding.index', ['step' => 2]) }}" class="btn btn-secondary">{{ __('Skip for now') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save & Continue →') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- STEP 2: ADD OUTLET --}}
@if ($step === 2)
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">{{ __('Step 2 — Add Your First Outlet / Branch') }}</h5>
        <p class="text-muted small mb-0">{{ __('Set up your primary location. Duplicate outlet names are automatically prevented.') }}</p>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('onboarding.outlet') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Outlet Name') }} <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name', $primaryOutlet->name ?? ($orgSettings['company_name'] ? $orgSettings['company_name'] . ' — Main Floor' : 'Main Gym Location')) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Contact Phone') }}</label>
                    <input name="phone" class="form-control" value="{{ old('phone', $primaryOutlet->phone ?? ($orgSettings['company_phone'] ?? '')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Street Address') }}</label>
                    <input name="address" class="form-control" value="{{ old('address', $primaryOutlet->address ?? ($orgSettings['company_address'] ?? '')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('City') }}</label>
                    <input name="city" class="form-control" value="{{ old('city', $primaryOutlet->city ?? '') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Country') }}</label>
                    <input name="country" class="form-control" value="{{ old('country', $primaryOutlet->country ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Operating Hours') }}</label>
                    <input name="operating_hours" class="form-control" value="{{ old('operating_hours', $primaryOutlet->operating_hours ?? ($orgSettings['operating_hours'] ?? 'Mon–Sat: 6:00 AM – 10:00 PM')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Timezone') }}</label>
                    <input name="timezone" class="form-control" value="{{ old('timezone', $primaryOutlet->timezone ?? ($orgSettings['timezone'] ?: 'UTC')) }}">
                </div>
            </div>
            <div class="d-flex justify-content-between mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                <a href="{{ route('onboarding.index', ['step' => 1]) }}" class="btn btn-secondary">{{ __('← Back') }}</a>
                <div class="d-flex gap-2">
                    <a href="{{ route('onboarding.index', ['step' => 3]) }}" class="btn btn-secondary">{{ __('Skip') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Save Outlet & Continue →') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- STEP 3: MEMBERSHIP PLANS --}}
@if ($step === 3)
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Step 3 — Set Up Membership Plans') }}</h5>
                <p class="text-muted small mb-0">{{ __('Click a quick-start template to prefill, adjust your pricing, and save.') }}</p>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="small text-muted mb-2">{{ __('Quick-Start Templates (unsaved until you click Save Plan):') }}</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="gmFillPlan('Monthly Membership','monthly','49')">Monthly</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="gmFillPlan('Quarterly Transformation','quarterly','129')">Quarterly</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="gmFillPlan('Half-Yearly Access','half_yearly','239')">Half-Yearly</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="gmFillPlan('Annual Pro Membership','yearly','449')">Annual</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="gmFillPlan('Custom Plan','monthly','0')">Custom</button>
                    </div>
                </div>

                <form method="POST" action="{{ route('onboarding.plan') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Plan Name') }} <span class="text-danger">*</span></label>
                            <input name="title" id="gmOnbPlanTitle" class="form-control" placeholder="e.g. Monthly Membership" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Duration') }} <span class="text-danger">*</span></label>
                            <select name="package" id="gmOnbPlanPkg" class="form-select" required>
                                @foreach (\App\Models\Membership::$package as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Price') }} ({{ $orgSettings['CURRENCY_SYMBOL'] ?? '$' }}) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="amount" id="gmOnbPlanAmt" class="form-control" placeholder="49" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Joining Fee, Freeze & Renewal Rules (Notes)') }}</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Optional joining fee, freeze allowance or access notes"></textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                        <a href="{{ route('onboarding.index', ['step' => 2]) }}" class="btn btn-secondary">{{ __('← Back') }}</a>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('onboarding.index', ['step' => 4]) }}" class="btn btn-secondary">{{ __('Skip (Note: Enrolment requires 1 plan)') }}</a>
                            <button type="submit" name="add_another" value="1" class="btn btn-outline-primary">{{ __('Save & Add Another') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Save Plan & Continue →') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('Saved Plans') }}</h5>
                <x-gymit.status-badge :status="$plans->count() ? 'active' : 'pending'" :label="$plans->count() . ' Saved'" />
            </div>
            <div class="card-body">
                @forelse ($plans as $p)
                    <div class="d-flex justify-content-between align-items-center p-2 mb-2 rounded" style="background:var(--gm-surface-elevated); border:1px solid var(--gm-border);">
                        <div>
                            <div class="fw-semibold text-white">{{ $p->title }}</div>
                            <div class="small text-muted">{{ \App\Models\Membership::$package[$p->package] ?? $p->package }}</div>
                        </div>
                        <strong>{{ priceFormat($p->amount) }}</strong>
                    </div>
                @empty
                    <p class="text-muted small mb-0">{{ __('No membership plans saved yet. Choose a template on the left to create your first plan.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
<script>
function gmFillPlan(title, pkg, amt) {
    document.getElementById('gmOnbPlanTitle').value = title;
    document.getElementById('gmOnbPlanPkg').value = pkg;
    document.getElementById('gmOnbPlanAmt').value = amt;
}
</script>
@endif

{{-- STEP 4: COACHES & STAFF --}}
@if ($step === 4)
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Step 4 — Add Coaches & Staff') }}</h5>
                <p class="text-muted small mb-0">{{ __('Staff and coaches are created immediately without requiring them to log in first.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('onboarding.team') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Role') }} <span class="text-danger">*</span></label>
                            <select name="role_kind" class="form-select" required>
                                <option value="trainer">{{ __('Trainer / Coach') }}</option>
                                <option value="manager">{{ __('Gym Manager') }}</option>
                                <option value="receptionist">{{ __('Receptionist') }}</option>
                                <option value="sales">{{ __('Sales Executive') }}</option>
                                <option value="accountant">{{ __('Accountant') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Full Name') }} <span class="text-danger">*</span></label>
                            <input name="name" class="form-control" placeholder="e.g. Vikram Sen" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Email Address') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="coach@yourgym.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Mobile Number') }}</label>
                            <input name="phone_number" class="form-control" placeholder="Optional phone">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Specialisation') }}</label>
                            <input name="qualification" class="form-control" placeholder="Strength, Yoga, HIIT...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Assigned Outlet') }}</label>
                            <select name="outlet_id" class="form-select">
                                <option value="">{{ __('All / Primary Outlet') }}</option>
                                @foreach ($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Availability / Working Hours') }}</label>
                            <input name="availability" class="form-control" placeholder="e.g. Mon–Sat, 6:00 AM – 2:00 PM">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                        <a href="{{ route('onboarding.index', ['step' => 3]) }}" class="btn btn-secondary">{{ __('← Back') }}</a>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('onboarding.index', ['step' => 5]) }}" class="btn btn-secondary">{{ __('Skip for now') }}</a>
                            <button type="submit" name="add_another" value="1" class="btn btn-outline-primary">{{ __('Save & Add Another') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Save & Continue →') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('Your Team') }}</h5>
                <x-gymit.status-badge :status="$coaches->count() ? 'active' : 'pending'" :label="$coaches->count() . ' Coach(es)'" />
            </div>
            <div class="card-body">
                @forelse ($coaches->concat($staff) as $person)
                    <div class="d-flex justify-content-between align-items-center p-2 mb-2 rounded" style="background:var(--gm-surface-elevated); border:1px solid var(--gm-border);">
                        <div>
                            <div class="fw-semibold text-white">{{ $person->name }}</div>
                            <div class="small text-muted">{{ $person->email }}</div>
                        </div>
                        <x-gymit.status-badge status="info" :label="ucfirst($person->type)" />
                    </div>
                @empty
                    <p class="text-muted small mb-0">{{ __('No coaches or staff added yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif

{{-- STEP 5: ADD FIRST MEMBERS (MANUAL OR CSV) --}}
@if ($step === 5)
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Step 5A — Add Member Manually') }}</h5>
                <p class="text-muted small mb-0">{{ __('Membership assignment is optional — you can register a member first and enrol them later.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('onboarding.member') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Full Name') }} <span class="text-danger">*</span></label>
                            <input name="name" class="form-control" placeholder="e.g. Aarav Rao" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="member@email.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Mobile Number') }}</label>
                            <input name="phone_number" class="form-control" placeholder="Optional phone">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Gender (Optional)') }}</label>
                            <select name="gender" class="form-select">
                                <option value="">{{ __('Optional') }}</option>
                                <option value="Male">{{ __('Male') }}</option>
                                <option value="Female">{{ __('Female') }}</option>
                                <option value="Other">{{ __('Other') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Outlet') }}</label>
                            <select name="outlet_id" class="form-select">
                                <option value="">{{ __('Primary Outlet') }}</option>
                                @foreach ($outlets as $o)
                                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">{{ __('Membership Plan (Optional)') }}</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-gm-quick-create="membership_plan" data-target-select="#gmOnbMemberPlan">+ {{ __('New Plan') }}</button>
                            </div>
                            <select name="membership_plan" id="gmOnbMemberPlan" class="form-select">
                                <option value="">{{ __('Register without plan (Enrol later)') }}</option>
                                @foreach ($plans as $p)
                                    <option value="{{ $p->id }}">{{ $p->title }} ({{ priceFormat($p->amount) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Start Date (if enrolling)') }}</label>
                            <input type="date" name="membership_start_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                        <a href="{{ route('onboarding.index', ['step' => 4]) }}" class="btn btn-secondary">{{ __('← Back') }}</a>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('onboarding.index', ['step' => 6]) }}" class="btn btn-secondary">{{ __('Skip to Classes →') }}</a>
                            <button type="submit" name="add_another" value="1" class="btn btn-outline-primary">{{ __('Save & Add Another') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Save Member & Continue →') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Step 5B — Import Members via CSV') }}</h5>
                <p class="text-muted small mb-0">{{ __('Upload a CSV with columns: name, email, phone, gender. Duplicate emails are safely skipped.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('trainees.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('CSV File') }} <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Default Membership Plan (Optional)') }}</label>
                        <select name="membership_plan" class="form-select">
                            <option value="">{{ __('Import as Registered (No Plan)') }}</option>
                            @foreach ($plans as $p)
                                <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-secondary w-100">{{ __('Upload & Import CSV') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

{{-- STEP 6: CREATE FIRST CLASS --}}
@if ($step === 6)
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">{{ __('Step 6 — Create Your First Class') }}</h5>
        <p class="text-muted small mb-0">{{ __('Create categories, coaches or outlets inline without leaving this step.') }}</p>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('onboarding.class') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Class Name') }} <span class="text-danger">*</span></label>
                    <input name="title" class="form-control" list="gmClassSuggestions" placeholder="e.g. Morning Strength & Conditioning" required>
                    <datalist id="gmClassSuggestions">
                        <option value="Yoga">
                        <option value="Zumba">
                        <option value="Strength Training">
                        <option value="CrossFit">
                        <option value="Personal Training">
                        <option value="Group Fitness">
                    </datalist>
                </div>
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">{{ __('Class Category') }}</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-gm-quick-create="category" data-target-select="#gmOnbClassCat">+ {{ __('Add Category') }}</button>
                    </div>
                    <select name="category_id" id="gmOnbClassCat" class="form-select">
                        <option value="">{{ __('Optional — Select Category') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">{{ __('Assigned Coach') }}</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-gm-quick-create="coach" data-target-select="#gmOnbClassCoach">+ {{ __('Add Coach') }}</button>
                    </div>
                    <select name="trainer_id" id="gmOnbClassCoach" class="form-select">
                        <option value="">{{ __('Assign later (Save as Draft/Open)') }}</option>
                        @foreach ($coaches as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">{{ __('Outlet') }}</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-gm-quick-create="outlet" data-target-select="#gmOnbClassOutlet">+ {{ __('Add Outlet') }}</button>
                    </div>
                    <select name="outlet_id" id="gmOnbClassOutlet" class="form-select">
                        <option value="">{{ __('Primary Outlet') }}</option>
                        @foreach ($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Capacity') }}</label>
                    <input type="number" name="capacity" min="1" class="form-control" value="20">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Drop-in / Class Fee') }}</label>
                    <input type="number" step="0.01" min="0" name="fees" class="form-control" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <select name="status" class="form-select">
                        <option value="active">{{ __('Active (Bookable)') }}</option>
                        <option value="draft">{{ __('Draft') }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Days of the Week') }}</label>
                    <div class="d-flex flex-wrap gap-2 pt-1">
                        @foreach ($days as $dayKey => $dayLabel)
                            <label class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded" style="background:var(--gm-surface-elevated); border:1px solid var(--gm-border); cursor:pointer;">
                                <input type="checkbox" name="days[]" value="{{ $dayKey }}" class="form-check-input m-0" {{ in_array($dayKey, ['Monday', 'Wednesday', 'Friday']) ? 'checked' : '' }}>
                                <span class="small">{{ substr($dayLabel, 0, 3) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Start Time') }}</label>
                    <input type="time" name="start_time" class="form-control" value="07:00">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('End Time') }}</label>
                    <input type="time" name="end_time" class="form-control" value="08:00">
                </div>
            </div>
            <div class="d-flex justify-content-between mt-4 pt-3" style="border-top:1px solid var(--gm-border);">
                <a href="{{ route('onboarding.index', ['step' => 5]) }}" class="btn btn-secondary">{{ __('← Back') }}</a>
                <div class="d-flex gap-2">
                    <a href="{{ route('onboarding.index', ['step' => 7]) }}" class="btn btn-secondary">{{ __('Skip') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Save Class & Continue →') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- STEP 7: OPERATIONS CHECKLIST --}}
@if ($step === 7)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">{{ __('Step 7 — Operational Readiness Checklist') }}</h5>
            <p class="text-muted small mb-0">{{ __('Calculated automatically from your live gym records.') }}</p>
        </div>
        <a href="{{ route('onboarding.index', ['step' => 8]) }}" class="btn btn-primary">{{ __('Finish Setup →') }}</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ __('Setup Task') }}</th>
                    <th>{{ __('Requirement') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th class="text-end">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($checklist['tasks'] as $t)
                    <tr>
                        <td>
                            <div class="fw-semibold text-white">{{ $t['title'] }}</div>
                            <div class="small text-muted">{{ $t['description'] }}</div>
                            @if ($t['dependency'])
                                <div class="small mt-1" style="color: var(--gm-warning);">{{ $t['dependency'] }}</div>
                            @endif
                        </td>
                        <td><span class="gm-badge">{{ ucfirst($t['tier']) }}</span></td>
                        <td><x-gymit.status-badge :status="$t['completed'] ? 'completed' : ($t['tier'] === 'optional' ? 'draft' : 'pending')" :label="$t['status_label']" /></td>
                        <td class="text-end">
                            <a href="{{ $t['url'] }}" class="btn btn-sm {{ $t['completed'] ? 'btn-secondary' : 'btn-outline-primary' }}">{{ $t['action_label'] }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- STEP 8: FINISH SETUP --}}
@if ($step === 8)
<div class="card text-center py-5">
    <div class="card-body">
        <div class="mx-auto mb-3 d-grid" style="width:64px; height:64px; place-items:center; border-radius:16px; background:var(--gm-primary-soft); border:1px solid var(--gm-primary-border); color:var(--gm-primary);">
            <i class="ti ti-circle-check f-32"></i>
        </div>
        <h2 class="mb-2">{{ __('Your gym workspace is ready!') }}</h2>
        <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
            {{ __('You have completed :done of :total core & recommended setup tasks. Your dashboard checklist remains available whenever you want to configure optional integrations.', ['done' => $checklist['completed_primary'], 'total' => $checklist['total_primary']]) }}
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('Go to Dashboard') }}</a>
            <a href="{{ route('trainees.create') }}" class="btn btn-secondary">{{ __('Add More Members') }}</a>
            <a href="{{ route('classes.index') }}" class="btn btn-secondary">{{ __('Manage Classes') }}</a>
            <a href="{{ route('onboarding.index', ['step' => 4]) }}" class="btn btn-secondary">{{ __('Invite Staff / Coach') }}</a>
            <a href="{{ route('onboarding.index', ['step' => 7]) }}" class="btn btn-outline-primary">{{ __('View Setup Checklist') }}</a>
        </div>
    </div>
</div>
@endif
@endsection
