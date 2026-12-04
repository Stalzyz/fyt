@extends('layouts.auth')
@php
    $settings = settings();
@endphp
@section('tab-title')
    {{ __('Forgot Password') }}
@endsection
@push('script-page')
    @if (($settings['google_recaptcha'] ?? 'off') == 'on')
        {!! NoCaptcha::renderJs() !!}
    @endif
@endpush

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <h2 class="h4 mb-1">{{ __('Reset your password') }}</h2>
            <p class="text-muted small mb-0">{{ __("Enter your account email and we'll send you a reset link.") }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />
        <x-gymit.alert type="success" :message="session('success') ?: session('status')" />

        {{ Form::open(['route' => 'password.email', 'method' => 'post', 'id' => 'forgotpasswordForm']) }}
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email Address') }}</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                value="{{ old('email') }}" placeholder="owner@yourgym.com" autocomplete="email" required autofocus />
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        @if (($settings['google_recaptcha'] ?? 'off') == 'on')
            <div class="mb-3">
                {!! NoCaptcha::display() !!}
                @error('g-recaptcha-response')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        @endif

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Sending link...') }}">{{ __('Send Reset Link') }}</button>
        </div>

        <hr class="my-4" />
        <p class="text-center text-muted small mb-0">
            {{ __('Remembered your password?') }}
            <a class="text-primary fw-semibold text-decoration-none ms-1" href="{{ route('login') }}">{{ __('Back to Sign In') }}</a>
        </p>
        {{ Form::close() }}
    </div>
@endsection
