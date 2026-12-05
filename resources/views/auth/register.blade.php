@extends('layouts.auth')
@php
    $settings = settings();
@endphp
@section('tab-title')
    {{ __('Create Account') }}
@endsection
@push('script-page')
    @if (($settings['google_recaptcha'] ?? 'off') == 'on')
        {!! NoCaptcha::renderJs() !!}
    @endif
@endpush

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <h2 class="h4 mb-1">{{ __('Create your Bengrid account') }}</h2>
            <p class="text-muted small mb-0">{{ __('Start setting up your gym in minutes with our guided workspace') }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />
        <x-gymit.alert type="success" :message="session('success')" />

        {{ Form::open(['route' => 'register', 'method' => 'post', 'id' => 'register-Form']) }}
        <div class="mb-3">
            <label for="name" class="form-label">{{ __('Full Name') }}</label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                value="{{ old('name') }}" placeholder="{{ __('e.g. Alex Rivera') }}" autocomplete="name" required autofocus />
            @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Work Email Address') }}</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                value="{{ old('email') }}" placeholder="owner@yourgym.com" autocomplete="email" required />
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password"
                    placeholder="{{ __('Create a strong password') }}" autocomplete="new-password" required />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation"
                    placeholder="{{ __('Re-enter your password') }}" autocomplete="new-password" required />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password_confirmation" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password_confirmation')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="agree" name="agree" required />
            <label class="form-check-label text-muted small" for="agree">
                {{ __('I agree to the') }}
                <a class="text-primary text-decoration-none" href="{{ !empty($menu->slug) ? route('page', $menu->slug) : '#' }}">{{ __('Terms and Conditions') }}</a>.
            </label>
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
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Creating account...') }}">{{ __('Create Account') }}</button>
        </div>

        <hr class="my-4" />
        <p class="text-center text-muted small mb-0">
            {{ __('Already have an account?') }}
            <a class="text-primary fw-semibold text-decoration-none ms-1" href="{{ route('login') }}">{{ __('Sign in') }}</a>
        </p>
        {{ Form::close() }}
    </div>
@endsection
