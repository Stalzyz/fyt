@extends('layouts.app')
@section('page-title', __('WhatsApp Cloud API'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('automation.index') }}">{{ __('Automation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('WhatsApp Cloud API') }}</li>
@endsection

@section('content')
<div class="gm-module-shell">
    <x-gymit.communication-nav />

    <div>
        {{-- Connected Accounts --}}
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Connected WhatsApp Accounts') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Meta WhatsApp Cloud API accounts configured for this organisation') }}</p>
                </div>
                <x-gymit.status-badge :status="$accounts->isNotEmpty() ? 'connected' : 'pending'" :label="$accounts->isNotEmpty() ? $accounts->count() . ' Configured' : 'Not Connected'" />
            </div>
            <div class="card-body">
                @if ($accounts->isNotEmpty())
                    <div class="d-flex flex-column gap-3">
                        @foreach ($accounts as $a)
                            <div class="p-3 rounded-3" style="background: var(--gm-surface-elevated); border: 1px solid var(--gm-border);">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <strong class="fs-6">{{ $a['business_display_name'] ?? $a['business_phone_number'] }}</strong>
                                        <x-gymit.status-badge :status="$a['connection_status']" />
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('communication.whatsapp.verify', $a['id']) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-secondary">{{ __('Verify connection') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('communication.whatsapp.sync', $a['id']) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-primary">{{ __('Synchronise templates') }}</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="small text-muted">
                                    WABA <code>{{ $a['waba_id'] }}</code> &middot;
                                    Phone Number ID <code>{{ $a['phone_number_id'] }}</code> &middot;
                                    Approved <strong>{{ $a['approved_template_count'] }}</strong> /
                                    Pending <strong>{{ $a['pending_template_count'] }}</strong> /
                                    Rejected <strong>{{ $a['rejected_template_count'] }}</strong>
                                    @if (!empty($a['last_template_synced_at']))
                                        &middot; Last sync {{ $a['last_template_synced_at'] }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-gymit.empty-state
                        icon="ti-brand-whatsapp"
                        :title="__('No WhatsApp Cloud API account connected')"
                        :description="__('Add your Meta WABA ID, Phone Number ID and system-user token below to verify and synchronise approved templates.')"
                    />
                @endif
            </div>
        </div>

        {{-- Configuration Form --}}
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Configure WhatsApp Cloud API') }}</h5>
                <p class="text-muted small mb-0">{{ __('Tokens and secrets are stored write-only and never displayed again after saving.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('communication.whatsapp.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('WABA ID') }} <span class="text-danger">*</span></label>
                            <input name="waba_id" class="form-control" placeholder="e.g. 109283746501928" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Phone Number ID') }} <span class="text-danger">*</span></label>
                            <input name="phone_number_id" class="form-control" placeholder="e.g. 104829104728193" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Business phone') }}</label>
                            <input name="business_phone_number" class="form-control" placeholder="+1 555 019 2834">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Meta App ID') }}</label>
                            <input name="app_id" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Graph API version') }}</label>
                            <input name="graph_api_version" class="form-control" value="v20.0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Webhook verification token') }}</label>
                            <input name="webhook_verify_token" class="form-control">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">{{ __('Permanent access token / system-user token') }} <small class="text-muted">({{ __('write-only; never shown again') }})</small></label>
                            <input type="password" name="access_token" class="form-control" autocomplete="off">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">{{ __('Meta App Secret') }} <small class="text-muted">({{ __('write-only') }})</small></label>
                            <input type="password" name="app_secret" class="form-control" autocomplete="off">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 pt-3" style="border-top: 1px solid var(--gm-border);">
                        <div class="small text-muted">
                            {{ __('Meta webhook callback:') }} <code>{{ url('/api/whatsapp/webhook') }}</code>
                        </div>
                        <button class="btn btn-primary">{{ __('Save configuration') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
