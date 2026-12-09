@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
@endphp
@section('page-title')
    {{ __('Users') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">{{ __('Users') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Show') }}</li>
@endsection
@push('script-page')
    <script>
        $(document).on('change', '.plan_change', function() {
            $('.plan_change_info').hide();
            var plan_id = $('.plan_change:checked').attr('id');
            $('.plan_change_info.' + plan_id).show();
            console.log($('.plan_change_info.' + plan_id));

        });
    </script>
@endpush
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header pb-0">
                    <ul class="nav nav-tabs profile-tabs" id="myTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="profile-tab-1" data-bs-toggle="tab" href="#profile-1"
                                role="tab" aria-selected="true">
                                <i class="material-icons-two-tone">request_quote</i>
                                {{ __('Transactions History') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="profile-tab-2" data-bs-toggle="tab" href="#profile-2" role="tab"
                                aria-selected="true">
                                <i class="material-icons-two-tone me-2">description</i>
                                {{ __('Packages') }}
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane show active" id="profile-1" role="tabpanel" aria-labelledby="profile-tab-1">
                            <div class="row">
                                <div class="col-lg-4 col-xxl-3">
                                    <div class="card border">
                                        <div class="card-header">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    {!! userAvatarHtml($user, 'gm-avatar-md') !!}
                                                </div>
                                                <div class="flex-grow-1 mx-3">
                                                    <h5 class="mb-1">
                                                        {{ $user->name }}
                                                        @if ($user->type === 'owner')
                                                            <span class="badge bg-light-primary text-primary ms-1" style="font-size:11px;">#GYM-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                        @endif
                                                    </h5>
                                                    <h6 class="text-muted mb-0">{!! $user->SubscriptionLeftDay() !!}</h6>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <div class="badge bg-primary rounded-pill text-base">
                                                        {{ $user->type }}</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body px-2 pb-0">
                                            <div class="list-group list-group-flush">
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">email</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Email') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ $user->email }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">phonelink_ring</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Phone') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ $user->phone_number }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">pin_drop</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Package') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ !empty($user->subscriptions) ? $user->subscriptions->title : '' }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-8 col-xxl-9">
                                    <div class="card border">
                                        <div class="card-header">
                                            <h5>{{ __('Transactions History') }}</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="dt-responsive table-responsive">
                                                <table class="table table-hover advance-datatable">
                                                    <thead>
                                                        <tr>
                                                            <th>{{ __('User') }}</th>
                                                            <th>{{ __('Date') }}</th>
                                                            <th>{{ __('Subscription') }}</th>
                                                            <th>{{ __('Amount') }}</th>
                                                            <th>{{ __('Payment Type') }}</th>
                                                            <th>{{ __('Payment Status') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($transactions as $transaction)
                                                            <tr>
                                                                <td>{{ !empty($transaction->users) ? $transaction->users->name : '' }}
                                                                </td>
                                                                <td>{{ dateFormat($transaction->created_at) }}</td>
                                                                <td>{{ !empty($transaction->subscriptions) ? $transaction->subscriptions->title : '-' }}
                                                                </td>
                                                                <td>{{ $settings['CURRENCY_SYMBOL'] . $transaction->amount }}
                                                                </td>
                                                                <td>{{ $transaction->payment_type }}</td>
                                                                <td>
                                                                    @if ($transaction->payment_status == 'Pending')
                                                                        <span
                                                                            class="d-inline badge text-bg-warning">{{ $transaction->payment_status }}</span>
                                                                    @elseif($transaction->payment_status == 'succeeded' || $transaction->payment_status == 'Success')
                                                                        <span
                                                                            class="d-inline badge text-bg-success">{{ $transaction->payment_status }}</span>
                                                                    @else
                                                                        <span
                                                                            class="d-inline badge text-bg-danger">{{ $transaction->payment_status }}</span>
                                                                    @endif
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
                        </div>
                        <div class="tab-pane" id="profile-2" role="tabpanel" aria-labelledby="profile-tab-2">
                            <div class="row">
                                <div class="col-lg-4 col-xxl-3">
                                    <div class="card border">
                                        <div class="card-header">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    {!! userAvatarHtml($user, 'gm-avatar-md') !!}
                                                </div>
                                                <div class="flex-grow-1 mx-3">
                                                    <h5 class="mb-1">
                                                        {{ $user->name }}
                                                        @if ($user->type === 'owner')
                                                            <span class="badge bg-light-primary text-primary ms-1" style="font-size:11px;">#GYM-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                        @endif
                                                    </h5>
                                                    <h6 class="text-muted mb-0">{!! $user->SubscriptionLeftDay() !!}</h6>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <div class="badge bg-primary rounded-pill text-base">
                                                        {{ $user->type }}</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body px-2 pb-0">
                                            <div class="list-group list-group-flush">
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">email</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Email') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ $user->email }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">phonelink_ring</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Phone') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ $user->phone_number }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                                <a href="#" class="list-group-item list-group-item-action">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="material-icons-two-tone f-20">pin_drop</i>
                                                        </div>
                                                        <div class="flex-grow-1 mx-3">
                                                            <h5 class="m-0">{{ __('Package') }}</h5>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <small>{{ !empty($user->subscriptions) ? $user->subscriptions->title : '' }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-8 col-xxl-9">
                                    <div class="card border">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-sm-5">
                                                    <img src="../assets/images/admin/img-bulb.svg" alt="images"
                                                        class="img-fluid" />
                                                    @foreach ($subscriptions as $subscription_key => $subscription)
                                                        {{-- <ul class="d-flex flex-column gap-2 mt-3"> --}}
                                                        <ul class="gap-2 mt-3 plan_change_info customCheckdef{{ $subscription_key }}"
                                                            style="display:{{ $subscription->id == $user->subscription ? 'block' : 'none' }}">
                                                            <li>{{ __('User Limit:') }} {{ \App\Models\Subscription::formatLimit($subscription->user_limit) }}</li>
                                                            <li>{{ __('Coach Limit:') }} {{ \App\Models\Subscription::formatLimit($subscription->trainer_limit) }}</li>
                                                            <li>{{ __('Member Limit:') }} {{ \App\Models\Subscription::formatLimit($subscription->trainee_limit) }}</li>
                                                            <li>{{ __('Outlet Limit:') }} {{ \App\Models\Subscription::formatLimit($subscription->outlet_limit ?? 0) }}</li>
                                                            @if ((int) ($subscription->trial_days ?? 0) > 0)
                                                                <li>{{ __('Trial Period:') }} {{ (int) $subscription->trial_days }} {{ __('Days') }}</li>
                                                            @endif
                                                            @if ($subscription->enabled_logged_history)
                                                                <li>{{ __('Enabled') }} {{ __('Logged History') }}</li>
                                                            @else
                                                                <li>{{ __('Disable') }} {{ __('Logged History') }}</li>
                                                            @endif
                                                        </ul>
                                                    @endforeach
                                                </div>
                                                <div class="col-sm-7">
                                                    <div class="d-flex flex-column gap-3">
                                                        @foreach ($subscriptions as $sitem_key => $item)
                                                            @php
                                                                $isCurrent = (int) $item->id === (int) $user->subscription;
                                                                $userSubStatus = $user->subscriptionStatus();
                                                            @endphp
                                                            <div class="p-3 rounded border d-flex flex-wrap align-items-center justify-content-between gap-2"
                                                                style="border-color: {{ $isCurrent ? 'var(--gm-primary, #F7AC2B)' : 'var(--gm-border, #32353E)' }} !important; background: {{ $isCurrent ? 'rgba(247,172,43,0.08)' : 'var(--gm-surface-elevated, #282A30)' }};">
                                                                <div>
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <span class="h5 mb-0 text-white">{{ $item->title }}</span>
                                                                        @if ($isCurrent)
                                                                            <span class="badge {{ $userSubStatus['is_expired'] ? 'text-bg-danger' : 'text-bg-success' }}">
                                                                                {{ $userSubStatus['is_expired'] ? __('Expired') : __('Current Plan') }}
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="small text-muted mt-1">
                                                                        {{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }}{{ $item->package_amount }} / {{ $item->interval }}
                                                                        @if ((int) ($item->trial_days ?? 0) > 0)
                                                                            &middot; {{ (int) $item->trial_days }}d {{ __('Trial') }}
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div>
                                                                    <form method="POST"
                                                                        action="{{ route('subscription.manual_assign_package', [\Illuminate\Support\Facades\Crypt::encrypt($item->id), $user->id]) }}"
                                                                        onsubmit="return confirm('{{ __('Activate') }} {{ addslashes($item->title) }} {{ __('for') }} {{ addslashes($user->name) }}?');">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn-sm {{ $isCurrent ? 'btn-outline-primary' : 'btn-primary' }}">
                                                                            {{ $isCurrent ? __('Renew / Re-Enable') : __('Activate Plan') }}
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
