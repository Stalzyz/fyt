@extends('layouts.auth')
@section('tab-title', __('Server Error'))
@section('content')
    <div class="gm-auth-card text-center">
        <span class="gm-badge gm-badge--error mb-3">500 &middot; {{ __('Server Error') }}</span>
        <h2 class="h4 mb-2">{{ __('Something went wrong') }}</h2>
        <p class="text-muted small mb-4">{{ __('An unexpected error occurred while processing your request. Please try again.') }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">{{ __('Try Again') }}</a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('Dashboard') }}</a>
        </div>
    </div>
@endsection
