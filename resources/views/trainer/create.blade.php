@extends('layouts.app')
@section('page-title')
    {{ __('Add Coach') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('trainers.index') }}">{{ __('Coaches') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Add Coach') }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            {{ Form::open(['url' => 'trainers', 'method' => 'post', 'id' => 'coachCreateForm', 'enctype' => 'multipart/form-data']) }}

            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('1. Coach Identity & Specialisation') }}</h5>
                        <small class="text-muted">{{ __('Only Name and Email are required. You can assign classes now or later from the Classes module.') }}</small>
                    </div>
                    <span class="badge bg-light-success text-success">{{ __('Fast Onboarding') }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('name', __('Full Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('e.g. Coach Vikram Sen'), 'required' => 'required']) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('email', __('Email Address') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::email('email', null, ['class' => 'form-control', 'placeholder' => __('coach@yourgym.com'), 'required' => 'required']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}
                            {{ Form::text('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Optional mobile number')]) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('qualification', __('Specialisation / Qualification'), ['class' => 'form-label']) }}
                            {{ Form::text('qualification', null, ['class' => 'form-control', 'placeholder' => __('e.g. Strength, HIIT, CrossFit L2')]) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('availability', __('Availability / Shift'), ['class' => 'form-label']) }}
                            {{ Form::text('availability', null, ['class' => 'form-control', 'placeholder' => __('e.g. Mon–Sat, 6 AM – 2 PM')]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('2. Location, Access & Class Assignment (Optional)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('outlet_id', __('Assigned Outlet'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="outlet" data-target-select="#coachOutletSelect">
                                    + {{ __('Add Outlet') }}
                                </a>
                            </div>
                            {!! Form::select('outlet_id', $outlets, null, ['class' => 'form-control select2', 'id' => 'coachOutletSelect']) !!}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('assign_class', __('Assign to Existing Classes'), ['class' => 'form-label']) }}
                            {!! Form::select('assign_class[]', $classes, null, [
                                'class' => 'form-control select2',
                                'multiple' => 'multiple',
                                'data-placeholder' => __('Optional — Select classes'),
                            ]) !!}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('password', __('Login Password (Optional)'), ['class' => 'form-label']) }}
                            {{ Form::password('password', ['class' => 'form-control', 'placeholder' => __('Auto-generated if left blank')]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer;"
                    data-bs-toggle="collapse" data-bs-target="#coachExtraDetails" aria-expanded="false">
                    <div>
                        <h5 class="mb-0">{{ __('3. Personal Details, Address & Documents (Optional)') }}</h5>
                        <small class="text-muted">{{ __('Click to expand DOB, gender, address, photo and certification upload.') }}</small>
                    </div>
                    <i class="ti ti-chevron-down fs-5"></i>
                </div>
                <div id="coachExtraDetails" class="collapse">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                {{ Form::label('dob', __('Date of Birth'), ['class' => 'form-label']) }}
                                {{ Form::date('dob', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="col-md-6">
                                {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                                {!! Form::select('gender', $gender, null, ['class' => 'form-control select2']) !!}
                            </div>
                            <div class="col-md-6">
                                {{ Form::label('profile', __('Profile Photo'), ['class' => 'form-label']) }}
                                {{ Form::file('profile', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg']) }}
                            </div>
                            <div class="col-md-6">
                                {{ Form::label('document', __('Certifications / ID Document'), ['class' => 'form-label']) }}
                                {{ Form::file('document', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg,.pdf']) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('country', __('Country'), ['class' => 'form-label']) }}
                                {{ Form::text('country', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('state', __('State'), ['class' => 'form-label']) }}
                                {{ Form::text('state', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('city', __('City'), ['class' => 'form-label']) }}
                                {{ Form::text('city', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="col-md-3">
                                {{ Form::label('zip_code', __('Zip Code'), ['class' => 'form-label']) }}
                                {{ Form::text('zip_code', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="col-12">
                                {{ Form::label('address', __('Address'), ['class' => 'form-label']) }}
                                {{ Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('trainers.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="ti ti-user-check me-1"></i> {{ __('Save Coach') }}
                </button>
            </div>

            {{ Form::close() }}
        </div>
    </div>
@endsection
