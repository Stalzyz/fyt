@extends('layouts.app')
@section('page-title')
    {{ __('Platform Overview') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item" aria-current="page">{{ __('Platform Overview') }}</li>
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
            colors: ['#39E600', '#559BFF'],
            dataLabels: { enabled: false },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'right',
                labels: { colors: '#B6BECA' }
            },
            markers: {
                size: 0,
                strokeColors: ['#39E600', '#559BFF'],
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
            tooltip: { theme: 'dark' },
            series: [
                {
                    name: "{{ __('Total Organisations') }}",
                    data: {!! json_encode($result['organizationByMonth']['data']) !!}
                },
                {
                    name: "{{ __('Total Payments') }}",
                    data: {!! json_encode($result['paymentByMonth']['data']) !!}
                }
            ],
            xaxis: {
                categories: {!! json_encode($result['organizationByMonth']['label']) !!},
                tooltip: { enabled: false },
                labels: { style: { colors: '#8993A3', fontSize: '12px' }, hideOverlappingLabels: true },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: { style: { colors: '#8993A3', fontSize: '12px' } }
            }
        };
        var chart = new ApexCharts(document.querySelector('#users_and_payments_overview'), options);
        chart.render();
    </script>
@endpush
@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="mb-0">{{ __('Super Admin Control') }}</h2>
                <span class="gm-badge gm-badge--primary">{{ __('Platform Level') }}</span>
            </div>
            <p class="text-muted mb-0">{{ now()->format('l, F j, Y') }} &middot; {{ __('Multi-tenant organisations, subscriptions and billing overview') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Gate::check('manage user'))
                <a href="{{ route('users.index') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-building"></i> {{ __('Manage Tenants') }}
                </a>
            @endif
            @if (Gate::check('manage pricing packages'))
                <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary d-inline-flex align-items-center gap-1">
                    <i class="ti ti-package"></i> {{ __('Subscription Plans') }}
                </a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Total Tenants')"
                :value="$result['totalOrganization']"
                :meta="__('Registered gym organisations')"
                icon="ti-building"
                tone="primary"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Subscription Plans')"
                :value="$result['totalSubscription']"
                :meta="__('Active commercial tiers')"
                icon="ti-package"
                tone="info"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Transactions')"
                :value="$result['totalTransaction']"
                :meta="__('Completed subscription orders')"
                icon="ti-history"
                tone="warning"
            />
        </div>
        <div class="col-lg-3 col-md-6">
            <x-gymit.stat-card
                :label="__('Total Income')"
                :value="getSettingsValByName('CURRENCY_SYMBOL') . $result['totalIncome']"
                :meta="__('Cumulative platform revenue')"
                icon="ti-credit-card"
                tone="success"
            />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Tenants & Payments Overview') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Monthly tenant signups and subscription revenue trend') }}</p>
                    </div>
                    <x-gymit.status-badge status="active" :label="__('Platform Telemetry')" />
                </div>
                <div class="card-body">
                    <div id="users_and_payments_overview"></div>
                </div>
            </div>
        </div>
    </div>
@endsection
