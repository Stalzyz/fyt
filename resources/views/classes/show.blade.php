@extends('layouts.app')
@php
    $encClassId = \Illuminate\Support\Facades\Crypt::encrypt($classes->id);
    $bookedCount = $classes->classAssignTrainee->count();
@endphp
@section('page-title')
    {{ $classes->title }} — {{ __('Class Workspace') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('classes.index') }}">{{ __('Classes') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ $classes->title }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6 col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0">{{ __('Class Configuration') }}</h5>
                        <span class="badge {{ ($classes->status ?? 'active') === 'draft' ? 'text-bg-warning' : 'text-bg-success' }}">
                            {{ ucfirst($classes->status ?? 'active') }}
                        </span>
                    </div>
                    @can('edit class')
                        <a class="btn btn-sm btn-outline-secondary customModal"
                            data-size="lg"
                            href="#"
                            data-url="{{ route('classes.edit', $encClassId) }}"
                            data-title="{{ __('Edit Class') }}">
                            <i class="ti ti-edit me-1"></i> {{ __('Edit') }}
                        </a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Class Name') }}</small>
                            <strong>{{ $classes->title }}</strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Extra Class Fee') }}</small>
                            <strong>{{ ($classes->fees ?? 0) > 0 ? priceFormat($classes->fees) : __('Included in Membership') }}</strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Capacity & Occupancy') }}</small>
                            <strong>
                                {{ $bookedCount }}
                                @if ($classes->capacity)
                                    / {{ $classes->capacity }} {{ __('booked') }}
                                @else
                                    {{ __('booked (Unlimited)') }}
                                @endif
                            </strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Outlet / Category') }}</small>
                            <strong>
                                {{ $classes->outlet?->name ?? __('Primary Location') }}
                                @if ($classes->category)
                                    • {{ $classes->category->title }}
                                @endif
                            </strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Studio / Room') }}</small>
                            <span>{{ $classes->address ?: '-' }}</span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">{{ __('Notes') }}</small>
                            <span>{{ $classes->notes ?: '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Weekly Schedule') }}</h5>
                    @can('edit class')
                        <a class="btn btn-sm btn-outline-secondary customModal"
                            data-size="lg"
                            href="#"
                            data-url="{{ route('classes.edit', $encClassId) }}"
                            data-title="{{ __('Manage Schedule') }}">
                            <i class="ti ti-clock me-1"></i> {{ __('Edit Schedule') }}
                        </a>
                    @endcan
                </div>
                <div class="card-body pt-0">
                    @if ($classes->classSchedule->isEmpty())
                        <div class="py-4 text-center">
                            <p class="text-muted mb-2">{{ __('No schedule slots configured yet.') }}</p>
                            @can('edit class')
                                <a href="#" class="btn btn-sm btn-outline-primary customModal"
                                    data-size="lg"
                                    data-url="{{ route('classes.edit', $encClassId) }}"
                                    data-title="{{ __('Add Class Schedule') }}">
                                    + {{ __('Add Schedule Slot') }}
                                </a>
                            @endcan
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Day') }}</th>
                                        <th>{{ __('Start Time') }}</th>
                                        <th>{{ __('End Time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($classes->classSchedule as $schedule)
                                        <tr>
                                            <td>{{ $schedule->days }}</td>
                                            <td>{{ !empty($schedule->start_time) ? timeFormat($schedule->start_time) : '-' }}</td>
                                            <td>{{ !empty($schedule->end_time) ? timeFormat($schedule->end_time) : '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xxl-6 cdx-xxl-50">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">{{ __('Enrolled Members') }}</h5>
                        @if ($classes->capacity)
                            <small class="text-muted">{{ max(0, $classes->capacity - $bookedCount) }} {{ __('spot(s) remaining') }}</small>
                        @endif
                    </div>
                    @if (Gate::check('user assign class') || Gate::check('assign user class') || Gate::check('edit class'))
                        <a href="#" class="btn btn-sm btn-primary customModal"
                            data-size="md"
                            data-url="{{ route('classes.user.assign', [$classes->id, 'trainee']) }}"
                            data-title="{{ __('Book Members into Class') }}">
                            <i class="ti ti-user-plus me-1"></i> {{ __('Book Member') }}
                        </a>
                    @endif
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('Phone') }}</th>
                                    @if (Gate::check('user delete class') || Gate::check('delete user class') || Gate::check('edit class'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($classes->classAssignTrainee as $trainee)
                                    <tr>
                                        <td>
                                            {{ (!empty($trainee->userDetail) && !empty($trainee->userDetail->traineeDetail)) ? traineePrefix() . $trainee->userDetail->traineeDetail->trainee_id : '-' }}
                                        </td>
                                        <td class="table-user">
                                            <img src="{{ (!empty($trainee->userDetail) && !empty($trainee->userDetail->profile)) ? asset(Storage::url('upload/profile/' . $trainee->userDetail->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
                                                alt="" class="mr-2 avatar-sm rounded-circle user-avatar">
                                            @if (!empty($trainee->userDetail))
                                                <a href="{{ route('trainees.show', \Illuminate\Support\Facades\Crypt::encrypt($trainee->userDetail->id)) }}"
                                                    class="text-body font-weight-semibold">
                                                    {{ $trainee->userDetail->name }}
                                                </a>
                                            @else
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td>{{ !empty($trainee->userDetail->phone_number) ? $trainee->userDetail->phone_number : '-' }}</td>
                                        @if (Gate::check('user delete class') || Gate::check('delete user class') || Gate::check('edit class'))
                                            <td>
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['classes.user.remove', $trainee->id]]) !!}
                                                <a class="text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                    data-bs-original-title="{{ __('Remove from class') }}" href="#">
                                                    <i data-feather="trash-2"></i>
                                                </a>
                                                {!! Form::close() !!}
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">{{ __('No members booked into this class yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-6 cdx-xxl-50">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Assigned Coaches') }}</h5>
                    @if (Gate::check('user assign class') || Gate::check('assign user class') || Gate::check('edit class'))
                        <a href="#" class="btn btn-sm btn-outline-primary customModal"
                            data-size="md"
                            data-url="{{ route('classes.user.assign', [$classes->id, 'trainer']) }}"
                            data-title="{{ __('Assign Coach to Class') }}">
                            <i class="ti ti-plus me-1"></i> {{ __('Assign Coach') }}
                        </a>
                    @endif
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('Coach') }}</th>
                                    <th>{{ __('Phone') }}</th>
                                    @if (Gate::check('user delete class') || Gate::check('delete user class') || Gate::check('edit class'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($classes->classAssignTrainer as $trainer)
                                    <tr>
                                        <td>
                                            {{ (!empty($trainer->userDetail) && !empty($trainer->userDetail->trainerDetail)) ? trainerPrefix() . $trainer->userDetail->trainerDetail->trainer_id : '-' }}
                                        </td>
                                        <td class="table-user">
                                            <img src="{{ (!empty($trainer->userDetail) && !empty($trainer->userDetail->profile)) ? asset(Storage::url('upload/profile/' . $trainer->userDetail->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
                                                alt="" class="mr-2 avatar-sm rounded-circle user-avatar">
                                            @if (!empty($trainer->userDetail))
                                                <a href="{{ route('trainers.show', \Illuminate\Support\Facades\Crypt::encrypt($trainer->userDetail->id)) }}"
                                                    class="text-body font-weight-semibold">
                                                    {{ $trainer->userDetail->name }}
                                                </a>
                                            @else
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td>{{ !empty($trainer->userDetail->phone_number) ? $trainer->userDetail->phone_number : '-' }}</td>
                                        @if (Gate::check('user delete class') || Gate::check('delete user class') || Gate::check('edit class'))
                                            <td>
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['classes.user.remove', $trainer->id]]) !!}
                                                <a class="text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                    data-bs-original-title="{{ __('Remove coach') }}" href="#">
                                                    <i data-feather="trash-2"></i>
                                                </a>
                                                {!! Form::close() !!}
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">{{ __('No coach assigned yet. Assign or create a coach above.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
