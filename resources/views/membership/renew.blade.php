{!! Form::open(['method' => 'post', 'route' => 'membership.renew.store']) !!}
<div class="modal-body">
    @if (!empty($trainee))
        <div class="p-2 mb-3 rounded border d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-semibold">{{ $trainee->name }}</div>
                <small class="text-muted">{{ $trainee->email }}</small>
            </div>
            @if (!empty($trainee->traineeDetail) && !empty($trainee->traineeDetail->membership))
                <span class="badge bg-secondary">{{ __('Current:') }} {{ $trainee->traineeDetail->membership->title }}</span>
            @else
                <span class="badge bg-info">{{ __('No Active Plan') }}</span>
            @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="form-group col-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('membership_plan', __('Membership Plan') . ' <span class="text-danger">*</span>', ['class' => 'form-label mb-0'], false) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="membership_plan" data-target-select="#renewPlanSelect">
                    + {{ __('Create New Plan') }}
                </a>
            </div>
            <select name="membership_plan" id="renewPlanSelect" class="form-select select2" required>
                <option value="">{{ __('Select Membership Plan') }}</option>
                @foreach ($membershipPlans ?? [] as $plan)
                    <option value="{{ $plan->id }}"
                        {{ (!empty($trainee->traineeDetail) && (int) $trainee->traineeDetail->membership_plan === (int) $plan->id) ? 'selected' : '' }}>
                        {{ $plan->title }} — {{ priceFormat($plan->amount) }} ({{ ucfirst(str_replace('_', ' ', $plan->package)) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group col-md-6">
            {{ Form::label('membership_start_date', __('Start Date') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::date('membership_start_date', date('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
        </div>

        <div class="form-group col-md-6">
            {{ Form::label('payment_status', __('Billing & Payment'), ['class' => 'form-label']) }}
            <select name="payment_status" class="form-select">
                <option value="unpaid">{{ __('Generate Unpaid Invoice') }}</option>
                <option value="paid">{{ __('Payment Received — Mark Paid') }}</option>
            </select>
        </div>

        {{ Form::hidden('trainee_id', $id) }}
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Confirm Enrolment'), ['class' => 'btn btn-primary']) }}
</div>
{!! Form::close() !!}
