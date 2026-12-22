{{ Form::open(['url' => 'subscriptions']) }}
<div class="modal-body">
    <div class="row g-3">
        <div class="form-group col-md-8">
            {{ Form::label('title', __('Package Title'), ['class' => 'form-label']) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('e.g. Starter Monthly, Pro Yearly, Lifetime'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-4 d-flex align-items-end">
            <div class="form-check form-switch custom-switch-v1 mb-2">
                <input type="hidden" name="is_public" value="0">
                <input type="checkbox" class="form-check-input" name="is_public" id="is_public" value="1" checked>
                {{ Form::label('is_public', __('Public on Pricing'), ['class' => 'form-check-label']) }}
            </div>
        </div>

        <div class="form-group col-md-4">
            {{ Form::label('interval', __('Billing Interval'), ['class' => 'form-label']) }}
            {!! Form::select('interval', $intervals, 'Monthly', ['class' => 'form-control select2', 'required' => 'required']) !!}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('package_amount', __('Package Amount'), ['class' => 'form-label']) }}
            {{ Form::number('package_amount', 0, ['class' => 'form-control', 'placeholder' => __('0 for free / trial'), 'step' => '0.01', 'min' => '0', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('trial_days', __('Trial Period (Days)'), ['class' => 'form-label']) }}
            {{ Form::number('trial_days', 0, ['class' => 'form-control', 'placeholder' => __('0 = No trial'), 'min' => '0', 'max' => '365']) }}
        </div>

        <div class="form-group col-6 col-md-4">
            {{ Form::label('trainee_limit', __('Member Limit'), ['class' => 'form-label']) }}
            {{ Form::number('trainee_limit', 0, ['class' => 'form-control', 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-6 col-md-4">
            {{ Form::label('trainer_limit', __('Coach Limit'), ['class' => 'form-label']) }}
            {{ Form::number('trainer_limit', 0, ['class' => 'form-control', 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-6 col-md-4">
            {{ Form::label('user_limit', __('Staff Limit'), ['class' => 'form-label']) }}
            {{ Form::number('user_limit', 0, ['class' => 'form-control', 'min' => '0', 'required' => 'required']) }}
            <small class="text-muted">{{ __('0 = Unlimited') }}</small>
        </div>
        <div class="form-group col-6 col-md-6">
            {{ Form::label('outlet_limit', __('Branch / Outlet Limit'), ['class' => 'form-label']) }}
            {{ Form::number('outlet_limit', 0, ['class' => 'form-control', 'min' => '0']) }}
            <small class="text-muted">{{ __('0 = Unlimited (locked to 1 if Multi-Gym is OFF)') }}</small>
        </div>
        <div class="form-group col-6 col-md-6">
            {{ Form::label('biometric_device_limit', __('Biometric Doors Limit'), ['class' => 'form-label']) }}
            {{ Form::number('biometric_device_limit', 0, ['class' => 'form-control', 'min' => '0']) }}
            <small class="text-muted">{{ __('0 = Unlimited eSSL doors') }}</small>
        </div>

        <div class="col-12">
            <hr class="my-1">
            <h6 class="mb-2 mt-2">{{ __('Module & Feature Controls (Active / Inactive)') }}</h6>
        </div>

        @php
            $groupedFeatures = collect(\App\Models\Subscription::featureCatalog())->groupBy('group', true);
        @endphp
        @foreach ($groupedFeatures as $groupName => $items)
            <div class="col-12">
                <div class="small fw-semibold text-uppercase text-muted mb-1">{{ __($groupName) }}</div>
                <div class="row g-2 p-2 rounded border" style="background:rgba(255,255,255,0.02);">
                    @foreach ($items as $key => $meta)
                        <div class="col-md-6">
                            <div class="form-check form-switch custom-switch-v1">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <input type="checkbox" class="form-check-input" name="{{ $key }}" id="create_{{ $key }}" value="1" checked>
                                <label class="form-check-label small" for="create_{{ $key }}">{{ __($meta['label']) }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create Package'), ['class' => 'btn btn-primary']) }}
</div>
{{ Form::close() }}
