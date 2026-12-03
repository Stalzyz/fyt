@extends('layouts.app')
@section('page-title')
    {{ __('QR Generator') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('QR Generator') }}</a></li>
    </ul>
@endsection
@section('content')
<div class="container-fluid">
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="mb-3"><i class="ti ti-qrcode"></i> {{ __('QR Generator') }}</h5>
                    <p class="text-muted">{{ __('Generate real signed admission QR codes for members, coaches, and staff.') }}</p>
                    <form method="GET" action="{{ route('qr.attendance.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
                        <div class="flex-grow-1">
                            <label class="form-label">{{ __('Role') }}</label>
                            <select name="role" class="form-select">
                                <option value="all" @selected($role === 'all')>{{ __('All') }}</option>
                                <option value="member" @selected($role === 'member')>{{ __('Members') }}</option>
                                <option value="coach" @selected($role === 'coach')>{{ __('Coaches') }}</option>
                                <option value="staff" @selected($role === 'staff')>{{ __('Staff') }}</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-secondary"><i class="ti ti-search"></i> {{ __('Filter') }}</button>
                    </form>
                    <div class="mt-3">
                        <a class="btn btn-primary" href="{{ route('qr.attendance.scan') }}"><i class="ti ti-scan"></i> {{ __('Scan QR') }}</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="mb-2">{{ __('Organisation') }}</h5>
                    <p class="text-muted mb-0">{{ __('organization_id') }}: <code>{{ $organization_id }}</code></p>
                    <p class="text-muted mb-0">{{ __('QR tokens are signed. No synthetic tenant IDs are generated.') }}</p>
                </div>
            </div>
        </div>
    </div>

    @if($users->isEmpty())
        <div class="alert alert-secondary">{{ __('No active members, coaches, or staff found.') }}</div>
    @else
        <div class="row g-3">
            @foreach($users as $user)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h5 class="mb-1">{{ $user->name }}</h5>
                                    <p class="text-muted mb-1">{{ $user->email }}</p>
                                    <span class="badge bg-secondary">{{ __(ucfirst($roleFor($user))) }}</span>
                                </div>
                                <span class="text-muted small">#{{ $user->id }}</span>
                            </div>
                            <div class="qr-attendance-svg mb-3" style="max-width: 240px; margin: 0 auto;">
                                {!! $qrSvg($user) !!}
                            </div>
                            <div class="small text-muted text-break mb-3">
                                <code>{{ Str::limit($tokenFor($user), 120) }}</code>
                            </div>
                            <div class="d-grid gap-2">
                                <a class="btn btn-secondary" href="{{ route('qr.attendance.download', $user->id) }}"><i class="ti ti-download"></i> {{ __('Download SVG') }}</a>
                                <a class="btn btn-outline-secondary" href="{{ route('qr.attendance.scan') }}"><i class="ti ti-scan"></i> {{ __('Scan for admission') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
