{{ Form::model($contact, ['route' => ['contact.update', $contact->id], 'method' => 'PUT']) }}
<div class="modal-body">
    <div class="row g-3">
        <div class="form-group col-md-6">
            {{ Form::label('name', __('Prospect Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('contact_number', __('Phone / WhatsApp'), ['class' => 'form-label']) }}
            {{ Form::text('contact_number', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('email', __('Email Address'), ['class' => 'form-label']) }}
            {{ Form::email('email', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('source', __('Lead Source'), ['class' => 'form-label']) }}
            {{ Form::text('source', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('status', __('Stage'), ['class' => 'form-label']) }}
            {!! Form::select('status', $statuses ?? \App\Models\Contact::$statuses, $contact->status ?: 'new', ['class' => 'form-select']) !!}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('follow_up_date', __('Follow-up Date'), ['class' => 'form-label']) }}
            {{ Form::date('follow_up_date', $contact->follow_up_date ? \Carbon\Carbon::parse($contact->follow_up_date)->format('Y-m-d') : null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-4">
            {{ Form::label('trial_date', __('Trial Date'), ['class' => 'form-label']) }}
            {{ Form::date('trial_date', $contact->trial_date ? \Carbon\Carbon::parse($contact->trial_date)->format('Y-m-d') : null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('subject', __('Interested In'), ['class' => 'form-label']) }}
            {{ Form::text('subject', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('message', __('Notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('message', null, ['class' => 'form-control', 'rows' => 3]) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Update Enquiry'), ['class' => 'btn btn-primary']) }}
</div>
{{ Form::close() }}
