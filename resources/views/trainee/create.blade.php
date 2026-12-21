@extends('layouts.app')
@section('page-title')
    {{ __('Register Member') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('trainees.index') }}">{{ __('Members') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Register Member') }}</li>
@endsection

@push('script-page')
    <script>
        function calculateAge(dob) {
            if (!dob) return;
            const birthDate = new Date(dob);
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const m = today.getMonth() - birthDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            const ageInput = document.getElementById('age');
            if (ageInput && age >= 0) {
                ageInput.value = age;
            }
        }

        function updateLiveBmi() {
            const h = parseFloat(document.getElementById('height_cm')?.value || '');
            const w = parseFloat(document.getElementById('weight_kg')?.value || '');
            const badge = document.getElementById('liveBmiBadge');
            if (!badge) return;
            if (h > 50 && w > 10) {
                const m = h / 100;
                const bmi = (w / (m * m)).toFixed(1);
                let cat = 'Normal';
                if (bmi < 18.5) cat = 'Underweight';
                else if (bmi >= 25 && bmi < 30) cat = 'Overweight';
                else if (bmi >= 30) cat = 'Obese';
                badge.textContent = 'BMI: ' + bmi + ' (' + cat + ')';
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('height_cm')?.addEventListener('input', updateLiveBmi);
            document.getElementById('weight_kg')?.addEventListener('input', updateLiveBmi);
            updateLiveBmi();
            const planSelect = document.getElementById('memberPlanSelect');
            const startDateInput = document.getElementById('memberStartDate');
            const startRequiredBadge = document.getElementById('startDateRequiredBadge');

            function syncPlanRequirement() {
                if (!planSelect || !startDateInput) return;
                const hasPlan = Boolean(planSelect.value);
                startDateInput.required = hasPlan;
                if (startRequiredBadge) {
                    startRequiredBadge.style.display = hasPlan ? 'inline' : 'none';
                }
                if (hasPlan && !startDateInput.value) {
                    startDateInput.value = new Date().toISOString().split('T')[0];
                }
            }

            if (planSelect) {
                planSelect.addEventListener('change', syncPlanRequirement);
                if (window.jQuery) {
                    window.jQuery(planSelect).on('change', syncPlanRequirement);
                }
                syncPlanRequirement();
            }
        });
    </script>
@endpush

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            {{ Form::open(['route' => 'trainees.store', 'method' => 'post', 'id' => 'memberCreateForm', 'enctype' => 'multipart/form-data']) }}

            {{-- Essential Member Identity --}}
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('1. Member Identity & Contact') }}</h5>
                        <small class="text-muted">{{ __('Only Name and Email are required to register a member. Everything else can be completed now or later.') }}</small>
                    </div>
                    <span class="badge bg-light-success text-success">{{ __('Quick Walk-In Ready') }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('name', __('Full Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('e.g. Aarav Sharma'), 'required' => 'required']) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('email', __('Email Address') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::email('email', null, ['class' => 'form-control', 'placeholder' => __('member@example.com'), 'required' => 'required']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('phone_number', __('Phone / WhatsApp Number'), ['class' => 'form-label']) }}
                            {{ Form::text('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Optional mobile number')]) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('password', __('Portal Password (Optional)'), ['class' => 'form-label']) }}
                            {{ Form::password('password', ['class' => 'form-control', 'placeholder' => __('Auto-generated if left blank')]) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('emergency_contact', __('Emergency Contact'), ['class' => 'form-label']) }}
                            {{ Form::text('emergency_contact', null, ['class' => 'form-control', 'placeholder' => __('Name & phone (optional)')]) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Membership Enrolment (Optional on Day 1) --}}
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('2. Membership Enrolment (Optional)') }}</h5>
                        <small class="text-muted">{{ __('Assign a plan now to auto-generate an invoice, or skip to register as a walk-in / trial member.') }}</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary"
                        data-gm-quick-create="membership_plan"
                        data-target-select="#memberPlanSelect">
                        <i class="ti ti-plus"></i> {{ __('+ New Plan') }}
                    </button>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('membership_plan', __('Membership Plan'), ['class' => 'form-label']) }}
                            {!! Form::select('membership_plan', $membership, null, [
                                'class' => 'form-control select2',
                                'id' => 'memberPlanSelect',
                            ]) !!}
                        </div>
                        <div class="col-md-6">
                            <label for="memberStartDate" class="form-label">
                                {{ __('Membership Start Date') }}
                                <span class="text-danger" id="startDateRequiredBadge" style="display:none;">*</span>
                            </label>
                            {{ Form::date('membership_start_date', date('Y-m-d'), ['class' => 'form-control', 'id' => 'memberStartDate']) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Gym Assignment & Training Context (Optional + Inline Quick Create) --}}
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('3. Outlet, Coach & Class Assignment (Optional)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('outlet_id', __('Outlet / Branch'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="outlet" data-target-select="#memberOutletSelect">
                                    + {{ __('Add Outlet') }}
                                </a>
                            </div>
                            {!! Form::select('outlet_id', $outlets, null, ['class' => 'form-control select2', 'id' => 'memberOutletSelect']) !!}
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('trainer_assign', __('Assigned Coach'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="coach" data-target-select="#memberCoachSelect">
                                    + {{ __('Add Coach') }}
                                </a>
                            </div>
                            {!! Form::select('trainer_assign', $trainer, null, ['class' => 'form-control select2', 'id' => 'memberCoachSelect']) !!}
                        </div>

                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('category', __('Training Category'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="category" data-target-select="#memberCategorySelect">
                                    + {{ __('Add Category') }}
                                </a>
                            </div>
                            {!! Form::select('category', $category, null, ['class' => 'form-control select2', 'id' => 'memberCategorySelect']) !!}
                        </div>

                        <div class="col-md-4">
                            {{ Form::label('assign_class', __('Enrol in Initial Class'), ['class' => 'form-label']) }}
                            {!! Form::select('assign_class', $classes, null, ['class' => 'form-control select2']) !!}
                        </div>

                        <div class="col-md-4">
                            {{ Form::label('fitness_goal', __('Primary Fitness Goal'), ['class' => 'form-label']) }}
                            {{ Form::text('fitness_goal', null, ['class' => 'form-control', 'placeholder' => __('e.g. Strength, Fat Loss, Mobility')]) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Body Measurements & Sizes (Always Visible on Desktop & Mobile) --}}
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0"><i class="ti ti-ruler-measure me-1 text-primary"></i>{{ __('4. Body Measurements & Sizes (Optional)') }}</h5>
                        <small class="text-muted">{{ __('Record initial height, weight, and body measurements — automatically saved to Health & BMI history.') }}</small>
                    </div>
                    <span id="liveBmiBadge" class="badge bg-light-primary text-primary" style="display:none;"></span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <label for="height_cm" class="form-label">{{ __('Height (cm)') }}</label>
                            <input type="number" step="0.1" min="50" max="260" name="height_cm" id="height_cm" value="{{ old('height_cm') }}" class="form-control" placeholder="{{ __('e.g. 175') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="weight_kg" class="form-label">{{ __('Weight (kg)') }}</label>
                            <input type="number" step="0.1" min="15" max="300" name="weight_kg" id="weight_kg" value="{{ old('weight_kg') }}" class="form-control" placeholder="{{ __('e.g. 72') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="chest_in" class="form-label">{{ __('Chest (in)') }}</label>
                            <input type="number" step="0.1" min="15" max="80" name="chest_in" id="chest_in" value="{{ old('chest_in') }}" class="form-control" placeholder="{{ __('e.g. 40') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="waist_in" class="form-label">{{ __('Waist (in)') }}</label>
                            <input type="number" step="0.1" min="15" max="80" name="waist_in" id="waist_in" value="{{ old('waist_in') }}" class="form-control" placeholder="{{ __('e.g. 32') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="arms_in" class="form-label">{{ __('Arms / Biceps (in)') }}</label>
                            <input type="number" step="0.1" min="5" max="35" name="arms_in" id="arms_in" value="{{ old('arms_in') }}" class="form-control" placeholder="{{ __('e.g. 15') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="thigh_in" class="form-label">{{ __('Thigh (in)') }}</label>
                            <input type="number" step="0.1" min="10" max="50" name="thigh_in" id="thigh_in" value="{{ old('thigh_in') }}" class="form-control" placeholder="{{ __('e.g. 22') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="body_fat_pct" class="form-label">{{ __('Body Fat (%)') }}</label>
                            <input type="number" step="0.1" min="2" max="70" name="body_fat_pct" id="body_fat_pct" value="{{ old('body_fat_pct') }}" class="form-control" placeholder="{{ __('e.g. 18') }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="measurement_notes" class="form-label">{{ __('Measurement Notes') }}</label>
                            <input type="text" name="measurement_notes" id="measurement_notes" value="{{ old('measurement_notes') }}" class="form-control" placeholder="{{ __('Optional notes') }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. Biometric Door Enrolment: Finger or Face (Optional) --}}
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0"><i class="ti ti-fingerprint me-1 text-primary"></i>{{ __('5. Enrol Member Finger or Face (eSSL Biometric Door)') }}</h5>
                        <small class="text-muted">{{ __('Trigger instant Finger or Face enrolment on your reception eSSL door device right after saving.') }}</small>
                    </div>
                    @if (isset($biometricDevices) && $biometricDevices->isNotEmpty())
                        <span class="badge bg-light-success text-success">{{ $biometricDevices->count() }} {{ __('Door(s) Connected') }}</span>
                    @elseif (Route::has('biometric.index'))
                        <a href="{{ route('biometric.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Connect eSSL Door') }}</a>
                    @endif
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="biometric_enroll_mode" class="form-label">{{ __('Enrol Method') }}</label>
                            <select name="biometric_enroll_mode" id="biometric_enroll_mode" class="form-select">
                                <option value="none" {{ old('biometric_enroll_mode', 'none') === 'none' ? 'selected' : '' }}>{{ __('Skip for Now') }}</option>
                                <option value="fingerprint" {{ old('biometric_enroll_mode') === 'fingerprint' ? 'selected' : '' }}>{{ __('Fingerprint (eSSL)') }}</option>
                                <option value="face" {{ old('biometric_enroll_mode') === 'face' ? 'selected' : '' }}>{{ __('Face Recognition (eSSL)') }}</option>
                                <option value="both" {{ old('biometric_enroll_mode') === 'both' ? 'selected' : '' }}>{{ __('Both (Finger + Face)') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="biometric_device_id" class="form-label">{{ __('Target eSSL Door') }}</label>
                            <select name="biometric_device_id" id="biometric_device_id" class="form-select">
                                <option value="">{{ __('All Branch Doors') }}</option>
                                @if (isset($biometricDevices))
                                    @foreach ($biometricDevices as $dev)
                                        <option value="{{ $dev->id }}" {{ (string) old('biometric_device_id') === (string) $dev->id ? 'selected' : '' }}>
                                            {{ $dev->name }} ({{ $dev->isOnline() ? __('Online') : __('Offline') }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="biometric_pin" class="form-label">{{ __('Biometric PIN (Optional)') }}</label>
                            <input type="text" name="biometric_pin" id="biometric_pin" value="{{ old('biometric_pin') }}" class="form-control" placeholder="{{ __('Auto from Member ID') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="biometric_override" class="form-label">{{ __('Door Access Rule') }}</label>
                            <select name="biometric_override" id="biometric_override" class="form-select">
                                <option value="auto" {{ old('biometric_override', 'auto') === 'auto' ? 'selected' : '' }}>{{ __('Auto (Follow Plan)') }}</option>
                                <option value="force_allow" {{ old('biometric_override') === 'force_allow' ? 'selected' : '' }}>{{ __('Force Allow (Always Unlock)') }}</option>
                                <option value="force_block" {{ old('biometric_override') === 'force_block' ? 'selected' : '' }}>{{ __('Force Block (Deny Door)') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Progressive Disclosure: Personal Profile, Address & Documents --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer;"
                    data-bs-toggle="collapse" data-bs-target="#memberExtraDetails" aria-expanded="false">
                    <div>
                        <h5 class="mb-0">{{ __('6. Personal Profile, Address & ID Documents (Optional)') }}</h5>
                        <small class="text-muted">{{ __('Click to expand DOB, gender, address, avatar and KYC upload.') }}</small>
                    </div>
                    <i class="ti ti-chevron-down fs-5"></i>
                </div>
                <div id="memberExtraDetails" class="collapse">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                {{ Form::label('dob', __('Date of Birth'), ['class' => 'form-label']) }}
                                {{ Form::date('dob', null, ['class' => 'form-control', 'onchange' => 'calculateAge(this.value)']) }}
                            </div>
                            <div class="col-md-4">
                                {{ Form::label('age', __('Age'), ['class' => 'form-label']) }}
                                {{ Form::number('age', null, ['class' => 'form-control', 'placeholder' => __('Auto-calculated'), 'id' => 'age']) }}
                            </div>
                            <div class="col-md-4">
                                {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                                {!! Form::select('gender', $gender, null, ['class' => 'form-control select2']) !!}
                            </div>
                            <div class="col-md-6">
                                {{ Form::label('profile', __('Profile Photo'), ['class' => 'form-label']) }}
                                {{ Form::file('profile', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg']) }}
                            </div>
                            <div class="col-md-6">
                                {{ Form::label('document', __('ID Document (Passport, Driving License, National ID)'), ['class' => 'form-label']) }}
                                {{ Form::file('document', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg,.pdf']) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('country', __('Country'), ['class' => 'form-label']) }}
                                {{ Form::text('country', null, ['class' => 'form-control', 'placeholder' => __('Country')]) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('state', __('State'), ['class' => 'form-label']) }}
                                {{ Form::text('state', null, ['class' => 'form-control', 'placeholder' => __('State')]) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('city', __('City'), ['class' => 'form-label']) }}
                                {{ Form::text('city', null, ['class' => 'form-control', 'placeholder' => __('City')]) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('zip_code', __('Zip / Postal Code'), ['class' => 'form-label']) }}
                                {{ Form::text('zip_code', null, ['class' => 'form-control', 'placeholder' => __('Postal code')]) }}
                            </div>
                            <div class="col-12">
                                {{ Form::label('address', __('Street Address'), ['class' => 'form-label']) }}
                                {{ Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter residential address')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('trainees.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="ti ti-user-check me-1"></i> {{ __('Register Member') }}
                </button>
            </div>

            {{ Form::close() }}
        </div>
    </div>
@endsection
