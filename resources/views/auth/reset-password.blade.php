@extends('layouts.auth')
@section('tab-title')
    {{ __('Set New Password') }}
@endsection

@section('content')
    <div class="gm-auth-card">
        <div class="text-center mb-4">
            <h2 class="h4 mb-1">{{ __('Set a new password') }}</h2>
            <p class="text-muted small mb-0">{{ __('Enter your email and choose a new password below.') }}</p>
        </div>

        <x-gymit.alert type="error" :message="session('error')" />
        <x-gymit.alert type="success" :message="session('status')" />

        {{ Form::open(['route' => 'password.update', 'method' => 'post', 'id' => 'resetPasswordForm']) }}
        <input type="hidden" name="token" value="{{ isset($request) ? $request->route('token') : request()->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email Address') }}</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                value="{{ old('email', isset($request) ? $request->email : request('email')) }}" placeholder="owner@yourgym.com" required autofocus />
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('New Password') }}</label>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password"
                    placeholder="••••••••" autocomplete="new-password" required />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">{{ __('Confirm New Password') }}</label>
            <div class="gm-password-wrap">
                <input type="password" class="form-control pe-5 @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation"
                    placeholder="••••••••" autocomplete="new-password" required />
                <button type="button" class="gm-password-toggle" data-gm-toggle-pw="password_confirmation" aria-label="{{ __('Show password') }}">
                    <i class="ti ti-eye"></i>
                </button>
            </div>
            @error('password_confirmation')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Updating...') }}">{{ __('Update Password') }}</button>
        </div>
        {{ Form::close() }}
    </div>
@endsection
