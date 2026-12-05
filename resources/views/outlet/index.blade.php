@extends('layouts.app')
@section('page-title', __('Outlets & Branches'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Outlets') }}</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Add Outlet / Branch') }}</h5>
                <p class="text-muted small mb-0">{{ __('Register a gym location to assign coaches, members and classes.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('outlets.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('Outlet Name') }} <span class="text-danger">*</span></label>
                        <input name="name" class="form-control" placeholder="e.g. Downtown Flagship" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Address') }}</label>
                        <input name="address" class="form-control" placeholder="Street address">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">{{ __('City') }}</label>
                            <input name="city" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">{{ __('Country') }}</label>
                            <input name="country" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Phone') }}</label>
                        <input name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Operating Hours') }}</label>
                        <input name="operating_hours" class="form-control" placeholder="Mon–Sat: 6 AM – 10 PM">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Outlet Manager (Optional)') }}</label>
                        <select name="manager_id" class="form-select">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($staff as $sId => $sName)
                                <option value="{{ $sId }}">{{ $sName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Create Outlet') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">{{ __('Configured Outlets') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Isolated to your organisation workspace') }}</p>
                </div>
                <x-gymit.status-badge :status="$outlets->count() ? 'active' : 'pending'" :label="$outlets->count() . ' Location(s)'" />
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Hours') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($outlets as $o)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-white">{{ $o->name }}</div>
                                    <div class="small text-muted">{{ $o->phone ?: '—' }}</div>
                                </td>
                                <td>{{ trim( implode(', ', array_filter([$o->address, $o->city, $o->country])) ) ?: '—' }}</td>
                                <td class="small">{{ $o->operating_hours ?: '—' }}</td>
                                <td><x-gymit.status-badge :status="($o->is_active ?? true) ? 'active' : 'disabled'" /></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('outlets.qr.poster', $o->id) }}" class="btn btn-sm btn-primary me-1" title="{{ __('Common Check-In QR Poster') }}">
                                        <i class="ti ti-qrcode me-1"></i>{{ __('Check-In QR') }}
                                    </a>
                                    <form method="POST" action="{{ route('outlets.qr.toggle', $o->id) }}" class="d-inline me-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ ($o->is_active ?? true) ? __('Pause') : __('Enable') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('outlets.destroy', $o->id) }}" class="d-inline" onsubmit="return confirm('Delete this outlet?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-secondary text-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-map-pin"
                                        :title="__('Your gym does not have any outlets configured yet')"
                                        :description="__('Add your primary gym location on the left so you can assign coaches, members and classes by branch.')"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
