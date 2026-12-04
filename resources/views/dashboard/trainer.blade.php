@extends('layouts.app')
@section('page-title')
    {{ __('Coach Workspace') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('Coach Workspace') }}</li>
@endsection

@section('content')
    <x-gymit.page-header
        :title="__('Welcome back, :name', ['name' => \Auth::user()->name])"
        :subtitle="now()->format('l, F j, Y') . ' · ' . __('Your assigned classes, personal training roster, and daily workouts')"
        :badge="__('Coach')"
        badgeTone="primary"
    >
        <x-slot:actions>
            @if (Gate::check('manage today workout'))
                <a href="{{ route('today.workout') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-activity"></i> {{ __('Today Workouts') }}
                </a>
            @endif
            @if (Gate::check('manage class'))
                <a href="{{ route('classes.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-calendar"></i> {{ __('My Classes') }}
                </a>
            @endif
            @if (Gate::check('manage trainee'))
                <a href="{{ route('trainees.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-users"></i> {{ __('Assigned Members') }}
                </a>
            @endif
        </x-slot:actions>
    </x-gymit.page-header>

    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Assigned Members')"
                :value="$result['totalTrainee']"
                :meta="__('Personal training roster')"
                icon="ti-users"
                tone="primary"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Assigned Classes')"
                :value="$result['totalClass']"
                :meta="__('Active group sessions')"
                icon="ti-calendar"
                tone="info"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Notice Board')"
                :value="$result['totalNote']"
                :meta="__('Gym announcements')"
                icon="ti-notes"
                tone="warning"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Gym Enquiries')"
                :value="$result['totalContact']"
                :meta="__('Leads & prospects')"
                icon="ti-phone"
                tone="success"
            />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <x-gymit.section-card :title="__('My Assigned Classes')" :subtitle="__('Classes currently scheduled under your coaching profile')">
                <x-slot:actions>
                    @if (Gate::check('manage class'))
                        <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('All Classes') }}</a>
                    @endif
                </x-slot:actions>

                @if (empty($assignedClasses) || $assignedClasses->isEmpty())
                    <x-gymit.empty-state
                        icon="ti-calendar"
                        :title="__('No classes assigned yet')"
                        :description="__('Once the gym owner assigns you to a class, your sessions and rosters will appear here.')"
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Class') }}</th>
                                    <th>{{ __('Booked') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assignedClasses as $cls)
                                    <tr>
                                        <td class="fw-semibold">{{ $cls->title }}</td>
                                        <td>
                                            {{ $cls->classAssignTrainee->count() }}
                                            @if ($cls->capacity)
                                                / {{ $cls->capacity }}
                                            @endif
                                        </td>
                                        <td>
                                            <x-gymit.status-badge :status="$cls->status ?? 'active'" />
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('classes.show', \Illuminate\Support\Facades\Crypt::encrypt($cls->id)) }}" class="btn btn-sm btn-outline-primary">
                                                {{ __('Open') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-gymit.section-card>
        </div>

        <div class="col-lg-4">
            <x-gymit.section-card :title="__('Quick Coaching Actions')" :subtitle="__('Daily shortcuts for your training shifts')">
                <div class="d-grid gap-2">
                    @if (Gate::check('manage workout'))
                        <a href="{{ route('workouts.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-trophy me-2"></i>{{ __('Workout Plans') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage nutrition schedule'))
                        <a href="{{ route('nutrition-schedule.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-apple me-2"></i>{{ __('Diet & Nutrition Plans') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage health update'))
                        <a href="{{ route('health-update.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-activity me-2"></i>{{ __('Member Body Metrics') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage attendance'))
                        <a href="{{ route('attendances.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-circle-check me-2"></i>{{ __('Attendance Logs') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                </div>
            </x-gymit.section-card>
        </div>
    </div>
@endsection
