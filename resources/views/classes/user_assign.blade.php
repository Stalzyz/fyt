{{ Form::open(['route' => ['classes.user.assign.store', [$class_id, $user_type]], 'method' => 'post']) }}
<div class="modal-body wrapper">
    @if (!empty($class) && $user_type === 'trainee' && $class->capacity !== null)
        @php
            $booked = $class->classAssignTrainee()->count();
            $remaining = max(0, $class->capacity - $booked);
        @endphp
        <div class="p-2 mb-3 rounded border d-flex justify-content-between align-items-center">
            <span class="small text-muted">{{ __('Class Capacity') }}</span>
            <span class="badge {{ $remaining > 0 ? 'text-bg-success' : 'text-bg-danger' }}">
                {{ $remaining }} / {{ $class->capacity }} {{ __('spots open') }}
            </span>
        </div>
    @endif

    <div class="row g-3">
        <div class="form-group col-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                {{ Form::label('user', __('Select :role(s)', ['role' => __($user)]), ['class' => 'form-label mb-0']) }}
                @if ($user_type === 'trainer')
                    <a href="#" class="small text-primary text-decoration-none"
                        data-gm-quick-create="coach" data-target-select="#assignClassUserSelect">
                        + {{ __('Create New Coach') }}
                    </a>
                @endif
            </div>
            {!! Form::select('user[]', $users, null, [
                'class' => 'form-control select2',
                'multiple' => 'multiple',
                'id' => 'assignClassUserSelect',
                'required' => 'required',
            ]) !!}
        </div>

        @if ($user_type === 'trainee')
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_unsubscribed" value="1" id="allowUnsubscribedCheck">
                    <label class="form-check-label small text-muted" for="allowUnsubscribedCheck">
                        {{ __('Allow trial / drop-in booking even if membership is expired or unassigned') }}
                    </label>
                </div>
            </div>
        @endif
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit($user_type === 'trainee' ? __('Confirm Booking') : __('Assign Coach'), ['class' => 'btn btn-primary ml-10']) }}
</div>
{{ Form::close() }}
