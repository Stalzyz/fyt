@extends('layouts.app')
@section('page-title', __('Email Template Centre'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('automation.index') }}">{{ __('Automation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Email Templates') }}</li>
@endsection

@section('content')
<div class="gm-module-shell">
    <x-gymit.communication-nav />

    <div>
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">{{ __('Search templates') }}</label>
                        <input name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('Search by name or subject') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Category') }}</label>
                        <select name="category" class="form-select">
                            <option value="">{{ __('All Categories') }}</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c }}" {{ request('category') === $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Status') }}</label>
                        <select name="status" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach (['draft', 'active', 'archived'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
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
                    <h5 class="mb-0">{{ __('Email Templates') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Sanitised HTML templates with safe dynamic variable rendering') }}</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Subject') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Updated') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $t)
                            <tr>
                                <td class="fw-semibold text-white">{{ $t->name }}</td>
                                <td>{{ $t->category ?: '—' }}</td>
                                <td>{{ $t->subject }}</td>
                                <td><x-gymit.status-badge :status="$t->status" /></td>
                                <td class="small">{{ optional($t->updated_at)->toDateTimeString() ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-mail"
                                        :title="__('No email templates yet')"
                                        :description="__('Create active email templates to power automated member onboarding, renewal reminders and payment receipts.')"
                                    />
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
