@extends('layouts.auth')
@section('tab-title', __('Session Expired'))
@section('content')
    <div class="gm-auth-card text-center">
        <span class="gm-badge gm-badge--warning mb-3">419 &middot; {{ __('Session Expired') }}</span>
        <h2 class="h4 mb-2">{{ __('Your session expired') }}</h2>
        <p class="text-muted small mb-4">{{ __('For your security, this form session timed out. Please refresh or sign in again.') }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">{{ __('Refresh') }}</a>
            <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Sign In') }}</a>
        </div>
    </div>
@endsection
