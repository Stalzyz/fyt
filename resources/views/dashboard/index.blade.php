@extends('layouts.app')
@section('page-title')
    {{ __('Overview') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item" aria-current="page">{{ __('Overview') }}</li>
@endsection
@push('script-page')
<script>
    var options = {
        chart: {
            type: 'area',
            height: 290,
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif'
        },
        theme: { mode: 'dark' },
        colors: ['#F7AC2B', '#F06464'],
        dataLabels: { enabled: false },
        legend: {
            show: true,
            position: 'top',
            horizontalAlign: 'right',
            labels: { colors: '#B6BECA' }
        },
        markers: {
            size: 0,
            strokeColors: ['#F7AC2B', '#F06464'],
            strokeWidth: 2,
            hover: { size: 5 }
        },
        stroke: {
            width: 2.5,
            curve: 'smooth'
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                type: 'vertical',
                opacityFrom: 0.32,
                opacityTo: 0.02
            }
        },
        grid: {
            borderColor: '#303847',
            strokeDashArray: 4,
            xaxis: { lines: { show: false } }
        },
        tooltip: {
            theme: 'dark'
        },
        series: [
            {
                name: "{{ __('Income') }}",
                data: {!! json_encode(@$result['organizationByMonth']['income']) !!}
            },
            {
                name: "{{ __('Expense') }}",
                data: {!! json_encode(@$result['organizationByMonth']['expense']) !!}
            }
        ],
        xaxis: {
            categories: {!! json_encode(@$result['organizationByMonth']['label']) !!},
            tooltip: { enabled: false },
            labels: { style: { colors: '#8993A3', fontSize: '12px' }, hideOverlappingLabels: true },
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: { style: { colors: '#8993A3', fontSize: '12px' } }
        }
    };

    var chart = new ApexCharts(document.querySelector('#incomeExpenseByMonth'), options);
    chart.render();
</script>
@endpush

@section('content')
    @php
        $ownerAccount = \App\Models\User::find(parentId());
        $subStatus = $ownerAccount ? $ownerAccount->subscriptionStatus() : null;
    @endphp

    {{-- Subscription / Trial Days Left Banner --}}
    @if ($subStatus && \Auth::user()->type === 'owner')
        <div class="card mb-4" style="border-color: {{ $subStatus['is_expired'] ? 'rgba(240,100,100,0.45)' : 'var(--gm-primary-border)' }} !important; background: {{ $subStatus['is_expired'] ? 'rgba(240,100,100,0.08)' : 'linear-gradient(90deg, rgba(247,172,43,0.10), var(--gm-surface))' }} !important;">
            <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge text-bg-{{ $subStatus['badge'] }} px-3 py-2" style="font-size: 0.82rem;">
                        {{ $subStatus['label'] }}
                    </span>
                    <div>
                        <div class="fw-semibold text-white">
                            {{ $subStatus['plan_name'] }}
                            @if (!empty($subStatus['interval']))
                                <span class="text-muted fw-normal small">({{ $subStatus['interval'] }})</span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            @if ($subStatus['is_unlimited'])
                                {{ __('Your workspace has unlimited validity.') }}
                            @elseif ($subStatus['is_expired'])
                                {{ __('Expired on') }} {{ dateFormat($subStatus['expires_at']) }}. {{ __('Please upgrade or contact admin@grekam.in to reactivate.') }}
                            @elseif (!empty($subStatus['expires_at']))
                                {{ $subStatus['is_trial'] ? __('Trial ends on') : __('Valid until') }} <strong>{{ dateFormat($subStatus['expires_at']) }}</strong>
                                @if ($subStatus['days_left'] !== null)
                                    &middot; <strong>{{ $subStatus['days_left'] }} {{ __('day(s) remaining') }}</strong>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
                @if (Gate::check('manage pricing packages'))
                    <a href="{{ route('subscriptions.index') }}" class="btn btn-sm {{ $subStatus['is_expired'] ? 'btn-danger' : 'btn-primary' }}">
                        {{ $subStatus['is_expired'] ? __('Renew / Upgrade Now') : __('Manage Plan') }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Operational Welcome & Quick Actions --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1">{{ __('Welcome to your gym') }}, {{ \Auth::user()->name }}</h2>
            <p class="text-muted mb-0">{{ now()->format('l, F j, Y') }} &middot; {{ __("Let's keep your gym ready for business.") }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Gate::check('create trainee'))
                <a href="{{ route('trainees.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-user-plus"></i> {{ __('Add Member') }}
                </a>
            @endif
            @if (Gate::check('manage today attendance'))
                <a href="{{ route('today.attendance') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-door-enter"></i> {{ __('Today Check-ins') }}
                </a>
            @endif
            @if (Gate::check('manage class'))
                <a href="{{ route('classes.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-calendar-event"></i> {{ __('Classes') }}
                </a>
            @endif
            <a href="{{ route('onboarding.index') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                <i class="ti ti-list-check"></i> {{ __('Setup Guide') }}
            </a>
        </div>
    </div>

    {{-- Smart Next-Step Recommendation (Data-Driven & Dismissible) --}}
    @if (!empty($setupChecklist['recommendation']))
        @php $rec = $setupChecklist['recommendation']; @endphp
        <div class="card mb-4" style="border-color: var(--gm-primary-border) !important; background: linear-gradient(90deg, var(--gm-primary-soft), var(--gm-surface)) !important;">
            <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="small fw-semibold mb-1" style="color: var(--gm-primary); text-transform: uppercase; letter-spacing: 0.06em;">
                        {{ __('Recommended Next Action') }}
                    </div>
                    <div class="text-white fw-medium">{{ $rec['message'] }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ $rec['cta_url'] }}" class="btn btn-sm btn-primary">{{ $rec['cta_label'] }}</a>
                    <form method="POST" action="{{ route('onboarding.dismiss_recommendation') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="key" value="{{ $rec['key'] }}">
                        <button type="submit" class="btn btn-sm btn-secondary" title="{{ __('Dismiss') }}">{{ __('Dismiss') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Persistent Data-Driven Gym Setup Checklist (Shown prominently until all core steps are complete, or collapsible) --}}
    @if (!empty($setupChecklist) && !$setupChecklist['is_core_complete'])
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0">{{ __('Complete Your Gym Setup') }}</h5>
                        <x-gymit.status-badge status="pending" :label="__('Setup in progress')" />
                    </div>
                    <p class="text-muted small mb-0">{{ __('Your setup progress: :done of :total core steps completed', ['done' => $setupChecklist['completed_primary'], 'total' => $setupChecklist['total_primary']]) }}</p>
                </div>
                <a href="{{ route('onboarding.index') }}" class="btn btn-sm btn-primary">{{ __('Continue Guided Setup →') }}</a>
            </div>
            <div class="card-body">
                <div class="progress mb-3" style="height: 6px; background: var(--gm-surface-elevated);">
                    <div class="progress-bar" style="width: {{ $setupChecklist['percent'] }}%; background: var(--gm-primary);"></div>
                </div>
                <div class="row g-2">
                    @foreach ($setupChecklist['tasks'] as $task)
                        <div class="col-md-6 col-xl-3">
                            <div class="p-3 h-100 d-flex flex-column justify-content-between rounded" style="background: var(--gm-surface-elevated); border: 1px solid {{ $task['completed'] ? 'var(--gm-success-border)' : 'var(--gm-border)' }};">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="fw-semibold text-white small">{{ $task['title'] }}</span>
                                        <x-gymit.status-badge :status="$task['completed'] ? 'completed' : ($task['tier'] === 'optional' ? 'draft' : 'pending')" :label="$task['status_label']" />
                                    </div>
                                    <p class="small text-muted mb-2">{{ $task['description'] }}</p>
                                </div>
                                <a href="{{ $task['url'] }}" class="btn btn-sm {{ $task['completed'] ? 'btn-secondary' : 'btn-outline-primary' }} w-100 mt-1">
                                    {{ $task['action_label'] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Row 1: Core Operational Metrics --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Total Members')"
                :value="$result['totalTrainee']"
                :meta="__('Registered gym members')"
                icon="ti-users"
                tone="primary"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Total Coaches')"
                :value="$result['totalTrainer']"
                :meta="__('Active coaching staff')"
                icon="ti-user-star"
                tone="info"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Today Income')"
                :value="priceFormat($result['todayIncome'])"
                :meta="__('Recorded invoice collections')"
                icon="ti-trending-up"
                tone="success"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Today Expense')"
                :value="priceFormat($result['todayExpense'])"
                :meta="__('Logged daily expenses')"
                icon="ti-credit-card"
                tone="error"
            />
        </div>
    </div>

    {{-- Row 2: Revenue & Expense Trend --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Revenue & Expense Trajectory') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Monthly cashflow comparison across the current year') }}</p>
                    </div>
                    <x-gymit.status-badge status="active" :label="__('Live Data')" />
                </div>
                <div class="card-body">
                    <div id="incomeExpenseByMonth"></div>
                </div>
            </div>
        </div>
    </div>
@endsection
