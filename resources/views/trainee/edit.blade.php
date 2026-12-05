@extends('layouts.app')
@section('page-title')
    {{ __('Edit Member') }} — {{ $trainee->name }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('trainees.index') }}">{{ __('Members') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Member') }}</li>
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
    </script>
@endpush

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            {{ Form::model($trainee, ['route' => ['trainees.update', $trainee->id], 'method' => 'put', 'enctype' => 'multipart/form-data']) }}

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Member Identity & Account Status') }}</h5>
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
                            {{ Form::label('status', __('Account Status'), ['class' => 'form-label']) }}
                            {!! Form::select('status', $status, optional($trainee->traineeDetail)->status ?? 1, ['class' => 'form-control select2']) !!}
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('outlet_id', __('Outlet / Branch'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="outlet" data-target-select="#editMemberOutlet">
                                    + {{ __('Add Outlet') }}
                                </a>
                            </div>
                            {!! Form::select('outlet_id', $outlets, optional($trainee->traineeDetail)->outlet_id, ['class' => 'form-control select2', 'id' => 'editMemberOutlet']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('password', __('Reset Portal Password (optional)'), ['class' => 'form-label']) }}
                            {{ Form::password('password', ['class' => 'form-control', 'autocomplete' => 'new-password', 'placeholder' => __('Leave blank to keep current password')]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Membership & Training Assignment') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary"
                        data-gm-quick-create="membership_plan" data-target-select="#editMemberPlan">
                        + {{ __('New Plan') }}
                    </button>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('membership_plan', __('Membership Plan'), ['class' => 'form-label']) }}
                            {!! Form::select('membership_plan', $membership, optional($trainee->traineeDetail)->membership_plan, ['class' => 'form-control select2', 'id' => 'editMemberPlan']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('membership_start_date', __('Membership Start Date'), ['class' => 'form-label']) }}
                            {{ Form::date('membership_start_date', optional($trainee->traineeDetail)->membership_start_date, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('trainer_assign', __('Assigned Coach'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="coach" data-target-select="#editMemberCoach">
                                    + {{ __('Add Coach') }}
                                </a>
                            </div>
                            {!! Form::select('trainer_assign', $trainer, optional($trainee->traineeDetail)->trainer_assign, ['class' => 'form-control select2', 'id' => 'editMemberCoach']) !!}
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                {{ Form::label('category', __('Category'), ['class' => 'form-label mb-0']) }}
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="category" data-target-select="#editMemberCategory">
                                    + {{ __('Add Category') }}
                                </a>
                            </div>
                            {!! Form::select('category', $category, optional($trainee->traineeDetail)->category, ['class' => 'form-control select2', 'id' => 'editMemberCategory']) !!}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('fitness_goal', __('Fitness Goal'), ['class' => 'form-label']) }}
                            {{ Form::text('fitness_goal', optional($trainee->traineeDetail)->fitness_goal, ['class' => 'form-control']) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Personal Profile & Address') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            {{ Form::label('dob', __('Date of Birth'), ['class' => 'form-label']) }}
                            {{ Form::date('dob', optional($trainee->traineeDetail)->dob, ['class' => 'form-control', 'onchange' => 'calculateAge(this.value)']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('age', __('Age'), ['class' => 'form-label']) }}
                            {{ Form::number('age', optional($trainee->traineeDetail)->age, ['class' => 'form-control', 'id' => 'age']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                            {!! Form::select('gender', $gender, optional($trainee->traineeDetail)->gender, ['class' => 'form-control select2']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('profile', __('Profile Photo'), ['class' => 'form-label']) }}
                            {{ Form::file('profile', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg']) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document', __('ID Document'), ['class' => 'form-label']) }}
                            {{ Form::file('document', ['class' => 'form-control', 'accept' => '.jpg,.png,.jpeg,.pdf']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('country', __('Country'), ['class' => 'form-label']) }}
                            {{ Form::text('country', optional($trainee->traineeDetail)->country, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('state', __('State'), ['class' => 'form-label']) }}
                            {{ Form::text('state', optional($trainee->traineeDetail)->state, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('city', __('City'), ['class' => 'form-label']) }}
                            {{ Form::text('city', optional($trainee->traineeDetail)->city, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            {{ Form::label('zip_code', __('Zip Code'), ['class' => 'form-label']) }}
                            {{ Form::text('zip_code', optional($trainee->traineeDetail)->zip_code, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-12">
                            {{ Form::label('address', __('Address'), ['class' => 'form-label']) }}
                            {{ Form::textarea('address', optional($trainee->traineeDetail)->address, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('trainees.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4">{{ __('Save Changes') }}</button>
            </div>

            {{ Form::close() }}
        </div>
    </div>
@endsection
