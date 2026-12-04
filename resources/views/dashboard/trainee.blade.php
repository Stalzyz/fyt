@extends('layouts.app')
@php
    $lifecycle = !empty($traineeDetail)
        ? $traineeDetail->lifecycleState()
        : ['key' => 'registered', 'label' => __('Registered'), 'badge' => 'info'];
@endphp
@section('page-title')
    {{ __('Member Portal') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('Member Portal') }}</li>
@endsection

@section('content')
    <x-gymit.page-header
        :title="__('Welcome back, :name', ['name' => \Auth::user()->name])"
        :subtitle="now()->format('l, F j, Y') . ' · ' . __('Your membership status, classes, workouts, and attendance')"
        :badge="$lifecycle['label']"
        :badgeTone="$lifecycle['key'] === 'active' ? 'success' : ($lifecycle['key'] === 'expired' ? 'error' : 'info')"
    >
        <x-slot:actions>
            @if (Gate::check('manage today workout'))
                <a href="{{ route('today.workout') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-activity"></i> {{ __("Today's Workout") }}
                </a>
            @endif
            @if (Gate::check('manage attendance'))
                <a href="{{ route('attendances.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-circle-check"></i> {{ __('My Attendance') }}
                </a>
            @endif
        </x-slot:actions>
    </x-gymit.page-header>

    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Assigned Coach')"
                :value="$result['assignTrainer'] ?: __('Unassigned')"
                :meta="__('Personal trainer')"
                icon="ti-award"
                tone="primary"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Enrolled Classes')"
                :value="$result['totalClass']"
                :meta="__('Booked group sessions')"
                icon="ti-calendar"
                tone="info"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Check-Ins')"
                :value="$result['attendanceCount'] ?? 0"
                :meta="__('Recorded gym visits')"
                icon="ti-circle-check"
                tone="success"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Open Invoices')"
                :value="$result['openInvoicesCount'] ?? 0"
                :meta="__('Pending billing items')"
                icon="ti-file-invoice"
                :tone="($result['openInvoicesCount'] ?? 0) > 0 ? 'warning' : 'success'"
            />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <x-gymit.section-card :title="__('My Membership')" :subtitle="__('Active plan details and renewal timeline')">
                <x-slot:actions>
                    <x-gymit.status-badge :status="$lifecycle['key']" :label="$lifecycle['label']" />
                </x-slot:actions>

                @if (!empty($traineeDetail) && !empty($traineeDetail->membership))
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="text-muted small">{{ __('Current Plan') }}</div>
                            <div class="fw-semibold fs-5 text-white">{{ $traineeDetail->membership->title }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">{{ __('Plan Fee') }}</div>
                            <div class="fw-semibold fs-5 text-white">{{ priceFormat($traineeDetail->membership->amount) }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">{{ __('Start Date') }}</div>
                            <div class="fw-medium">{{ !empty($traineeDetail->membership_start_date) ? dateFormat($traineeDetail->membership_start_date) : '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">{{ __('Valid Until') }}</div>
                            <div class="fw-medium">{{ !empty($traineeDetail->membership_expiry_date) ? dateFormat($traineeDetail->membership_expiry_date) : __('Lifetime') }}</div>
                        </div>
                    </div>
                @else
                    <x-gymit.empty-state
                        icon="ti-id"
                        :title="__('No active membership plan')"
                        :description="__('Speak with the front desk to activate or renew your gym membership plan.')"
                    />
                @endif
            </x-gymit.section-card>

            <x-gymit.section-card :title="__('My Enrolled Classes')" :subtitle="__('Group classes you are currently booked into')">
                @if (empty($enrolledClasses) || $enrolledClasses->isEmpty())
                    <x-gymit.empty-state
                        icon="ti-calendar"
                        :title="__('No classes booked yet')"
                        :description="__('Ask your coach or front desk to book you into upcoming group classes.')"
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Class') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th>{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($enrolledClasses as $cls)
                                    <tr>
                                        <td class="fw-semibold">{{ $cls->title }}</td>
                                        <td class="text-muted">{{ $cls->address ?: __('Main Studio') }}</td>
                                        <td><x-gymit.status-badge :status="$cls->status ?? 'active'" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-gymit.section-card>
        </div>

        <div class="col-lg-5">
            <x-gymit.section-card :title="__('Quick Portal Links')" :subtitle="__('Jump directly to your training and billing records')">
                <div class="d-grid gap-2">
                    @if (Gate::check('manage workout'))
                        <a href="{{ route('workouts.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-trophy me-2"></i>{{ __('My Workout Plans') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage nutrition schedule'))
                        <a href="{{ route('nutrition-schedule.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-apple me-2"></i>{{ __('My Diet & Nutrition') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage health update'))
                        <a href="{{ route('health-update.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-activity me-2"></i>{{ __('Body Measurements & Progress') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage invoice'))
                        <a href="{{ route('invoices.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-file-invoice me-2"></i>{{ __('My Invoices & Receipts') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                    @if (Gate::check('manage note'))
                        <a href="{{ route('note.index') }}" class="btn btn-secondary text-start d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-notes me-2"></i>{{ __('Gym Notice Board') }}</span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @endif
                </div>
            </x-gymit.section-card>
        </div>
    </div>
@endsection
