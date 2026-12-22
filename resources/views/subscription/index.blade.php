@extends('layouts.app')
@section('page-title')
    {{ __('Packages') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Packages') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">

            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Pricing Packages List') }}</h5>
                        </div>
                        @if (\Auth::user()->type == 'super admin' && Gate::check('create pricing packages'))
                            <div class="col-auto">
                                <a href="#" class="btn btn-primary customModal" data-size="lg"
                                    data-url="{{ route('subscriptions.create') }}" data-title="{{ __('Create Subscription Plan') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Add Package') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="table-responsive">
                    <div class="price-card2">
                        @php
                            $featureCatalog = \App\Models\Subscription::featureCatalog();
                            $limitRows = [
                                'trial' => __('Trial Period'),
                                'user_limit' => __('User Limit'),
                                'trainer_limit' => __('Coach Limit'),
                                'trainee_limit' => __('Member Limit'),
                                'outlet_limit' => __('Branch / Outlet Limit'),
                                'biometric_device_limit' => __('Biometric Doors Limit'),
                            ];
                        @endphp
                        <table class="table table-striped m-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Features') }}</th>
                                    @foreach ($subscriptions as $subscription)
                                        <th>
                                            <div class="card-body border-start text-center py-4">
                                                <h3 class="text-primary mb-1">
                                                    <b>{{ $subscription->title }}</b>
                                                    @if (\Auth::user()->type === 'super admin' && ! ($subscription->is_public ?? true))
                                                        <span class="badge bg-light-warning text-warning ms-1" style="font-size:11px;">{{ __('Private') }}</span>
                                                    @endif
                                                </h3>
                                                <h3 class="text-muted mb-0 mt-3">
                                                    <b>
                                                        <sup>{{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }}</sup>
                                                        {{ $subscription->package_amount }}
                                                        <span>/{{ $subscription->interval }}</span>
                                                    </b>
                                                </h3>
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($limitRows as $limitKey => $limitLabel)
                                    <tr>
                                        <td>{{ $limitLabel }}</td>
                                        @foreach ($subscriptions as $subscription)
                                            <td class="text-center">
                                                @if ($limitKey === 'trial')
                                                    @if ((int) ($subscription->trial_days ?? 0) > 0)
                                                        <span class="badge text-bg-warning">{{ (int) $subscription->trial_days }} {{ __('Days') }}</span>
                                                    @elseif ($subscription->interval === 'Trial')
                                                        <span class="badge text-bg-warning">14 {{ __('Days') }}</span>
                                                    @else
                                                        <span class="text-muted">{{ __('None') }}</span>
                                                    @endif
                                                @elseif ($limitKey === 'outlet_limit' && ! ($subscription->enabled_multi_gym ?? true))
                                                    <span class="text-muted">1 ({{ __('Single Gym') }})</span>
                                                @else
                                                    {{ \App\Models\Subscription::formatLimit($subscription->{$limitKey} ?? 0) }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach

                                @foreach ($featureCatalog as $fKey => $fMeta)
                                    <tr>
                                        <td>{{ __($fMeta['label']) }}</td>
                                        @foreach ($subscriptions as $subscription)
                                            <td class="text-center">
                                                @if (($subscription->{$fKey} ?? true))
                                                    <div class="bg-success text-white avtar avtar-xs icon">
                                                        <i class="ti ti-check f-20"></i>
                                                    </div>
                                                @else
                                                    <div class="bg-danger text-white avtar avtar-xs icon">
                                                        <i class="ti ti-x f-20"></i>
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach

                                <tr>
                                    <td>{{ __('Coupon Applicable') }}</td>
                                    @foreach ($subscriptions as $subscription)
                                        <td class="text-center">
                                            @if ($subscription->couponCheck() > 0)
                                                <div class="bg-success text-white avtar avtar-xs icon">
                                                    <i class="ti ti-check f-20"></i>
                                                </div>
                                            @else
                                                <div class="bg-danger text-white avtar avtar-xs icon">
                                                    <i class="ti ti-x f-20"></i>
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>

                            </tbody>
                            <tfoot>
                                @php
                                    $ownerAccess = \Auth::user()->type !== 'super admin'
                                        ? \Auth::user()->subscriptionAccessState()
                                        : ['is_expired' => false, 'state' => 'active'];
                                @endphp
                                <tr>
                                    <td></td>
                                    @foreach ($subscriptions as $subscription)
                                        <td class="text-center">
                                            @if (\Auth::user()->type != 'super admin' && \Auth::user()->subscription == $subscription->id && !($ownerAccess['is_expired'] ?? false))
                                                <span class="badge text-bg-success">{{ __('Active') }}</span>
                                                <br>
                                                <span>{{ \Auth::user()->subscription_expire_date ? dateFormat(\Auth::user()->subscription_expire_date) : __('Unlimited') }}</span>
                                                {{ __('Expiry Date') }}
                                            @else
                                                @if (\Auth::user()->type == 'owner')
                                                <div class="border-start py-4 py-md-5">
                                                    @if (\Auth::user()->subscription == $subscription->id && ($ownerAccess['is_expired'] ?? false))
                                                        <div class="mb-2"><span class="badge text-bg-danger">{{ __('Expired') }}</span></div>
                                                    @endif
                                                    <a href="{{ route('subscriptions.show', \Illuminate\Support\Facades\Crypt::encrypt($subscription->id)) }}"
                                                        class="btn btn-outline-primary bg-light text-primary">
                                                        {{ \Auth::user()->subscription == $subscription->id ? __('Renew Now') : __('Purchase Now') }}
                                                    </a>
                                                </div>
                                                @endif
                                            @endif

                                    @can('edit pricing packages')
                                        <a class="btn btn-icon btn-link-secondary customModal" data-size="lg" data-bs-toggle="tooltip"
                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                            data-url="{{ route('subscriptions.edit', encrypt($subscription->id)) }}"
                                            data-title="{{ __('Edit Package') }}"> <i data-feather="edit"></i></a>
                                    @endcan
                                    @if ($subscription->id != 1)
                                        @can('delete pricing packages')
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['subscriptions.destroy', encrypt($subscription->id)], 'class' => 'd-inline']) !!}
                                                <a class="btn btn-icon btn-link-danger confirm_dialog" data-bs-toggle="tooltip"
                                                    data-bs-original-title="{{ __('Delete') }}" href="#"> <i
                                                        data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                        @endcan
                                    @endif

                                    </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
