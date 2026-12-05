@extends('layouts.app')
@section('page-title', __('Outlet Check-In QR') . ' — ' . $outlet->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('outlets.index') }}">{{ __('Outlets') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Check-In QR Poster') }}</li>
@endsection

@push('css-page')
<style>
    .gm-qr-poster {
        max-width: 520px;
        margin: 0 auto;
        background: var(--gm-surface, #202226);
        border: 1px solid var(--gm-border-strong, #454954);
        border-radius: 18px;
        padding: 36px 32px;
        text-align: center;
    }
    .gm-qr-box {
        display: inline-block;
        padding: 18px;
        background: #FFFFFF;
        border-radius: 16px;
        margin: 22px 0;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
    }
    .gm-qr-box svg {
        display: block;
        width: 260px;
        height: 260px;
    }
    @media print {
        .pc-sidebar, .pc-header, .pc-footer, .page-header, .d-print-none { display: none !important; }
        .pc-container, .pc-content { margin: 0 !important; padding: 0 !important; background: #FFFFFF !important; }
        body, body.gymit-app { background: #FFFFFF !important; color: #111827 !important; }
        .gm-qr-poster {
            background: #FFFFFF !important;
            color: #111827 !important;
            border: 2px solid #111827 !important;
            box-shadow: none !important;
            margin: 24px auto !important;
        }
        .gm-qr-poster h2, .gm-qr-poster h4, .gm-qr-poster p { color: #111827 !important; }
    }
</style>
@endpush

@section('content')
<div class="d-print-none card mb-4">
    <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">{{ $outlet->name }} &mdash; {{ __('Common Member Check-In QR') }}</h5>
            <small class="text-muted">{{ __('Print and place this QR code at the reception desk. Members scan it with their phone camera to mark attendance.') }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="ti ti-printer me-1"></i>{{ __('Print Poster') }}
            </button>
            <a href="{{ route('outlets.qr.download', $outlet->id) }}" class="btn btn-outline-light btn-sm">
                <i class="ti ti-download me-1"></i>{{ __('Download SVG') }}
            </a>
            <form method="POST" action="{{ route('outlets.qr.toggle', $outlet->id) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ ($outlet->is_active ?? true) ? 'btn-outline-warning' : 'btn-success' }}">
                    {{ ($outlet->is_active ?? true) ? __('Pause Check-In') : __('Enable Check-In') }}
                </button>
            </form>
            <form method="POST" action="{{ route('outlets.qr.regenerate', $outlet->id) }}" class="d-inline" onsubmit="return confirm('Generate a new QR code? The previously printed QR will stop working.');">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="ti ti-refresh me-1"></i>{{ __('Regenerate QR') }}
                </button>
            </form>
        </div>
    </div>
</div>

<div class="gm-qr-poster">
    @if (!empty($brand['logoUrl']))
        <img src="{{ $brand['logoUrl'] }}" alt="{{ $brand['name'] }}" style="max-height: 54px; max-width: 210px; margin: 0 auto 14px; display: block; object-fit: contain;">
    @else
        <h4 class="mb-2">{{ $brand['name'] }}</h4>
    @endif

    <div class="small text-uppercase fw-semibold" style="letter-spacing: 0.12em; color: var(--gm-primary, #F7AC2B);">
        {{ __('Member Self Check-In') }}
    </div>
    <h2 class="mt-1 mb-1 fw-bold">{{ $outlet->name }}</h2>
    @if (!empty($outlet->address) || !empty($outlet->city))
        <p class="text-muted small mb-0">{{ trim(implode(', ', array_filter([$outlet->address, $outlet->city]))) }}</p>
    @endif

    <div class="gm-qr-box">
        {!! $qrSvg !!}
    </div>

    <p class="fw-semibold mb-1">{{ __('Scan with your phone camera to mark today\'s attendance') }}</p>
    <p class="small text-muted mb-3">
        {{ __('Status:') }}
        <span class="fw-semibold {{ ($outlet->is_active ?? true) ? 'text-success' : 'text-danger' }}">
            {{ ($outlet->is_active ?? true) ? __('Active') : __('Paused') }}
        </span>
    </p>

    <div class="d-print-none input-group input-group-sm mt-3">
        <input type="text" class="form-control" id="gmOutletQrUrl" value="{{ $qrUrl }}" readonly>
        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('gmOutletQrUrl').value); this.textContent='Copied!';">{{ __('Copy Link') }}</button>
    </div>
</div>
@endsection
