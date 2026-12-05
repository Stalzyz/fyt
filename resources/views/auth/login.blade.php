@extends('layouts.auth')
@php
    $settings = settings();
    $registerPage = getSettingsValByName('register_page');
@endphp
@section('tab-title')
    {{ __('Sign In') }}
@endsection
@push('script-page')
    @if (($settings['google_recaptcha'] ?? 'off') == 'on')
        {!! NoCaptcha::renderJs() !!}
    @endif
@endpush

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <h2 class="h4 mb-1">{{ __('Welcome back') }}</h2>
            <p class="text-muted small mb-0">{{ __('Sign in to access your Bengrid workspace') }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />
        <x-gymit.alert type="success" :message="session('success') ?: session('status')" />

        {{ Form::open(['route' => 'login', 'method' => 'post', 'id' => 'loginForm', 'class' => 'login-form']) }}
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email Address') }}</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                value="{{ old('email') }}" placeholder="owner@yourgym.com" autocomplete="email" required autofocus />
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label mb-0">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-primary text-decoration-none">{{ __('Forgot password?') }}</a>
                @endif
            </div>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password"
                    placeholder="••••••••" autocomplete="current-password" required />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }} />
            <label class="form-check-label text-muted small" for="remember">{{ __('Keep me signed in') }}</label>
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
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Signing in...') }}">{{ __('Sign In') }}</button>
        </div>

        @if ($registerPage == 'on')
            <hr class="my-4" />
            <p class="text-center text-muted small mb-0">
                {{ __("Don't have an account yet?") }}
                <a class="text-primary fw-semibold text-decoration-none ms-1" href="{{ route('register') }}">{{ __('Create gym account') }}</a>
            </p>
        @endif
        {{ Form::close() }}
    </div>
@endsection
