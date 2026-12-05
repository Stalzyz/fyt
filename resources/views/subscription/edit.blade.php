{{ Form::model($subscription, ['route' => ['subscriptions.update', $subscription->id], 'method' => 'PUT']) }}
<div class="modal-body">
    <div class="row g-3">
        <div class="form-group col-md-12">
            {{ Form::label('title', __('Package Title'), ['class' => 'form-label']) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('Enter subscription title'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('interval', __('Billing Interval'), ['class' => 'form-label']) }}
            {!! Form::select('interval', $intervals, null, ['class' => 'form-control select2', 'required' => 'required']) !!}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('package_amount', __('Package Amount'), ['class' => 'form-label']) }}
            {{ Form::number('package_amount', null, ['class' => 'form-control', 'placeholder' => __('0 for free / trial'), 'step' => '0.01', 'min' => '0', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('trial_days', __('Trial Period (Days)'), ['class' => 'form-label']) }}
            {{ Form::number('trial_days', $subscription->trial_days ?? 0, ['class' => 'form-control', 'placeholder' => __('0 = No trial'), 'min' => '0', 'max' => '365']) }}
            <small class="text-muted">{{ __('Enter 0 for no trial, or e.g. 7, 14, 30 days.') }}</small>
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('outlet_limit', __('Outlet / Branch Limit'), ['class' => 'form-label']) }}
            {{ Form::number('outlet_limit', $subscription->outlet_limit ?? 0, ['class' => 'form-control', 'placeholder' => __('0 = Unlimited'), 'min' => '0']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('user_limit', __('Staff / User Limit'), ['class' => 'form-label']) }}
            {{ Form::number('user_limit', null, ['class' => 'form-control', 'placeholder' => __('0 = Unlimited'), 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('trainer_limit', __('Coach Limit'), ['class' => 'form-label']) }}
            {{ Form::number('trainer_limit', null, ['class' => 'form-control', 'placeholder' => __('0 = Unlimited'), 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('trainee_limit', __('Member Limit'), ['class' => 'form-label']) }}
            {{ Form::number('trainee_limit', null, ['class' => 'form-control', 'placeholder' => __('0 = Unlimited'), 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>

        <div class="col-12">
            <hr class="my-1">
        </div>
        <div class="col-md-4">
            <div class="form-check form-switch custom-switch-v1">
                <input type="checkbox" class="form-check-input" name="enabled_logged_history" id="enabled_logged_history" {{ $subscription->enabled_logged_history == 1 ? 'checked' : '' }}>
                {{ Form::label('enabled_logged_history', __('Logged History'), ['class' => 'form-check-label']) }}
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-check form-switch custom-switch-v1">
                <input type="checkbox" class="form-check-input" name="enabled_whitelabel" id="enabled_whitelabel" {{ ($subscription->enabled_whitelabel ?? 1) == 1 ? 'checked' : '' }}>
                {{ Form::label('enabled_whitelabel', __('White-Label Portal'), ['class' => 'form-check-label']) }}
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-check form-switch custom-switch-v1">
                <input type="checkbox" class="form-check-input" name="enabled_automation" id="enabled_automation" {{ ($subscription->enabled_automation ?? 1) == 1 ? 'checked' : '' }}>
                {{ Form::label('enabled_automation', __('CRM & Automation'), ['class' => 'form-check-label']) }}
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update Package'), ['class' => 'btn btn-primary']) }}
</div>
{{ Form::close() }}
