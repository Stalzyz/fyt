@extends('layouts.auth')
@section('tab-title', __('Page Not Found'))
@section('content')
    <div class="gm-auth-card text-center">
        <span class="gm-badge gm-badge--info mb-3">404 &middot; {{ __('Not Found') }}</span>
        <h2 class="h4 mb-2">{{ __('Page not found') }}</h2>
        <p class="text-muted small mb-4">{{ __('The page or record you requested could not be found or is outside your workspace.') }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">{{ __('Go Back') }}</a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('Dashboard') }}</a>
        </div>
    </div>
@endsection
