@extends('layouts.app')
@section('page-title')
    {{ __('Classes & Timetable') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Classes') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('Classes & Group Sessions') }}</h5>
                            <small class="text-muted">{{ __('Schedule group classes, assign coaches inline, and manage member bookings and capacity.') }}</small>
                        </div>
                        @if (Gate::check('create class'))
                            <div class="col-auto">
                                <a href="#" class="btn btn-primary customModal" data-size="lg"
                                    data-url="{{ route('classes.create') }}" data-title="{{ __('Create Class') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Class') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if ($classes->isEmpty())
                        <div class="text-center py-5 px-3">
                            <div class="mb-3">
                                <span class="avtar avtar-lg bg-light-primary text-primary rounded-circle">
                                    <i class="ti ti-calendar-event fs-2"></i>
                                </span>
                            </div>
                            <h5 class="mb-1">{{ __('No classes scheduled yet') }}</h5>
                            <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
                                {{ __('Create your first group class or training session. You can save a draft immediately or add coaches and schedules inline.') }}
                            </p>
                            @if (Gate::check('create class'))
                                <a href="#" class="btn btn-primary customModal" data-size="lg"
                                    data-url="{{ route('classes.create') }}" data-title="{{ __('Create Class') }}">
                                    <i class="ti ti-plus me-1"></i> {{ __('Create First Class') }}
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover advance-datatable">
                                <thead>
                                    <tr>
                                        <th>{{ __('Class') }}</th>
                                        <th>{{ __('Coach(es)') }}</th>
                                        <th>{{ __('Booked / Capacity') }}</th>
                                        <th>{{ __('Fee') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        @if (Gate::check('edit class') || Gate::check('delete class') || Gate::check('show class'))
                                            <th>{{ __('Actions') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($classes as $class)
                                        @php
                                            $encId = \Illuminate\Support\Facades\Crypt::encrypt($class->id);
                                            $booked = $class->classAssignTrainee->count();
                                            $coaches = $class->classAssignTrainer
                                                ->map(fn ($t) => $t->userDetail?->name)
                                                ->filter()
                                                ->values();
                                        @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ route('classes.show', $encId) }}" class="fw-semibold text-body">
                                                    {{ $class->title }}
                                                </a>
                                                @if ($class->address)
                                                    <div class="small text-muted">{{ $class->address }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($coaches->isNotEmpty())
                                                    {{ $coaches->implode(', ') }}
                                                @else
                                                    <span class="text-muted">{{ __('Unassigned') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fw-medium">{{ $booked }}</span>
                                                @if ($class->capacity)
                                                    / {{ $class->capacity }}
                                                @else
                                                    <span class="text-muted small">({{ __('Open') }})</span>
                                                @endif
                                            </td>
                                            <td>{{ ($class->fees ?? 0) > 0 ? priceFormat($class->fees) : __('Included') }}</td>
                                            <td>
                                                <span class="badge {{ ($class->status ?? 'active') === 'draft' ? 'text-bg-warning' : 'text-bg-success' }}">
                                                    {{ ucfirst($class->status ?? 'active') }}
                                                </span>
                                            </td>
                                            @if (Gate::check('edit class') || Gate::check('delete class') || Gate::check('show class'))
                                                <td>
                                                    <div class="cart-action">
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['classes.destroy', $class->id]]) !!}
                                                        @can('show class')
                                                            <a class="btn btn-icon avtar-xs btn-link-warning"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('Manage Bookings & Coaches') }}"
                                                                href="{{ route('classes.show', $encId) }}">
                                                                <i data-feather="eye"></i>
                                                            </a>
                                                        @endcan
                                                        @can('edit class')
                                                            <a class="btn btn-icon btn-xs btn-link-secondary customModal"
                                                                data-bs-toggle="tooltip" data-size="lg"
                                                                data-bs-original-title="{{ __('Edit') }}"
                                                                href="#"
                                                                data-url="{{ route('classes.edit', $encId) }}"
                                                                data-title="{{ __('Edit Class') }}">
                                                                <i data-feather="edit"></i>
                                                            </a>
                                                        @endcan
                                                        @can('delete class')
                                                            <a class="btn btn-icon avtar-xs btn-link-danger confirm_dialog"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('Delete') }}"
                                                                href="#">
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
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
