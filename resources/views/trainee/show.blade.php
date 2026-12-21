@extends('layouts.app')
@php
    $lifecycle = $traineeDetail ? $traineeDetail->lifecycleState() : ['key' => 'registered', 'label' => __('Registered (No Plan)'), 'badge' => 'info'];
    $hasPlan = !empty($traineeDetail) && !empty($traineeDetail->membership);
@endphp
@section('page-title')
    {{ $trainee->name }} — {{ traineePrefix() . ($traineeDetail->trainee_id ?? $trainee->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('trainees.index') }}">{{ __('Members') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ $trainee->name }}</a>
        </li>
    </ul>
@endsection

@section('content')
    {{-- Contextual Member Operations Bar --}}
    <div class="card mb-3">
        <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                {!! userAvatarHtml($trainee, 'gm-avatar-md', optional($traineeDetail)->gender) !!}
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="mb-0">{{ $trainee->name }}</h4>
                        <span class="badge text-bg-{{ $lifecycle['badge'] }}">{{ $lifecycle['label'] }}</span>
                    </div>
                    <small class="text-muted">
                        {{ traineePrefix() . ($traineeDetail->trainee_id ?? $trainee->id) }}
                        @if ($traineeDetail && $traineeDetail->outlet)
                            • {{ $traineeDetail->outlet->name }}
                        @endif
                        @if ($traineeDetail && $traineeDetail->trainers)
                            • {{ __('Coach:') }} {{ $traineeDetail->trainers->name }}
                        @endif
                    </small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#" class="btn btn-sm btn-primary customModal"
                    data-size="md"
                    data-url="{{ route('membership.renew', $trainee->id) }}"
                    data-title="{{ $hasPlan ? __('Renew / Change Membership') : __('Assign Membership Plan') }}">
                    <i class="ti ti-id-badge-2 me-1"></i>
                    {{ $hasPlan ? __('Change / Renew Plan') : __('Assign Membership Plan') }}
                </a>
                @can('manage class')
                    <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-calendar-event me-1"></i> {{ __('Book Class') }}
                    </a>
                @endcan
                @can('create workout')
                    <a href="#" class="btn btn-sm btn-outline-secondary customModal"
                        data-size="xl"
                        data-url="{{ route('workouts.create') }}"
                        data-title="{{ __('Assign Workout Plan') }}">
                        <i class="ti ti-barbell me-1"></i> {{ __('Assign Workout') }}
                    </a>
                @endcan
                @can('create attendance')
                    <a href="#" class="btn btn-sm btn-outline-secondary customModal"
                        data-size="md"
                        data-url="{{ route('attendances.create') }}"
                        data-title="{{ __('Record Attendance') }}">
                        <i class="ti ti-user-check me-1"></i> {{ __('Record Attendance') }}
                    </a>
                @endcan
                @can('create invoice')
                    <a href="{{ route('invoices.create') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-file-invoice me-1"></i> {{ __('Create Invoice') }}
                    </a>
                @endcan
                @can('edit trainee')
                    <a href="{{ route('trainees.edit', encrypt($trainee->id)) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-edit me-1"></i> {{ __('Edit Profile') }}
                    </a>
                @endcan
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card border mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Contact & Identity') }}</h5>
                </div>
                <div class="card-body px-3">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted">{{ __('Email') }}</td>
                                <td class="text-end fw-medium">{{ $trainee->email }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Phone') }}</td>
                                <td class="text-end">{{ $trainee->phone_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Emergency Contact') }}</td>
                                <td class="text-end">{{ $traineeDetail->emergency_contact ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Gender') }}</td>
                                <td class="text-end">{{ $traineeDetail->gender ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Date of Birth') }}</td>
                                <td class="text-end">{{ !empty($traineeDetail->dob) ? dateFormat($traineeDetail->dob) : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Age') }}</td>
                                <td class="text-end">{{ !empty($traineeDetail->age) ? $traineeDetail->age : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($traineeDetail && (Gate::check('manage attendance') || Gate::check('edit trainee')) && Route::has('biometric.member.update'))
                @php
                    $doorAllowed = $traineeDetail->isBiometricAccessAllowed(0);
                    $doorOverride = $traineeDetail->biometric_override ?: 'auto';
                @endphp
                <div class="card border mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0"><i class="ti ti-fingerprint me-1 text-primary"></i>{{ __('Biometric Door Access') }}</h5>
                        <span class="badge {{ $doorAllowed ? 'bg-light-success text-success' : 'bg-light-danger text-danger' }}">
                            {{ $doorAllowed ? __('Allowed') : __('Blocked') }}
                        </span>
                    </div>
                    <div class="card-body px-3">
                        <form method="POST" action="{{ route('biometric.member.update', $trainee->id) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small text-muted mb-1">{{ __('Door Access Rule') }}</label>
                                <select name="biometric_override" class="form-select form-select-sm">
                                    <option value="auto" {{ $doorOverride === 'auto' ? 'selected' : '' }}>{{ __('Auto (Follow Plan & Grace Days)') }}</option>
                                    <option value="force_allow" {{ $doorOverride === 'force_allow' ? 'selected' : '' }}>{{ __('Force Allow (Always Unlock Door)') }}</option>
                                    <option value="force_block" {{ $doorOverride === 'force_block' ? 'selected' : '' }}>{{ __('Force Block (Deny Door Access)') }}</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-muted mb-1">{{ __('Biometric PIN (Optional)') }}</label>
                                <input type="text" name="biometric_pin" class="form-control form-control-sm"
                                    value="{{ $traineeDetail->biometric_pin }}"
                                    placeholder="{{ __('Default:') }} {{ $traineeDetail->resolvedBiometricPin() }}">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="ti ti-refresh me-1"></i>{{ __('Save & Sync to Door') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card border mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Gym & Training Profile') }}</h5>
                </div>
                <div class="card-body px-3">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted">{{ __('Category') }}</td>
                                <td class="text-end">{{ !empty($traineeDetail->categorys) ? $traineeDetail->categorys->title : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Fitness Goal') }}</td>
                                <td class="text-end">{{ $traineeDetail->fitness_goal ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Assigned Coach') }}</td>
                                <td class="text-end">{{ !empty($traineeDetail->trainers) ? $traineeDetail->trainers->name : __('Unassigned') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Enrolled Classes') }}</td>
                                <td class="text-end">
                                    @php $assignedClasses = collect($trainee->classAssign())->filter(); @endphp
                                    @if ($assignedClasses->isNotEmpty())
                                        {{ $assignedClasses->implode(', ') }}
                                    @else
                                        <span class="text-muted">{{ __('No classes booked') }}</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Address') }}</td>
                                <td class="text-end">
                                    {{ collect([$traineeDetail->address, $traineeDetail->city, $traineeDetail->state, $traineeDetail->country])->filter()->implode(', ') ?: '-' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('ID Document') }}</td>
                                <td class="text-end">
                                    @if (!empty($traineeDetail->document))
                                        <a href="{{ asset('storage/upload/document/' . $traineeDetail->document) }}" download class="text-primary">
                                            <i class="ti ti-download"></i> {{ __('Download') }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Membership Status') }}</h5>
                    <a href="#" class="btn btn-xs btn-outline-primary customModal"
                        data-size="md"
                        data-url="{{ route('membership.renew', $trainee->id) }}"
                        data-title="{{ $hasPlan ? __('Renew / Change Plan') : __('Assign Membership Plan') }}">
                        {{ $hasPlan ? __('Renew / Switch') : __('+ Enrol Now') }}
                    </a>
                </div>
                <div class="card-body px-3">
                    @if (!$hasPlan)
                        <div class="py-3 text-center">
                            <p class="text-muted small mb-3">
                                {{ __('This member does not have an active membership plan yet. Assign a plan to start tracking expiry and billing.') }}
                            </p>
                            <a href="#" class="btn btn-sm btn-primary customModal"
                                data-size="md"
                                data-url="{{ route('membership.renew', $trainee->id) }}"
                                data-title="{{ __('Assign Membership Plan') }}">
                                {{ __('Assign Membership Plan') }}
                            </a>
                        </div>
                    @else
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-muted">{{ __('Plan') }}</td>
                                    <td class="text-end fw-semibold">{{ $traineeDetail->membership->title }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">{{ __('Plan Fee') }}</td>
                                    <td class="text-end">{{ priceFormat($traineeDetail->membership->amount) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">{{ __('Start Date') }}</td>
                                    <td class="text-end">{{ !empty($traineeDetail->membership_start_date) ? dateFormat($traineeDetail->membership_start_date) : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">{{ __('Expiry Date') }}</td>
                                    <td class="text-end">{{ !empty($traineeDetail->membership_expiry_date) ? dateFormat($traineeDetail->membership_expiry_date) : __('Lifetime') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">{{ __('Standing') }}</td>
                                    <td class="text-end">
                                        <span class="badge text-bg-{{ $lifecycle['badge'] }}">{{ $lifecycle['label'] }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (Auth::user()->type === 'owner' || Gate::check('manage invoice'))
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">{{ __('Invoices & Billing History') }}</h5>
                        @can('create invoice')
                            <a href="{{ route('invoices.create') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-plus"></i> {{ __('New Invoice') }}
                            </a>
                        @endcan
                    </div>
                    <div class="card-body pt-0">
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover advance-datatable">
                                <thead>
                                    <tr>
                                        <th>{{ __('Invoice') }}</th>
                                        <th>{{ __('Invoice Date') }}</th>
                                        <th>{{ __('Due Date') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        @if (Gate::check('edit invoice') || Gate::check('delete invoice') || Gate::check('show invoice'))
                                            <th class="text-right">{{ __('Action') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invoices as $invoice)
                                        <tr>
                                            <td>{{ invoicePrefix() . $invoice->invoice_id }}</td>
                                            <td>{{ dateFormat($invoice->invoice_date) }}</td>
                                            <td>{{ dateFormat($invoice->invoice_due_date) }}</td>
                                            <td>{{ priceFormat($invoice->getInvoiceSubTotalAmount()) }}</td>
                                            <td>
                                                @if ($invoice->status == 'unpaid')
                                                    <span class="badge text-bg-danger">{{ \App\Models\Invoice::$status[$invoice->status] }}</span>
                                                @elseif($invoice->status == 'paid')
                                                    <span class="badge text-bg-success">{{ \App\Models\Invoice::$status[$invoice->status] }}</span>
                                                @elseif($invoice->status == 'partial_paid')
                                                    <span class="badge text-bg-warning">{{ \App\Models\Invoice::$status[$invoice->status] }}</span>
                                                @endif
                                            </td>
                                            @if (Gate::check('edit invoice') || Gate::check('delete invoice') || Gate::check('show invoice'))
                                                <td class="text-right">
                                                    <div class="cart-action">
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['invoices.destroy', $invoice->id]]) !!}
                                                        @can('show invoice')
                                                            <a class="btn btn-icon avtar-xs btn-link-warning"
                                                                href="{{ route('invoices.show', \Illuminate\Support\Facades\Crypt::encrypt($invoice->id)) }}"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('View & Record Payment') }}">
                                                                <i data-feather="eye"></i>
                                                            </a>
                                                        @endcan
                                                        {!! Form::close() !!}
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Health & Body Measurements') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Notes') }}</th>
                                    @if (Gate::check('edit health update') || Gate::check('delete health update') || Gate::check('show health update'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($healthUpdates as $health)
                                    <tr>
                                        <td>{{ !empty($health->users) ? $health->users->name : '-' }}</td>
                                        <td>{{ dateFormat($health->measurement_date) }}</td>
                                        <td>{{ $health->notes }}</td>
                                        @if (Gate::check('edit health update') || Gate::check('delete health update') || Gate::check('show health update'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['health-update.destroy', $health->id]]) !!}
                                                    @can('show health update')
                                                        <a class="btn btn-icon avtar-xs btn-link-warning customModal"
                                                            data-size="lg" data-title="{{ __('Details') }}"
                                                            data-url="{{ route('health-update.show', $health->id) }}" href="#">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit health update')
                                                        <a class="btn btn-icon avtar-xs btn-link-secondary customModal"
                                                            data-size="lg" href="#"
                                                            data-url="{{ route('health-update.edit', $health->id) }}"
                                                            data-title="{{ __('Edit Health Update') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete health update')
                                                        <a class="btn btn-icon avtar-xs btn-link-danger confirm_dialog" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Assigned Workouts') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('Assign To') }}</th>
                                    <th>{{ __('Target') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    @if (Gate::check('edit workout') || Gate::check('delete workout') || Gate::check('show workout'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($workouts as $workout)
                                    <tr>
                                        <td>{{ ucfirst($workout->assign_to) }}</td>
                                        <td>
                                            @if ($workout->assign_to == 'trainee')
                                                {{ !empty($workout->assignDetail) ? $workout->assignDetail->name : '-' }}
                                            @else
                                                {{ !empty($workout->assignDetail) ? $workout->assignDetail->title : '-' }}
                                            @endif
                                        </td>
                                        <td>{{ dateFormat($workout->start_date) }}</td>
                                        <td>{{ dateFormat($workout->end_date) }}</td>
                                        @if (Gate::check('edit workout') || Gate::check('delete workout') || Gate::check('show workout'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['workouts.destroy', $workout->id]]) !!}
                                                    @can('show workout')
                                                        <a class="btn btn-icon avtar-xs btn-link-warning customModal"
                                                            data-size="lg" data-title="{{ __('Details') }}"
                                                            data-url="{{ route('workouts.show', \Illuminate\Support\Facades\Crypt::encrypt($workout->id)) }}"
                                                            href="#">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit workout')
                                                        <a class="btn btn-icon avtar-xs btn-link-secondary customModal"
                                                            data-size="xl" href="#"
                                                            data-url="{{ route('workouts.edit', $workout->id) }}"
                                                            data-title="{{ __('Edit Workout') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete workout')
                                                        <a class="btn btn-icon avtar-xs btn-link-danger confirm_dialog" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Nutrition Schedules') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    @if (Gate::check('edit nutrition schedule') || Gate::check('delete nutrition schedule') || Gate::check('show nutrition schedule'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($nutritionSchedules as $nutritionSchedule)
                                    <tr>
                                        <td class="table-user">
                                            {!! userAvatarHtml($nutritionSchedule->user ?? null, 'gm-avatar-sm me-2') !!}
                                            <span class="text-body font-weight-semibold">{{ !empty($nutritionSchedule->user->name) ? $nutritionSchedule->user->name : '-' }}</span>
                                        </td>
                                        <td>{{ $nutritionSchedule->start_date }}</td>
                                        <td>{{ $nutritionSchedule->end_date }}</td>
                                        @if (Gate::check('edit nutrition schedule') || Gate::check('delete nutrition schedule') || Gate::check('show nutrition schedule'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['nutrition-schedule.destroy', $nutritionSchedule->id]]) !!}
                                                    @can('show nutrition schedule')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning"
                                                            href="{{ route('nutrition-schedule.show', \Illuminate\Support\Facades\Crypt::encrypt($nutritionSchedule->id)) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete nutrition schedule')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
