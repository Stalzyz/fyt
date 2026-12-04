@extends('layouts.app')
@section('page-title')
    {{ __('Enquiries & Leads') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Enquiries & Leads') }}</li>
@endsection

@push('script-page')
    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-convert-contact]');
            if (!btn) return;
            e.preventDefault();
            const form = document.getElementById('convertEnquiryForm');
            const nameEl = document.getElementById('convertLeadName');
            const emailInput = document.getElementById('convertLeadEmail');
            if (form) form.action = btn.getAttribute('data-action-url');
            if (nameEl) nameEl.textContent = btn.getAttribute('data-lead-name') || '';
            if (emailInput) emailInput.value = btn.getAttribute('data-lead-email') || '';
            const modalEl = document.getElementById('convertEnquiryModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('Enquiries & Sales Pipeline') }}</h5>
                            <small class="text-muted">{{ __('Capture walk-ins, schedule trial workouts, track follow-ups, and convert leads into members in one click.') }}</small>
                        </div>
                        @if (Gate::check('create contact'))
                            <div class="col-auto">
                                <a href="#" class="btn btn-primary customModal" data-size="md"
                                    data-url="{{ route('contact.create') }}" data-title="{{ __('Log New Enquiry') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Log Enquiry') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card-body">
                    @if ($contacts->isEmpty())
                        <div class="text-center py-5 px-3">
                            <div class="mb-3">
                                <span class="avtar avtar-lg bg-light-primary text-primary rounded-circle">
                                    <i class="ti ti-user-search fs-2"></i>
                                </span>
                            </div>
                            <h5 class="mb-1">{{ __('No enquiries logged yet') }}</h5>
                            <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
                                {{ __('Log walk-in visitors, phone calls, and trial requests here. When they join, convert them directly into an active gym member while preserving enquiry history.') }}
                            </p>
                            @if (Gate::check('create contact'))
                                <a href="#" class="btn btn-primary customModal" data-size="md"
                                    data-url="{{ route('contact.create') }}" data-title="{{ __('Log New Enquiry') }}">
                                    <i class="ti ti-plus me-1"></i> {{ __('Log First Enquiry') }}
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($contacts as $contact)
                                @php
                                    $statusKey = $contact->status ?: 'new';
                                    $statusLabel = \App\Models\Contact::$statuses[$statusKey] ?? ucfirst($statusKey);
                                    $badgeMap = [
                                        'new' => 'info',
                                        'follow_up' => 'primary',
                                        'trial_booked' => 'warning',
                                        'converted' => 'success',
                                        'lost' => 'secondary',
                                    ];
                                    $badgeClass = $badgeMap[$statusKey] ?? 'secondary';
                                @endphp
                                <div class="col-xxl-4 col-xl-4 col-md-6">
                                    <div class="card border h-100 mb-0">
                                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="badge text-bg-{{ $badgeClass }}">{{ $statusLabel }}</span>
                                                    @if (Gate::check('edit contact') || Gate::check('delete contact'))
                                                        <div class="dropdown">
                                                            <a class="dropdown-toggle text-muted arrow-none" href="#"
                                                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                                <i class="ti ti-dots f-18"></i>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-end">
                                                                @if (Gate::check('edit contact'))
                                                                    <a class="dropdown-item customModal" href="#"
                                                                        data-url="{{ route('contact.edit', encrypt($contact->id)) }}"
                                                                        data-title="{{ __('Update Enquiry') }}">
                                                                        <i class="ti ti-edit me-1"></i> {{ __('Edit / Follow-up') }}
                                                                    </a>
                                                                @endif
                                                                @if (Gate::check('delete contact'))
                                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['contact.destroy', $contact->id], 'id' => 'contact-del-' . $contact->id]) !!}
                                                                    <a href="#" class="dropdown-item text-danger confirm_dialog">
                                                                        <i class="ti ti-trash me-1"></i> {{ __('Delete') }}
                                                                    </a>
                                                                    {!! Form::close() !!}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>

                                                <h5 class="mb-1 text-truncate">{{ $contact->name }}</h5>
                                                <p class="text-muted small mb-3 text-truncate">
                                                    {{ $contact->email ?: __('No email recorded') }}
                                                    @if ($contact->contact_number)
                                                        • {{ $contact->contact_number }}
                                                    @endif
                                                </p>

                                                <div class="row g-2 small mb-3">
                                                    <div class="col-6">
                                                        <span class="text-muted d-block">{{ __('Source') }}</span>
                                                        <strong>{{ $contact->source ?: __('Walk-in') }}</strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <span class="text-muted d-block">{{ __('Interest') }}</span>
                                                        <strong class="text-truncate d-block">{{ $contact->subject ?: '-' }}</strong>
                                                    </div>
                                                    @if ($contact->follow_up_date)
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">{{ __('Follow-up') }}</span>
                                                            <strong>{{ dateFormat($contact->follow_up_date) }}</strong>
                                                        </div>
                                                    @endif
                                                    @if ($contact->trial_date)
                                                        <div class="col-6">
                                                            <span class="text-muted d-block">{{ __('Trial Date') }}</span>
                                                            <strong>{{ dateFormat($contact->trial_date) }}</strong>
                                                        </div>
                                                    @endif
                                                </div>

                                                @if (!empty($contact->message))
                                                    <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($contact->message, 110) }}</p>
                                                @endif
                                            </div>

                                            <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                                                <small class="text-muted">{{ dateFormat($contact->created_at) }}</small>
                                                @if ($statusKey === 'converted' && $contact->converted_user_id)
                                                    <a href="{{ route('trainees.show', \Illuminate\Support\Facades\Crypt::encrypt($contact->converted_user_id)) }}"
                                                        class="btn btn-xs btn-outline-success">
                                                        <i class="ti ti-user-check me-1"></i> {{ __('View Member') }}
                                                    </a>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-primary"
                                                        data-convert-contact="1"
                                                        data-action-url="{{ route('contact.convert', $contact->id) }}"
                                                        data-lead-name="{{ $contact->name }}"
                                                        data-lead-email="{{ $contact->email }}">
                                                        <i class="ti ti-arrow-right me-1"></i> {{ __('Convert to Member') }}
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Convert Enquiry to Member Modal --}}
    <div class="modal fade" id="convertEnquiryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <form id="convertEnquiryForm" method="POST" action="#">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Convert Enquiry to Member') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            {{ __('Converting') }} <strong id="convertLeadName"></strong> {{ __('creates a member profile and preserves this enquiry history.') }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Member Email Address') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="convertLeadEmail" class="form-control"
                                placeholder="member@example.com" required>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">{{ __('Enrol in Membership Plan (Optional)') }}</label>
                                <a href="#" class="small text-primary text-decoration-none"
                                    data-gm-quick-create="membership_plan" data-target-select="#convertPlanSelect">
                                    + {{ __('New Plan') }}
                                </a>
                            </div>
                            <select name="membership_plan" id="convertPlanSelect" class="form-select">
                                <option value="">{{ __('Skip — Register without plan first') }}</option>
                                @foreach ($memberships ?? [] as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->title }} — {{ priceFormat($plan->amount) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Start Date') }}</label>
                            <input type="date" name="membership_start_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Create Member Account') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
