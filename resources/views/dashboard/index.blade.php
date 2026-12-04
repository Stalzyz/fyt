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
        colors: ['#39E600', '#F06464'],
        dataLabels: { enabled: false },
        legend: {
            show: true,
            position: 'top',
            horizontalAlign: 'right',
            labels: { colors: '#B6BECA' }
        },
        markers: {
            size: 0,
            strokeColors: ['#39E600', '#F06464'],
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
    {{-- Operational Welcome & Quick Actions --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1">{{ __('Welcome back') }}, {{ \Auth::user()->name }}</h2>
            <p class="text-muted mb-0">{{ now()->format('l, F j, Y') }} &middot; {{ __('Live operational overview for your organisation') }}</p>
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
            @if (Gate::check('manage invoice'))
                <a href="{{ route('invoices.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-invoice"></i> {{ __('Invoices') }}
                </a>
            @endif
            @if (Gate::check('manage automation'))
                <a href="{{ route('automation.index') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-bolt"></i> {{ __('Workflows') }}
                </a>
            @endif
        </div>
    </div>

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
