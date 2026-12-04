@extends('layouts.app')
@section('page-title')
    {{ __('Coaches') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Coaches') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('Coaches & Trainers') }}</h5>
                            <small class="text-muted">{{ __('Manage fitness coaches, specialisations, class schedules, and member assignments.') }}</small>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            @if (Gate::check('create attendance'))
                                <a href="{{ route('qr.attendance.scan') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-scan align-text-bottom"></i> {{ __('Scan QR') }}
                                </a>
                            @endif
                            @if (Gate::check('create trainer') || Gate::check('create user'))
                                <a href="{{ route('trainers.create') }}" class="btn btn-primary">
                                    <i class="ti ti-user-plus align-text-bottom"></i> {{ __('Add Coach') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if ($trainers->isEmpty())
                        <div class="text-center py-5 px-3">
                            <div class="mb-3">
                                <span class="avtar avtar-lg bg-light-primary text-primary rounded-circle">
                                    <i class="ti ti-barbell fs-2"></i>
                                </span>
                            </div>
                            <h5 class="mb-1">{{ __("Your gym doesn't have any coaches yet") }}</h5>
                            <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
                                {{ __('Add your first coach to assign them to group classes, personal training members, and workout plans.') }}
                            </p>
                            @if (Gate::check('create trainer') || Gate::check('create user'))
                                <a href="{{ route('trainers.create') }}" class="btn btn-primary">
                                    <i class="ti ti-user-plus me-1"></i> {{ __('Add First Coach') }}
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover advance-datatable">
                                <thead>
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Coach') }}</th>
                                        <th>{{ __('Email') }}</th>
                                        <th>{{ __('Phone') }}</th>
                                        <th>{{ __('Specialisation') }}</th>
                                        <th>{{ __('Assigned Classes') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($trainers as $trainer)
                                        @php
                                            $detail = $trainer->trainerDetail;
                                            $encId = \Illuminate\Support\Facades\Crypt::encrypt($trainer->id);
                                            $assignedClasses = collect($trainer->classAssign())->filter();
                                        @endphp
                                        <tr>
                                            <td>{{ $detail ? trainerPrefix() . $detail->trainer_id : '#' . $trainer->id }}</td>
                                            <td class="table-user">
                                                <img src="{{ !empty($trainer->profile) ? asset(Storage::url('upload/profile/' . $trainer->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
                                                    alt="" class="mr-2 avatar-sm rounded-circle user-avatar">
                                                <a href="{{ route('trainers.show', $encId) }}" class="text-body font-weight-semibold">
                                                    {{ $trainer->name }}
                                                </a>
                                            </td>
                                            <td>{{ $trainer->email }}</td>
                                            <td>{{ !empty($trainer->phone_number) ? $trainer->phone_number : '-' }}</td>
                                            <td>{{ ($detail && !empty($detail->qualification)) ? $detail->qualification : '-' }}</td>
                                            <td>
                                                @if ($assignedClasses->isNotEmpty())
                                                    {{ $assignedClasses->implode(', ') }}
                                                @else
                                                    <span class="text-muted">{{ __('Unassigned') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($detail && $detail->status == 1)
                                                    <span class="badge text-bg-success">{{ __('Active') }}</span>
                                                @else
                                                    <span class="badge text-bg-danger">{{ __('Inactive') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['trainers.destroy', encrypt($trainer->id)]]) !!}
                                                    @if (Gate::check('manage attendance'))
                                                        <a class="btn btn-icon avtar-xs btn-link-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('QR admission code') }}"
                                                            href="{{ route('qr.attendance.download', $trainer->id) }}">
                                                            <i class="ti ti-qrcode"></i>
                                                        </a>
                                                    @endif
                                                    @can('show trainer')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Coach Workspace') }}"
                                                            href="{{ route('trainers.show', $encId) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit trainer')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('trainers.edit', encrypt($trainer->id)) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete trainer')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}"
                                                            href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
