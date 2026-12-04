@extends('layouts.app')
@section('page-title')
    {{ __('Members') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Members') }}</a>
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
                            <h5 class="mb-0">{{ __('Members Directory') }}</h5>
                            <small class="text-muted">{{ __('Track active memberships, walk-in registrations, renewals, and attendance.') }}</small>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            @if (Gate::check('create attendance'))
                                <a href="{{ route('qr.attendance.scan') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-scan align-text-bottom"></i> {{ __('Scan QR') }}
                                </a>
                            @endif
                            @if (Gate::check('create trainee') || Gate::check('create user'))
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importMembersCsvModal">
                                    <i class="ti ti-upload align-text-bottom"></i> {{ __('Import CSV') }}
                                </button>
                                <a href="{{ route('trainees.create') }}" class="btn btn-primary">
                                    <i class="ti ti-user-plus align-text-bottom"></i> {{ __('Register Member') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card-body pt-0">
                    @if ($trainees->isEmpty())
                        <div class="text-center py-5 px-3">
                            <div class="mb-3">
                                <span class="avtar avtar-lg bg-light-primary text-primary rounded-circle">
                                    <i class="ti ti-users fs-2"></i>
                                </span>
                            </div>
                            <h5 class="mb-1">{{ __("Your gym doesn't have any members yet") }}</h5>
                            <p class="text-muted mb-4" style="max-width: 520px; margin: 0 auto;">
                                {{ __('Register your first member in seconds (even before choosing a membership plan) or bulk-import your existing member roster from a CSV spreadsheet.') }}
                            </p>
                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                @if (Gate::check('create trainee') || Gate::check('create user'))
                                    <a href="{{ route('trainees.create') }}" class="btn btn-primary">
                                        <i class="ti ti-user-plus me-1"></i> {{ __('Add First Member') }}
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importMembersCsvModal">
                                        <i class="ti ti-upload me-1"></i> {{ __('Import CSV Roster') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover advance-datatable">
                                <thead>
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Member') }}</th>
                                        <th>{{ __('Email') }}</th>
                                        <th>{{ __('Phone') }}</th>
                                        <th>{{ __('Plan') }}</th>
                                        <th>{{ __('Expiry') }}</th>
                                        <th>{{ __('Lifecycle Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($trainees as $trainee)
                                        @php
                                            $detail = $trainee->traineeDetail;
                                            $lifecycle = $detail ? $detail->lifecycleState() : ['key' => 'registered', 'label' => __('Registered (No Plan)'), 'badge' => 'info'];
                                            $encId = \Illuminate\Support\Facades\Crypt::encrypt($trainee->id);
                                        @endphp
                                        <tr>
                                            <td>{{ $detail ? traineePrefix() . $detail->trainee_id : '#' . $trainee->id }}</td>
                                            <td class="table-user">
                                                <img src="{{ !empty($trainee->profile) ? asset(Storage::url('upload/profile/' . $trainee->profile)) : asset(Storage::url('upload/profile/avatar.png')) }}"
                                                    alt="" class="mr-2 avatar-sm rounded-circle user-avatar">
                                                <a href="{{ route('trainees.show', $encId) }}" class="text-body font-weight-semibold">
                                                    {{ $trainee->name }}
                                                </a>
                                            </td>
                                            <td>{{ $trainee->email }}</td>
                                            <td>{{ !empty($trainee->phone_number) ? $trainee->phone_number : '-' }}</td>
                                            <td>
                                                @if ($detail && $detail->membership)
                                                    <span class="fw-medium">{{ $detail->membership->title }}</span>
                                                @else
                                                    <span class="text-muted">{{ __('No Plan Assigned') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($detail && $detail->membership)
                                                    {{ !empty($detail->membership_expiry_date) ? dateFormat($detail->membership_expiry_date) : __('Lifetime') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge text-bg-{{ $lifecycle['badge'] }}">{{ $lifecycle['label'] }}</span>
                                            </td>
                                            <td>
                                                <div class="cart-action d-flex align-items-center gap-1">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['trainees.destroy', encrypt($trainee->id)], 'class' => 'd-inline']) !!}
                                                    <a href="#" class="btn btn-sm btn-outline-primary customModal"
                                                        data-size="md"
                                                        data-url="{{ route('membership.renew', $trainee->id) }}"
                                                        data-title="{{ ($detail && $detail->membership) ? __('Renew / Change Membership') : __('Assign Membership Plan') }}">
                                                        {{ ($detail && $detail->membership) ? __('Renew') : __('Enrol') }}
                                                    </a>
                                                    @if (Gate::check('manage attendance'))
                                                        <a class="btn btn-icon avtar-xs btn-link-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('QR admission code') }}"
                                                            href="{{ route('qr.attendance.download', $trainee->id) }}">
                                                            <i class="ti ti-qrcode"></i>
                                                        </a>
                                                    @endif
                                                    @can('show trainee')
                                                        <a class="btn btn-icon avtar-xs btn-link-warning"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Member Workspace') }}"
                                                            href="{{ route('trainees.show', $encId) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit trainee')
                                                        <a class="btn btn-icon avtar-xs btn-link-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('trainees.edit', encrypt($trainee->id)) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete trainee')
                                                        <a class="btn btn-icon avtar-xs btn-link-danger confirm_dialog"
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

    {{-- CSV Bulk Member Import Modal --}}
    <div class="modal fade" id="importMembersCsvModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <form action="{{ route('trainees.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Import Members via CSV') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            {{ __('Upload a CSV spreadsheet with at least "name" and "email" columns. Optional columns: "phone" (or "phone_number") and "gender". Duplicate emails are safely skipped.') }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('CSV File') }} <span class="text-danger">*</span></label>
                            <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">{{ __('Default Membership Plan (Optional)') }}</label>
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="membership_plan" data-target-select="#csvPlanSelect">
                                    + {{ __('New Plan') }}
                                </a>
                            </div>
                            <select name="membership_plan" id="csvPlanSelect" class="form-select">
                                <option value="">{{ __('Skip — Import as Registered (Enrol later)') }}</option>
                                @foreach ($memberships ?? [] as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->title }} ({{ priceFormat($plan->amount) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">{{ __('Assign Outlet (Optional)') }}</label>
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="outlet" data-target-select="#csvOutletSelect">
                                    + {{ __('Add Outlet') }}
                                </a>
                            </div>
                            <select name="outlet_id" id="csvOutletSelect" class="form-select">
                                <option value="">{{ __('Default / Primary Location') }}</option>
                                @foreach ($outlets ?? [] as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Import Members') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
