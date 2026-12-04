{{ Form::model($classes, ['route' => ['classes.update', $classes->id], 'method' => 'PUT']) }}
<div class="modal-body wrapper">
    <div class="row g-3">
        <div class="form-group col-md-6">
            {{ Form::label('title', __('Class Name') . ' <span class="text-danger">*</span>', ['class' => 'form-label'], false) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('capacity', __('Capacity'), ['class' => 'form-label']) }}
            {{ Form::number('capacity', $classes->capacity, ['class' => 'form-control', 'min' => 1, 'placeholder' => __('Unlimited')]) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('fees', __('Extra Class Fee'), ['class' => 'form-label']) }}
            {{ Form::number('fees', !empty($classes->fees) ? $classes->fees : 0, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>

        <div class="form-group col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('category_id', __('Category'), ['class' => 'form-label mb-0']) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="category" data-target-select="#editClassCategory">
                    + {{ __('Add') }}
                </a>
            </div>
            {!! Form::select('category_id', $categories ?? [], $classes->category_id, ['class' => 'form-control select2', 'id' => 'editClassCategory']) !!}
        </div>

        <div class="form-group col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('outlet_id', __('Outlet / Branch'), ['class' => 'form-label mb-0']) }}
                <a href="#" class="small text-primary text-decoration-none"
                    data-gm-quick-create="outlet" data-target-select="#editClassOutlet">
                    + {{ __('Add') }}
                </a>
            </div>
            {!! Form::select('outlet_id', $outlets ?? [], $classes->outlet_id, ['class' => 'form-control select2', 'id' => 'editClassOutlet']) !!}
        </div>

        <div class="form-group col-md-4">
            {{ Form::label('status', __('Status'), ['class' => 'form-label']) }}
            <select name="status" class="form-select">
                <option value="active" {{ ($classes->status ?? 'active') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="draft" {{ ($classes->status ?? 'active') === 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
            </select>
        </div>

        <div class="form-group col-md-6">
            {{ Form::label('address', __('Studio / Room / Location'), ['class' => 'form-label']) }}
            {{ Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('notes', __('Notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2]) }}
        </div>
    </div>

    <hr class="my-3">

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0">{{ __('Weekly Schedule Slots') }}</h6>
        <a href="#" class="btn btn-outline-primary btn-sm schedule_clone">
            <i class="ti ti-plus"></i> {{ __('Add Day / Slot') }}
        </a>
    </div>

    @forelse ($classes->classSchedule as $schedule)
        <div class="row schedule g-2 align-items-end mb-2">
            <input type="hidden" name="id[]" value="{{ $schedule->id }}">
            <div class="form-group col-md-5 mb-0">
                {{ Form::label('days', __('Day'), ['class' => 'form-label']) }}
                {!! Form::select('days[]', $days, $schedule->days, ['class' => 'form-control']) !!}
            </div>
            <div class="form-group col-md-3 mb-0">
                {{ Form::label('start_time', __('Start Time'), ['class' => 'form-label']) }}
                {{ Form::time('start_time[]', $schedule->start_time, ['class' => 'form-control']) }}
            </div>
            <div class="form-group col-md-3 mb-0">
                {{ Form::label('end_time', __('End Time'), ['class' => 'form-label']) }}
                {{ Form::time('end_time[]', $schedule->end_time, ['class' => 'form-control']) }}
            </div>
            <div class="col-md-1 text-end">
                <a href="#" class="f-20 text-danger schedule_remove" data-val="{{ $schedule->id }}"><i class="ti ti-trash"></i></a>
            </div>
        </div>
    @empty
        <div class="row schedule g-2 align-items-end mb-2">
            <input type="hidden" name="id[]" value="">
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
                <a href="#" class="f-20 text-danger schedule_remove" data-val=""><i class="ti ti-trash"></i></a>
            </div>
        </div>
    @endforelse
    <div class="schedule_results"></div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Update Class'), ['class' => 'btn btn-primary ml-10']) }}
</div>
{{ Form::close() }}

<script>
    $('.wrapper').off('click', '.schedule_remove').on('click', '.schedule_remove', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var id = $btn.attr('data-val');
        if (id) {
            if (!confirm('Remove this schedule slot?')) return;
            $.ajax({
                url: '{{ route('classes.schedule.destroy') }}',
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: { id: id }
            });
        }
        var rows = $btn.closest('.wrapper').find('.schedule');
        if (rows.length > 1) {
            $btn.closest('.schedule').remove();
        } else {
            rows.first().find('input[type="time"], input[type="hidden"]').val('');
        }
    });

    $('.wrapper').off('click', '.schedule_clone').on('click', '.schedule_clone', function (e) {
        e.preventDefault();
        var clonedSchedule = $(this).closest('.wrapper').find('.schedule').first().clone();
        clonedSchedule.find('.schedule_remove').attr('data-val', '');
        clonedSchedule.find('input').val('');
        clonedSchedule.appendTo($(this).closest('.wrapper').find('.schedule_results'));
    });
</script>
