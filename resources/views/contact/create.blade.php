{{ Form::open(['url' => 'contact', 'method' => 'post']) }}
<div class="modal-body">
    <div class="row g-3">
        <div class="form-group col-md-6">
            {{ Form::label('name', __('Prospect Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('e.g. Neha Kapoor'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('contact_number', __('Phone / WhatsApp'), ['class' => 'form-label']) }}
            {{ Form::text('contact_number', null, ['class' => 'form-control', 'placeholder' => __('Mobile number')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('email', __('Email Address'), ['class' => 'form-label']) }}
            {{ Form::email('email', null, ['class' => 'form-control', 'placeholder' => __('prospect@example.com')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('source', __('Lead Source'), ['class' => 'form-label']) }}
            <select name="source" class="form-select">
                <option value="Walk-in">{{ __('Walk-in') }}</option>
                <option value="Phone / WhatsApp">{{ __('Phone / WhatsApp') }}</option>
                <option value="Instagram / Social">{{ __('Instagram / Social') }}</option>
                <option value="Website">{{ __('Website') }}</option>
                <option value="Member Referral">{{ __('Member Referral') }}</option>
            </select>
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('status', __('Stage'), ['class' => 'form-label']) }}
            {!! Form::select('status', $statuses ?? \App\Models\Contact::$statuses, 'new', ['class' => 'form-select']) !!}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('follow_up_date', __('Follow-up Date'), ['class' => 'form-label']) }}
            {{ Form::date('follow_up_date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('trial_date', __('Trial Date'), ['class' => 'form-label']) }}
            {{ Form::date('trial_date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('subject', __('Interested In'), ['class' => 'form-label']) }}
            {{ Form::text('subject', null, ['class' => 'form-control', 'placeholder' => __('e.g. Annual Gym Access, Personal Training, Morning Yoga')]) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('message', __('Enquiry Notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('message', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Goals, preferred timing, budget notes...')]) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Save Enquiry'), ['class' => 'btn btn-primary']) }}
</div>
{{ Form::close() }}
