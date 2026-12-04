@extends('layouts.auth')
@section('tab-title')
    {{ __('Two-Factor Verification') }}
@endsection

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <div class="mb-3">
                <span class="gm-stat-card__icon gm-stat-card__icon--primary d-inline-flex mx-auto" style="width:48px;height:48px;">
                    <i class="ti ti-lock f-22"></i>
                </span>
            </div>
            <h2 class="h4 mb-1">{{ __('Two-factor verification') }}</h2>
            <p class="text-muted small mb-0">{{ __('Enter the 6-digit code from your authenticator app to continue.') }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />

        <form method="POST" action="{{ route('otp.check') }}" id="otpVerifyForm">
            @csrf
            <div class="mb-3">
                <label for="otp" class="form-label">{{ __('Verification Code') }}</label>
                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                    class="form-control text-center fs-4 fw-bold @error('otp') is-invalid @enderror"
                    style="letter-spacing: 0.35em; font-family: var(--gm-font-mono);"
                    id="otp" name="otp" placeholder="000000" autocomplete="one-time-code" required autofocus />
                @error('otp')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Verifying...') }}">{{ __('Verify & Continue') }}</button>
            </div>
        </form>

        <hr class="my-4" />
        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="btn btn-link text-muted small text-decoration-none">
                {{ __('Sign out') }}
            </button>
        </form>
    </div>
@endsection
