@extends('layouts.auth')
@section('tab-title')
    {{ __('Verify Email') }}
@endsection

@section('content')
    <div class="gm-auth-card text-center">
        <div class="mb-3">
            <span class="gm-stat-card__icon gm-stat-card__icon--primary d-inline-flex mx-auto" style="width:48px;height:48px;">
                <i class="ti ti-mail f-22"></i>
            </span>
        </div>
        <h2 class="h4 mb-2">{{ __('Verify your email address') }}</h2>
        <p class="text-muted small mb-4">
            {{ __('Before continuing, please check your inbox for the verification link we sent to your email address.') }}
        </p>

        @if (session('resent') || session('status') === 'verification-link-sent')
            <x-gymit.alert type="success" :message="__('A fresh verification link has been sent to your email address.')" />
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="d-grid mb-3">
            @csrf
            <button type="submit" class="btn btn-primary" data-loading-text="{{ __('Sending...') }}">
                {{ __('Resend Verification Email') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link text-muted small text-decoration-none">
                {{ __('Sign out and use another account') }}
            </button>
        </form>
    </div>
@endsection
