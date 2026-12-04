{{ Form::open(['url' => 'membership', 'method' => 'post']) }}
<div class="modal-body wrapper">
    <div class="row g-3">
        <div class="form-group col-md-12">
            {{ Form::label('title', __('Plan Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('e.g. Monthly All-Access'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('package', __('Billing Duration') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {!! Form::select('package', $package, null, ['class' => 'form-control select2', 'required' => 'required']) !!}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('amount', __('Price / Amount') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::number('amount', null, ['class' => 'form-control', 'placeholder' => __('Enter amount'), 'min' => 0, 'step' => '0.01', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('classes_id', __('Included Classes (Optional)'), ['class' => 'form-label']) }}
            {!! Form::select('classes_id[]', $classes, null, ['class' => 'form-control select2', 'multiple' => 'multiple', 'data-placeholder' => __('Select Classes')]) !!}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('notes', __('Plan Notes / Perks'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('e.g. Unlimited gym floor + group classes')]) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Create Plan'), ['class' => 'btn btn-primary ml-10']) }}
</div>
{{ Form::close() }}
