@extends('layouts.auth')
@section('tab-title')
    {{ __('Confirm Password') }}
@endsection
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="d-flex justify-content-center">
                    <div class="auth-header">
                        <h2 class="text-secondary"><b>{{ __('Confirm your password') }} </b></h2>
                        <p class="f-16 mt-2">{{ __('Please confirm your password before continuing.') }}</p>
                    </div>
                </div>
            </div>
            @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            {{ Form::open(['route' => 'password.confirm', 'method' => 'post', 'id' => 'confirmPasswordForm']) }}
            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="password" name="password"
                    placeholder="{{ __('Password') }}" autocomplete="current-password" />
                <label for="password">{{ __('Password') }}</label>
                @error('password')
                    <span class="invalid-feedback d-block text-danger" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-secondary p-2">{{ __('Confirm') }}</button>
            </div>
            <hr />
            <h5 class="d-flex justify-content-center">{{ __('Back to') }} <a class="ms-1 text-secondary"
                    href="{{ route('login') }}">{{ __('Log In') }}</a>
            </h5>
            {{ Form::close() }}
        </div>
    </div>
@endsection
