@extends('layouts.auth')
@section('tab-title', __('Access Denied'))
@section('content')
    <div class="gm-auth-card text-center">
        <span class="gm-badge gm-badge--error mb-3">403 &middot; {{ __('Access Denied') }}</span>
        <h2 class="h4 mb-2">{{ __('Permission required') }}</h2>
        <p class="text-muted small mb-4">{{ __('You do not have permission to view this page or perform this action.') }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">{{ __('Go Back') }}</a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('Dashboard') }}</a>
        </div>
    </div>
@endsection
