@extends('layouts.app')
@section('page-title')
    {{ __('Edit Coach') }} — {{ $trainer->name }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('trainers.index') }}">{{ __('Coaches') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Coach') }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            {{ Form::model($trainer, ['route' => ['trainers.update', $trainer->id], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Coach Identity & Operational Details') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('name', __('Full Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::text('name', null, ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('email', __('Email Address') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
                            {{ Form::email('email', null, ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}
                            {{ Form::text('phone_number', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('qualification', __('Specialisation / Qualification'), ['class' => 'form-label']) }}
                            {{ Form::text('qualification', optional($trainer->trainerDetail)->qualification, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('availability', __('Availability / Shift'), ['class' => 'form-label']) }}
                            {{ Form::text('availability', optional($trainer->trainerDetail)->availability, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('outlet_id', __('Assigned Outlet'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="outlet" data-target-select="#editCoachOutlet">
                                    + {{ __('Add Outlet') }}
                                </a>
                            </div>
                            {!! Form::select('outlet_id', $outlets, optional($trainer->trainerDetail)->outlet_id, ['class' => 'form-control select2', 'id' => 'editCoachOutlet']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('status', __('Status'), ['class' => 'form-label']) }}
                            {!! Form::select('status', $status, optional($trainer->trainerDetail)->status ?? 1, ['class' => 'form-control select2']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Personal Details & Address') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('dob', __('Date of Birth'), ['class' => 'form-label']) }}
                            {{ Form::date('dob', optional($trainer->trainerDetail)->dob, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                            {!! Form::select('gender', $gender, optional($trainer->trainerDetail)->gender, ['class' => 'form-control select2']) !!}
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
                            {{ Form::text('country', optional($trainer->trainerDetail)->country, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('state', __('State'), ['class' => 'form-label']) }}
                            {{ Form::text('state', optional($trainer->trainerDetail)->state, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('city', __('City'), ['class' => 'form-label']) }}
                            {{ Form::text('city', optional($trainer->trainerDetail)->city, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('zip_code', __('Zip Code'), ['class' => 'form-label']) }}
                            {{ Form::text('zip_code', optional($trainer->trainerDetail)->zip_code, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-12">
                            {{ Form::label('address', __('Address'), ['class' => 'form-label']) }}
                            {{ Form::textarea('address', optional($trainer->trainerDetail)->address, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('trainers.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4">{{ __('Save Changes') }}</button>
            </div>

            {{ Form::close() }}
        </div>
    </div>
@endsection
