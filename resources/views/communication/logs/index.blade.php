@extends('layouts.app')
@section('page-title', __('Communication Logs'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('automation.index') }}">{{ __('Automation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Delivery Logs') }}</li>
@endsection

@section('content')
<div class="gm-module-shell">
    <x-gymit.communication-nav />

    <div>
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Channel') }}</label>
                        <select name="channel" class="form-select">
                            <option value="">{{ __('All Channels') }}</option>
                            <option value="whatsapp" {{ request('channel') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                            <option value="email" {{ request('channel') === 'email' ? 'selected' : '' }}>Email</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Status') }}</label>
                        <input name="status" value="{{ request('status') }}" class="form-control" placeholder="sent / delivered / failed">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('From') }}</label>
                        <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('To') }}</label>
                        <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">{{ __('Filter') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Unified Email & WhatsApp Delivery Logs') }}</h5>
                <p class="text-muted small mb-0">{{ __('Real-time message dispatch audit trail across your organisation') }}</p>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Channel') }}</th>
                            <th>{{ __('Recipient') }}</th>
                            <th>{{ __('Provider ID') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Error') }}</th>
                            <th>{{ __('Occurred') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $l)
                            <tr>
                                <td><x-gymit.status-badge :status="$l->channel" /></td>
                                <td class="text-white">{{ $l->recipient }}</td>
                                <td><code>{{ $l->provider_message_id ?: '—' }}</code></td>
                                <td><x-gymit.status-badge :status="$l->status" /></td>
                                <td class="small" style="color: var(--gm-error);">{{ $l->error ?: '—' }}</td>
                                <td class="small">{{ optional($l->occurred_at)->toDateTimeString() ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-history"
                                        :title="__('No communication logs recorded')"
                                        :description="__('Once workflows send WhatsApp templates or emails, every delivery attempt and status will appear here.')"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="card-footer">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
