{{ Form::open(['url' => 'classes', 'method' => 'post']) }}
<div class="modal-body wrapper">
    <div class="row g-3">
        <div class="form-group col-md-6">
            {{ Form::label('title', __('Class Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('e.g. Morning Strength & Conditioning'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('capacity', __('Capacity (Max Spots)'), ['class' => 'form-label']) }}
            {{ Form::number('capacity', 20, ['class' => 'form-control', 'min' => 1, 'placeholder' => __('Unlimited if blank')]) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('fees', __('Extra Class Fee'), ['class' => 'form-label']) }}
            {{ Form::number('fees', 0, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>

        <div class="form-group col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('category_id', __('Category'), ['class' => 'form-label mb-0']) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="category" data-target-select="#classCategorySelect">
                    + {{ __('Add') }}
                </a>
            </div>
            {!! Form::select('category_id', $categories ?? [], null, ['class' => 'form-control select2', 'id' => 'classCategorySelect']) !!}
        </div>

        <div class="form-group col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('outlet_id', __('Outlet / Room'), ['class' => 'form-label mb-0']) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="outlet" data-target-select="#classOutletSelect">
                    + {{ __('Add') }}
                </a>
            </div>
            {!! Form::select('outlet_id', $outlets ?? [], null, ['class' => 'form-control select2', 'id' => 'classOutletSelect']) !!}
        </div>

        <div class="form-group col-md-4">
            {{ Form::label('status', __('Publishing Status'), ['class' => 'form-label']) }}
            <select name="status" class="form-select">
                <option value="active">{{ __('Active (Open for Booking)') }}</option>
                <option value="draft">{{ __('Draft (Configure Later)') }}</option>
            </select>
        </div>

        <div class="form-group col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('trainer', __('Assign Coach(es)'), ['class' => 'form-label mb-0']) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="coach" data-target-select="#classCoachSelect">
                    + {{ __('Create Coach Inline') }}
                </a>
            </div>
            {!! Form::select('trainer[]', $trainer, null, [
                'class' => 'form-control select2',
                'multiple' => 'multiple',
                'id' => 'classCoachSelect',
                'data-placeholder' => __('Optional — Assign coach now or later'),
            ]) !!}
        </div>

        <div class="form-group col-md-6">
            {{ Form::label('trainee', __('Book Initial Members'), ['class' => 'form-label']) }}
            {!! Form::select('trainee[]', $trainee, null, [
                'class' => 'form-control select2',
                'multiple' => 'multiple',
                'data-placeholder' => __('Optional — Book members now or later'),
            ]) !!}
        </div>

        <div class="form-group col-md-6">
            {{ Form::label('address', __('Studio / Room / Location Note'), ['class' => 'form-label']) }}
            {{ Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('e.g. Studio B / Main Floor')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('notes', __('Class Description & Notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Equipment needed, intensity level, etc.')]) }}
        </div>
    </div>

    <hr class="my-3">

    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h6 class="mb-0">{{ __('Weekly Schedule Slots (Optional for Drafts)') }}</h6>
            <small class="text-muted">{{ __('Leave times blank if saving as a draft before finalising schedule.') }}</small>
        </div>
        <a href="#" class="btn btn-outline-primary btn-sm schedule_clone">
            <i class="ti ti-plus"></i> {{ __('Add Day / Slot') }}
        </a>
    </div>

    <div class="row schedule g-2 align-items-end mb-2">
        <div class="form-group col-md-5 mb-0">
            {{ Form::label('days', __('Day'), ['class' => 'form-label']) }}
            {!! Form::select('days[]', $days, null, ['class' => 'form-control']) !!}
        </div>
        <div class="form-group col-md-3 mb-0">
            {{ Form::label('start_time', __('Start Time'), ['class' => 'form-label']) }}
            {{ Form::time('start_time[]', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-3 mb-0">
            {{ Form::label('end_time', __('End Time'), ['class' => 'form-label']) }}
            {{ Form::time('end_time[]', null, ['class' => 'form-control']) }}
        </div>
        <div class="col-md-1 text-end">
            <a href="#" class="text-danger schedule_remove f-20"><i class="ti ti-trash"></i></a>
        </div>
    </div>
    <div class="schedule_results"></div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Save Class'), ['class' => 'btn btn-primary ml-10']) }}
</div>
{{ Form::close() }}

<script>
    $('.wrapper').off('click', '.schedule_remove').on('click', '.schedule_remove', function (e) {
        e.preventDefault();
        var rows = $(this).closest('.wrapper').find('.schedule');
        if (rows.length > 1) {
            $(this).closest('.schedule').remove();
        } else {
            rows.first().find('input[type="time"]').val('');
        }
    });
    $('.wrapper').off('click', '.schedule_clone').on('click', '.schedule_clone', function (e) {
        e.preventDefault();
        var clone = $(this).closest('.wrapper').find('.schedule').first().clone();
        clone.find('input').val('');
        clone.appendTo($(this).closest('.wrapper').find('.schedule_results'));
    });
</script>
