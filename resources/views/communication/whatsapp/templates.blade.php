@extends('layouts.app')
@section('page-title', __('WhatsApp Template Library'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('automation.index') }}">{{ __('Automation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('WhatsApp Templates') }}</li>
@endsection

@section('content')
<div class="gm-module-shell">
    <x-gymit.communication-nav />

    <div>
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Search template') }}</label>
                        <input name="search" value="{{ request('search') }}" placeholder="{{ __('Search template name') }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Category') }}</label>
                        <select name="category" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach (['MARKETING', 'UTILITY', 'AUTHENTICATION'] as $cat)
                                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Language') }}</label>
                        <input name="language" value="{{ request('language') }}" placeholder="en_US" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Status') }}</label>
                        <select name="status" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach (['APPROVED', 'PENDING', 'REJECTED', 'PAUSED', 'DISABLED', 'UNKNOWN'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">{{ __('Filter') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-0">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Meta-Synchronised Templates') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Synced directly from your organisation’s connected Meta WABA') }}</p>
                </div>
                <a href="{{ route('communication.whatsapp.settings') }}" class="btn btn-sm btn-secondary">{{ __('Account Settings') }}</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Template name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Language') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Header') }}</th>
                            <th>{{ __('Body') }}</th>
                            <th>{{ __('Buttons') }}</th>
                            <th>{{ __('Updated') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $t)
                            <tr>
                                <td class="fw-semibold text-white">{{ $t->name }}</td>
                                <td>{{ $t->category }}</td>
                                <td><code>{{ $t->language }}</code></td>
                                <td><x-gymit.status-badge :status="$t->status" /></td>
                                <td>{{ $t->header_type ?: '—' }}</td>
                                <td style="max-width: 280px;">{{ \Illuminate\Support\Str::limit($t->body, 100) }}</td>
                                <td>{{ count($t->buttons ?? []) }}</td>
                                <td class="small">{{ optional($t->meta_updated_at)->toDateTimeString() ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-template"
                                        :title="__('No Meta-synced templates found')"
                                        :description="__('Connect your WhatsApp Cloud API account and synchronise approved templates to use them in workflows.')"
                                    >
                                        <a href="{{ route('communication.whatsapp.settings') }}" class="btn btn-sm btn-primary">{{ __('Connect WhatsApp') }}</a>
                                    </x-gymit.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($templates->hasPages())
                <div class="card-footer">{{ $templates->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
