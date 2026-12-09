@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
@endphp
@section('page-title')
    @if (\Auth::user()->type == 'super admin')
        {{ __('Customer') }}
    @else
        {{ __('User') }}
    @endif
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        @if (\Auth::user()->type == 'super admin')
            {{ __('Customers') }}
        @else
            {{ __('Users') }}
        @endif
    </li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>
                                @if (\Auth::user()->type == 'super admin')
                                    {{ __('Customer List') }}
                                @else
                                    {{ __('User List') }}
                                @endif
                            </h5>
                        </div>
                        @if (Gate::check('create user') || Gate::check('create attendance'))
                            <div class="col-auto d-flex flex-wrap gap-2">
                                @if (Gate::check('create attendance'))
                                    <a href="{{ route('qr.attendance.scan') }}" class="btn btn-primary" data-size="lg" data-title="{{ __('Scan QR for admission') }}">
                                        <i class="ti ti-scan align-text-bottom"></i>
                                        {{ __('Scan QR') }}
                                    </a>
                                @endif
                                @if (Gate::check('create user'))
                                    <a href="#" class="btn btn-secondary customModal" data-size="lg"
                                        data-url="{{ route('users.create') }}"
                                        data-title=" @if (\Auth::user()->type == 'super admin') {{ __('Create Customer') }}
                                    @else
                                        {{ __('Create User') }} @endif">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        @if (\Auth::user()->type == 'super admin')
                                            {{ __('Create Customer') }}
                                        @else
                                            {{ __('Create User') }}
                                        @endif
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('User Profile') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    @if (\Auth::user()->type == 'super admin')
                                        <th>{{ __('Active Package') }}</th>
                                        <th>{{ __('Package Due Date') }}</th>
                                    @else
                                        <th>{{ __('Assign Role') }}</th>
                                    @endif
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 wid-40">
                                                    {!! userAvatarHtml($user, 'gm-avatar-md') !!}
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">
                                                        {{ $user->name }}
                                                        @if (\Auth::user()->type == 'super admin' && $user->type === 'owner')
                                                            <span class="badge bg-light-primary text-primary ms-1" style="font-size:10.5px;">#GYM-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                        @endif
                                                    </h5>
                                                    <p class="text-muted f-12 mb-0">
                                                        {{ !empty($user->phone_number) ? $user->phone_number : '' }} </p>
                                                </div>
                                            </div>

                                        </td>

                                        <td>{{ $user->email }} </td>
                                        @if (\Auth::user()->type == 'super admin')
                                            @php $acc = $user->subscriptionAccessState(); @endphp
                                            <td>
                                                <div>{{ !empty($user->subscriptions) ? $user->subscriptions->title : '-' }}</div>
                                                @if ($acc['state'] === 'suspended')
                                                    <span class="badge bg-danger mt-1">{{ __('Suspended') }}</span>
                                                @elseif ($acc['state'] === 'locked')
                                                    <span class="badge bg-danger mt-1">{{ __('Locked') }}</span>
                                                @elseif ($acc['state'] === 'grace')
                                                    <span class="badge bg-warning text-dark mt-1">{{ __('Grace (Read-Only)') }}</span>
                                                @else
                                                    <span class="badge bg-success mt-1">{{ __('Active') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div>{{ !empty($user->subscription_expire_date) ? dateFormat($user->subscription_expire_date) : __('Unlimited') }}</div>
                                                <div class="d-flex gap-1 mt-1 flex-wrap">
                                                    <form method="POST" action="{{ route('superadmin.users.extend', encrypt($user->id)) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="days" value="7">
                                                        <button type="submit" class="btn btn-xs btn-outline-warning py-0 px-2" style="font-size:11px;">+7d</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('superadmin.users.extend', encrypt($user->id)) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="days" value="30">
                                                        <button type="submit" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;">+30d</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('superadmin.users.suspend', encrypt($user->id)) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs {{ (int)($user->is_active ?? 1) === 1 ? 'btn-outline-danger' : 'btn-success' }} py-0 px-2" style="font-size:11px;">
                                                            {{ (int)($user->is_active ?? 1) === 1 ? __('Suspend') : __('Activate') }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @else
                                            <td>{{ ucfirst($user->type) }} </td>
                                        @endif
                                        <td>
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['users.destroy', encrypt($user->id)]]) !!}
                                                @if (Gate::check('create attendance'))
                                                    <a class="avtar avtar-xs btn-link-primary text-primary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Scan QR for admission') }}" href="{{ route('qr.attendance.scan') }}"><i data-feather="scan-line"></i></a>
                                                @endif
                                                @if (Gate::check('manage attendance'))
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('QR admission code') }}" href="{{ route('qr.attendance.download', $user->id) }}"><i class="ti ti-qrcode"></i></a>
                                                @endif
                                                @if (Auth::user()->canImpersonate())
                                                    <a class=" avtar avtar-xs btn-link-info text-info"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Continue as Customer') }}"
                                                        href="{{ route('impersonate', $user->id) }}"> <i
                                                            data-feather="log-in"></i></a>
                                                @endif
                                                @can('show user')
                                                    <a class="avtar avtar-xs btn-link-warning text-warning"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}"
                                                        href="{{ route('users.show', parameters: encrypt($user->id)) }}"
                                                        data-title="{{ __('Edit User') }}"> <i data-feather="eye"></i></a>
                                                @endcan
                                                @can('edit user')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                        data-bs-toggle="tooltip" data-size="lg"
                                                        data-bs-original-title="{{ __('Edit') }}" href="#"
                                                        data-url="{{ route('users.edit', encrypt($user->id)) }}"
                                                        data-title="{{ __('Edit User') }}"> <i data-feather="edit"></i></a>
                                                @endcan
                                                @if (in_array(\Auth::user()->type, ['super admin', 'owner'], true))
                                                    <a class="avtar avtar-xs btn-link-primary text-primary js-reset-pw-btn"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#tenantResetPasswordModal"
                                                        data-action="{{ route('users.reset_password', encrypt($user->id)) }}"
                                                        data-name="{{ $user->name }} ({{ $user->email }})"
                                                        title="{{ __('Reset Password') }}" href="#">
                                                        <i class="ti ti-key"></i>
                                                    </a>
                                                @endif
                                                @can('delete user')
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete') }}"
                                                        href="#"> <i data-feather="trash-2"></i></a>
                                                @endcan
                                                {!! Form::close() !!}
                                            </div>

                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (in_array(\Auth::user()->type, ['super admin', 'owner'], true))
        <div class="modal fade" id="tenantResetPasswordModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="tenantResetPasswordForm" action="">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="ti ti-key me-1 text-primary"></i>{{ __('Reset Password') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-3">
                                {{ __('Set a new password for') }} <strong class="text-white" id="tenantResetPasswordName"></strong>.
                            </p>
                            <div class="mb-3">
                                <label class="form-label">{{ __('New Password') }} <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" minlength="6" required placeholder="{{ __('Minimum 6 characters') }}">
                            </div>
                            <div class="mb-1">
                                <label class="form-label">{{ __('Confirm Password') }} <span class="text-danger">*</span></label>
                                <input type="password" name="password_confirmation" class="form-control" minlength="6" required placeholder="{{ __('Re-enter new password') }}">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Update Password') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @push('script-page')
            <script>
                $(document).on('click', '.js-reset-pw-btn', function () {
                    $('#tenantResetPasswordForm').attr('action', $(this).data('action'));
                    $('#tenantResetPasswordName').text($(this).data('name'));
                    $('#tenantResetPasswordForm input[type="password"]').val('');
                });
            </script>
        @endpush
    @endif
@endsection
