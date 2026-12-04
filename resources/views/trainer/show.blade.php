@extends('layouts.app')
@section('page-title')
    {{ $trainer->name }} — {{ trainerPrefix() . ($trainerDetail->trainer_id ?? $trainerDetail->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('trainers.index') }}">{{ __('Coaches') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ $trainer->name }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ !empty($trainer->profile) ? asset(Storage::url('upload/profile/' . $trainer->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
                    alt="{{ $trainer->name }}" class="avatar-md rounded-circle user-avatar">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="mb-0">{{ $trainer->name }}</h4>
                        <span class="badge {{ ($trainerDetail->status ?? 1) == 1 ? 'text-bg-success' : 'text-bg-danger' }}">
                            {{ ($trainerDetail->status ?? 1) == 1 ? __('Active Coach') : __('Inactive') }}
                        </span>
                    </div>
                    <small class="text-muted">
                        {{ trainerPrefix() . ($trainerDetail->trainer_id ?? $trainerDetail->id) }}
                        @if (!empty($trainerDetail->qualification))
                            • {{ $trainerDetail->qualification }}
                        @endif
                        @if ($trainerDetail->outlet)
                            • {{ $trainerDetail->outlet->name }}
                        @endif
                    </small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('manage class')
                    <a href="{{ route('classes.index') }}" class="btn btn-sm btn-primary">
                        <i class="ti ti-calendar-plus me-1"></i> {{ __('Assign to / Manage Classes') }}
                    </a>
                @endcan
                @can('edit trainer')
                    <a href="{{ route('trainers.edit', encrypt($trainer->id)) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-edit me-1"></i> {{ __('Edit Coach') }}
                    </a>
                @endcan
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card border mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Coach Profile') }}</h5>
                </div>
                <div class="card-body px-3">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted">{{ __('Email') }}</td>
                                <td class="text-end">{{ $trainer->email }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Phone') }}</td>
                                <td class="text-end">{{ $trainer->phone_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Specialisation') }}</td>
                                <td class="text-end">{{ $trainerDetail->qualification ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Availability') }}</td>
                                <td class="text-end">{{ $trainerDetail->availability ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Gender') }}</td>
                                <td class="text-end">{{ $trainerDetail->gender ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Date of Birth') }}</td>
                                <td class="text-end">{{ !empty($trainerDetail->dob) ? dateFormat($trainerDetail->dob) : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Address') }}</td>
                                <td class="text-end">
                                    {{ collect([$trainerDetail->address, $trainerDetail->city, $trainerDetail->state, $trainerDetail->country])->filter()->implode(', ') ?: '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Assigned Classes') }}</h5>
                    @can('create class')
                        <a href="#" class="btn btn-xs btn-outline-primary customModal"
                            data-size="lg"
                            data-url="{{ route('classes.create') }}"
                            data-title="{{ __('Create Class') }}">
                            + {{ __('New Class') }}
                        </a>
                    @endcan
                </div>
                <div class="card-body">
                    @if (empty($assignedClasses) || $assignedClasses->isEmpty())
                        <p class="text-muted mb-0">{{ __('No classes assigned to this coach yet.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Class') }}</th>
                                        <th>{{ __('Members Booked') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($assignedClasses as $cls)
                                        <tr>
                                            <td class="fw-medium">{{ $cls->title }}</td>
                                            <td>
                                                {{ $cls->classAssignTrainee->count() }}
                                                @if ($cls->capacity)
                                                    / {{ $cls->capacity }}
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ ($cls->status ?? 'active') === 'draft' ? 'text-bg-warning' : 'text-bg-success' }}">
                                                    {{ ucfirst($cls->status ?? 'active') }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('classes.show', \Illuminate\Support\Facades\Crypt::encrypt($cls->id)) }}"
                                                    class="btn btn-xs btn-outline-secondary">
                                                    {{ __('Open') }}
                                                </a>
                                            </td>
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
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Personal Training Members Assigned') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Phone') }}</th>
                                    <th>{{ __('Membership') }}</th>
                                    <th>{{ __('Expiry Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($trainees as $trainee)
                                    <tr>
                                        <td>{{ traineePrefix() . $trainee->trainee_id }}</td>
                                        <td class="table-user">
                                            <img src="{{ !empty($trainee->userDetail->profile) ? asset(Storage::url('upload/profile/' . $trainee->userDetail->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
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
                                        <td>{{ !empty($trainee->userDetail->email) ? $trainee->userDetail->email : '-' }}</td>
                                        <td>{{ !empty($trainee->userDetail->phone_number) ? $trainee->userDetail->phone_number : '-' }}</td>
                                        <td>{{ !empty($trainee->membership) ? $trainee->membership->title : __('No Plan') }}</td>
                                        <td>{{ !empty($trainee->membership_expiry_date) ? dateFormat($trainee->membership_expiry_date) : '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No personal training members assigned yet.') }}</td>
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
