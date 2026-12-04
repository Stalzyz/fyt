@extends('layouts.auth')
@section('tab-title')
    {{ __('Confirm Password') }}
@endsection

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <h2 class="h4 mb-1">{{ __('Confirm your password') }}</h2>
            <p class="text-muted small mb-0">{{ __('This is a secure area. Please confirm your password before continuing.') }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />

        {{ Form::open(['route' => 'password.confirm', 'method' => 'post', 'id' => 'confirmPasswordForm']) }}
        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password"
                    placeholder="••••••••" autocomplete="current-password" required autofocus />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Confirming...') }}">{{ __('Confirm Password') }}</button>
        </div>

        <hr class="my-4" />
        <p class="text-center text-muted small mb-0">
            <a class="text-primary fw-semibold text-decoration-none" href="{{ route('dashboard') }}">{{ __('Return to Dashboard') }}</a>
        </p>
        {{ Form::close() }}
    </div>
@endsection
