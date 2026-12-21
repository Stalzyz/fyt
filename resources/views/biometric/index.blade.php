@extends('layouts.app')
@section('page-title')
    {{ __('eSSL Biometric Doors') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Biometric Doors') }}</li>
@endsection

@section('content')
<div class="row g-3">
    {{-- Header & Actions --}}
    <div class="col-12">
        <div class="card mb-0">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h4 class="mb-1">{{ __('eSSL Biometric Door Access Control') }}</h4>
                    <p class="text-muted mb-0">
                        {{ __('Direct ADMS Cloud Push — instant offline-safe door unlock, real-time attendance sync, and automatic expiry blocking.') }}
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('biometric.sync_expiry') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">
                            <i class="ti ti-refresh me-1"></i>{{ __('Sync Expiry') }}
                        </button>
                    </form>
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#esslSetupGuide">
                        <i class="ti ti-book me-1"></i>{{ __('Step-by-Step Guide') }}
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBiometricModal">
                        <i class="ti ti-plus me-1"></i>{{ __('Add eSSL Device') }}
                    </button>
                </div>
            </div>

            {{-- Easy Step-by-Step eSSL ADMS Setup Guide (Open by default when no devices connected) --}}
            <div class="collapse border-top {{ $devices->isEmpty() ? 'show' : '' }}" id="esslSetupGuide">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h5 class="mb-1"><i class="ti ti-plug-connected me-1 text-primary"></i>{{ __('Easy 5-Step Setup: Connect Your eSSL Biometric Door') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Works with eSSL F22, MB160, SpeedFace, uFace & all ADMS Cloud Push devices. No reception PC or static IP needed.') }}</p>
                        </div>
                        <span class="badge bg-light-success text-success">{{ __('Takes ~5 Minutes') }}</span>
                    </div>

                    <div class="row g-3">
                        {{-- Step 1 --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(255,255,255,0.02);">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-primary rounded-pill">1</span>
                                    <h6 class="mb-0">{{ __('Connect Power, Lock & Internet') }}</h6>
                                </div>
                                <ul class="small text-muted mb-0 ps-3" style="line-height:1.7;">
                                    <li>{{ __('Wire the 12V magnetic lock / drop bolt to the eSSL relay terminals') }} (<code>COM</code> + <code>NC</code>).</li>
                                    <li>{{ __('Plug in an Ethernet cable or connect the device to gym Wi-Fi.') }}</li>
                                    <li>{{ __('Ensure') }} <strong>DHCP</strong> {{ __('is turned ON under') }} <strong>Comm. → Ethernet / Wi-Fi</strong>.</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Step 2 --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(255,255,255,0.02);">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-primary rounded-pill">2</span>
                                    <h6 class="mb-0">{{ __('Enter Bengrid Cloud Settings on eSSL') }}</h6>
                                </div>
                                <p class="small text-muted mb-2">{{ __('On the eSSL screen open') }} <strong>Menu → Comm. → Cloud Server Setting (ADMS)</strong> {{ __('and enter:') }}</p>
                                <div class="small" style="line-height:1.8;">
                                    <div><strong>{{ __('Server Mode:') }}</strong> <code>ADMS</code></div>
                                    <div><strong>{{ __('Enable Domain Name:') }}</strong> <code>ON</code></div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span><strong>{{ __('Server Address:') }}</strong> <code id="admsHostVal">{{ $serverHost }}</code></span>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="copyBiometricText('{{ $serverHost }}', this)">{{ __('Copy') }}</button>
                                    </div>
                                    <div><strong>{{ __('Server Port:') }}</strong> <code>443</code> <span class="text-muted">({{ __('or') }} <code>80</code> {{ __('for older HTTP firmware') }})</span></div>
                                    <div><strong>{{ __('Enable Proxy:') }}</strong> <code>OFF</code></div>
                                </div>
                            </div>
                        </div>

                        {{-- Step 3 --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(255,255,255,0.02);">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-primary rounded-pill">3</span>
                                    <h6 class="mb-0">{{ __('Find Serial Number & Add Here') }}</h6>
                                </div>
                                <ul class="small text-muted mb-0 ps-3" style="line-height:1.7;">
                                    <li>{{ __('On the eSSL device open') }} <strong>Menu → System Info → Device Info → Serial Number</strong> {{ __('(or check the back sticker).') }}</li>
                                    <li>{{ __('Click') }} <strong>Add eSSL Device</strong> {{ __('above and enter the exact Serial Number.') }}</li>
                                    <li>{{ __('Wait 15–30 seconds — status will turn green') }} (<strong class="text-success">● Online</strong>).</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Step 4 --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(255,255,255,0.02);">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-primary rounded-pill">4</span>
                                    <h6 class="mb-0">{{ __('Enrol Member Finger or Face') }}</h6>
                                </div>
                                <ul class="small text-muted mb-0 ps-3" style="line-height:1.7;">
                                    <li>{{ __('Bengrid automatically pushes every member to the device using their numeric') }} <strong>Member ID</strong>.</li>
                                    <li>{{ __('On the eSSL device open') }} <strong>User Mgt. → All Users → Select Member ID → Edit → Fingerprint / Face</strong>.</li>
                                    <li>{{ __('Scan the member’s finger or face once and save.') }}</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Step 5 --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(255,255,255,0.02);">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-success rounded-pill">5</span>
                                    <h6 class="mb-0">{{ __('Automatic Lock, Unlock & Attendance') }}</h6>
                                </div>
                                <ul class="small text-muted mb-0 ps-3" style="line-height:1.7;">
                                    <li><strong>{{ __('Active Member:') }}</strong> {{ __('Unlocks the door instantly (works even offline) & logs attendance live.') }}</li>
                                    <li><strong>{{ __('Expired Plan:') }}</strong> {{ __('Door access is auto-blocked after Grace Days while keeping their fingerprint saved.') }}</li>
                                    <li><strong>{{ __('Renewed Plan:') }}</strong> {{ __('Access restores automatically in ~10 seconds — no re-enrolment needed!') }}</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Quick Troubleshooting --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="p-3 rounded border h-100" style="background:rgba(247,172,43,0.06);border-color:rgba(247,172,43,0.28) !important;">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="ti ti-bulb text-warning"></i>
                                    <h6 class="mb-0">{{ __('Quick Troubleshooting') }}</h6>
                                </div>
                                <ul class="small text-muted mb-2 ps-3" style="line-height:1.65;">
                                    <li><strong>{{ __('Still Offline?') }}</strong> {{ __('Check the cloud icon on the eSSL home screen. Restart the device after saving ADMS settings.') }}</li>
                                    <li><strong>{{ __('Older eSSL Firmware?') }}</strong> {{ __('Switch Server Port from 443 to 80 and turn HTTPS off on the device.') }}</li>
                                    <li><strong>{{ __('Test Immediately:') }}</strong> {{ __('Click') }} <strong>Unlock Door</strong> {{ __('on the device card to test the lock relay.') }}</li>
                                </ul>
                                <div class="small text-muted">
                                    {{ __('ADMS URL:') }} <code>https://{{ $serverHost }}/iclock/cdata</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Connected Devices Grid --}}
    @forelse ($devices as $device)
        @php $online = $device->isOnline(); @endphp
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column justify-content-between gap-3">
                    <div>
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div>
                                <h5 class="mb-1 d-flex align-items-center gap-2">
                                    <i class="ti ti-fingerprint text-primary"></i>
                                    <span>{{ $device->name }}</span>
                                </h5>
                                <div class="small text-muted">
                                    {{ $device->model }} · SN: <code>{{ $device->serial_number }}</code>
                                    @if ($device->outlet)
                                        · {{ $device->outlet->name }}
                                    @else
                                        · {{ __('All Branches') }}
                                    @endif
                                </div>
                            </div>
                            <span class="badge {{ $online ? 'bg-light-success text-success' : 'bg-light-secondary text-secondary' }}">
                                ● {{ $online ? __('Online') : __('Offline') }}
                            </span>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-4">
                                <div class="p-2 rounded border text-center">
                                    <div class="small text-muted">{{ __('Today Punches') }}</div>
                                    <div class="fw-bold fs-5">{{ $device->today_punches_count }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded border text-center">
                                    <div class="small text-muted">{{ __('Pending Queue') }}</div>
                                    <div class="fw-bold fs-5">{{ $device->pending_commands_count }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded border text-center">
                                    <div class="small text-muted">{{ __('Grace Days') }}</div>
                                    <div class="fw-bold fs-5">{{ $device->grace_days }}d</div>
                                </div>
                            </div>
                        </div>

                        <div class="small text-muted mt-3 d-flex flex-wrap gap-3">
                            <span><strong>{{ __('Block Mode:') }}</strong> {{ $device->block_mode === 'delete_user' ? __('Delete User') : __('Revoke Access Group (Keep Fingerprint)') }}</span>
                            <span><strong>{{ __('Last Seen:') }}</strong> {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() : __('Waiting for device heartbeat') }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <form method="POST" action="{{ route('biometric.unlock', $device->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="ti ti-lock-open me-1"></i>{{ __('Unlock Door') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('biometric.sync_all', $device->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-users me-1"></i>{{ __('Sync Members') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('biometric.sync_staff', $device->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-info">
                                <i class="ti ti-user-shield me-1"></i>{{ __('Sync Coaches') }}
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editBiometricModal{{ $device->id }}">
                            <i class="ti ti-edit me-1"></i>{{ __('Edit') }}
                        </button>
                        <form method="POST" action="{{ route('biometric.destroy', $device->id) }}" class="d-inline ms-auto" onsubmit="return confirm('{{ __('Remove this biometric device and its logs?') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div class="modal fade" id="editBiometricModal{{ $device->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('biometric.update', $device->id) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Edit eSSL Device') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Door / Device Name') }}</label>
                            <input type="text" name="name" class="form-control" value="{{ $device->name }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Model') }}</label>
                                <input type="text" name="model" class="form-control" value="{{ $device->model }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Branch / Outlet') }}</label>
                                <select name="outlet_id" class="form-select">
                                    <option value="">{{ __('All Branches') }}</option>
                                    @foreach ($outlets as $outlet)
                                        <option value="{{ $outlet->id }}" {{ (string) $device->outlet_id === (string) $outlet->id ? 'selected' : '' }}>{{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Grace Days') }}</label>
                                <input type="number" name="grace_days" min="0" max="60" class="form-control" value="{{ $device->grace_days }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">{{ __('Expiry Block Mode') }}</label>
                                <select name="block_mode" class="form-select">
                                    <option value="disable_group" {{ $device->block_mode === 'disable_group' ? 'selected' : '' }}>{{ __('Disable Access Group (Keep Fingerprint)') }}</option>
                                    <option value="delete_user" {{ $device->block_mode === 'delete_user' ? 'selected' : '' }}>{{ __('Delete User From Device') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="auto_sync_enabled" value="1" {{ $device->auto_sync_enabled ? 'checked' : '' }}>
                            <label class="form-check-label">{{ __('Auto-block expired & auto-restore renewed members') }}</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="notify_on_expired_scan" value="1" {{ ($device->notify_on_expired_scan ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label">{{ __('Alert admin when an expired member scans at the door') }}</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="sync_staff_enabled" value="1" {{ ($device->sync_staff_enabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label">{{ __('Sync coaches & staff separately (no expiry block)') }}</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $device->is_active ? 'checked' : '' }}>
                            <label class="form-check-label">{{ __('Device Active') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-body text-center py-5">
                    <i class="ti ti-fingerprint text-primary" style="font-size:44px;"></i>
                    <h5 class="mt-3 mb-1">{{ __('No eSSL Biometric Doors Connected Yet') }}</h5>
                    <p class="text-muted mb-3">{{ __('Add your eSSL F22, MB160, SpeedFace, or uFace Serial Number to enable automated door unlock and attendance sync.') }}</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBiometricModal">
                        <i class="ti ti-plus me-1"></i>{{ __('Add eSSL Device') }}
                    </button>
                </div>
            </div>
        </div>
    @endforelse

    {{-- Recent Punches & Command Queue Tabs --}}
    <div class="col-12">
        <div class="card mb-0">
            <div class="card-header pb-0">
                <ul class="nav nav-tabs border-bottom-0" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#biometricLogsTab" type="button">
                            <i class="ti ti-clock me-1"></i>{{ __('Recent Punches') }} ({{ $recentLogs->count() }})
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#biometricCommandsTab" type="button">
                            <i class="ti ti-terminal-2 me-1"></i>{{ __('ADMS Command Queue') }} ({{ $recentCommands->count() }})
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body tab-content">
                <div class="tab-pane fade show active" id="biometricLogsTab">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Time') }}</th>
                                    <th>{{ __('Door') }}</th>
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('PIN') }}</th>
                                    <th>{{ __('Mode') }}</th>
                                    <th>{{ __('Access') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentLogs as $log)
                                    <tr>
                                        <td>{{ $log->punched_at?->format('d M Y, h:i A') }}</td>
                                        <td>{{ $log->device?->name ?? '-' }}</td>
                                        <td>{{ $log->user?->name ?? __('Unmatched PIN') }}</td>
                                        <td><code>{{ $log->biometric_pin }}</code></td>
                                        <td class="text-capitalize">{{ $log->verify_mode }}</td>
                                        <td>
                                            @if ($log->access_status === 'granted')
                                                <span class="badge bg-light-success text-success">{{ __('Granted') }}</span>
                                            @elseif ($log->access_status === 'staff_granted')
                                                <span class="badge bg-light-info text-info">{{ __('Coach / Staff') }}</span>
                                            @elseif ($log->access_status === 'expired_warning')
                                                <span class="badge bg-light-danger text-danger">{{ __('Expired — Block Queued') }}</span>
                                                @php
                                                    $waPhone = preg_replace('/\D+/', '', (string) ($log->user?->phone_number ?? ''));
                                                    $waMsg = rawurlencode('Hi ' . ($log->user?->name ?? 'Member') . ', your gym plan appears expired at ' . ($log->device?->name ?? 'the door') . '. Please renew to restore instant door access!');
                                                @endphp
                                                @if ($waPhone !== '')
                                                    <a href="https://wa.me/{{ $waPhone }}?text={{ $waMsg }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success py-0 px-2 ms-1">
                                                        <i class="ti ti-brand-whatsapp"></i> {{ __('Alert') }}
                                                    </a>
                                                @endif
                                            @else
                                                <span class="badge bg-light-warning text-warning">{{ __('Unmatched PIN') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No biometric punches logged yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="biometricCommandsTab">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Door') }}</th>
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('Action') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Updated') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentCommands as $cmd)
                                    <tr>
                                        <td><code>{{ $cmd->id }}</code></td>
                                        <td>{{ $cmd->device?->name ?? '-' }}</td>
                                        <td>{{ $cmd->user?->name ?? '-' }}</td>
                                        <td><span class="text-capitalize">{{ str_replace('_', ' ', $cmd->command_type) }}</span></td>
                                        <td>
                                            @php
                                                $statusClass = match ($cmd->status) {
                                                    'completed' => 'bg-light-success text-success',
                                                    'sent' => 'bg-light-info text-info',
                                                    'failed' => 'bg-light-danger text-danger',
                                                    default => 'bg-light-warning text-warning',
                                                };
                                            @endphp
                                            <span class="badge {{ $statusClass }} text-capitalize">{{ $cmd->status }}</span>
                                        </td>
                                        <td>{{ $cmd->updated_at?->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No ADMS commands queued yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add eSSL Device Modal --}}
<div class="modal fade" id="addBiometricModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('biometric.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Add eSSL Biometric Door') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Door / Device Name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="{{ __('e.g. Main Entrance Door') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('eSSL Serial Number (SN)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="serial_number" class="form-control" placeholder="{{ __('e.g. CEXJ210460123') }}" required>
                    <div class="form-text">{{ __('Found on the back sticker or under Menu → System Info → Device Info.') }}</div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Model') }}</label>
                        <input type="text" name="model" class="form-control" value="eSSL F22 / ADMS">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Branch / Outlet') }}</label>
                        <select name="outlet_id" class="form-select">
                            <option value="">{{ __('All Branches') }}</option>
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Grace Days') }}</label>
                        <input type="number" name="grace_days" min="0" max="60" class="form-control" value="0">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">{{ __('Expiry Block Mode') }}</label>
                        <select name="block_mode" class="form-select">
                            <option value="disable_group" selected>{{ __('Disable Access Group (Keep Fingerprint)') }}</option>
                            <option value="delete_user">{{ __('Delete User From Device') }}</option>
                        </select>
                    </div>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="auto_sync_enabled" value="1" checked>
                    <label class="form-check-label">{{ __('Auto-block expired & auto-restore renewed members') }}</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="notify_on_expired_scan" value="1" checked>
                    <label class="form-check-label">{{ __('Alert admin when an expired member scans at the door') }}</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="sync_staff_enabled" value="1" checked>
                    <label class="form-check-label">{{ __('Sync coaches & staff separately (no expiry block)') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('Connect Device') }}</button>
            </div>
        </form>
    </div>
</div>
<script>
function copyBiometricText(text, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
            var old = btn.innerText;
            btn.innerText = '{{ __('Copied!') }}';
            setTimeout(function () { btn.innerText = old; }, 1500);
        });
    }
}
</script>
@endsection
