<?php
namespace App\Observers;
use App\Models\Workout; use App\Observers\Concerns\DispatchesAutomation;
class WorkoutObserver { use DispatchesAutomation; public function created(Workout $w): void { $org=(int)($w->parent_id ?: 1); $recipient=$w->assign_to==='trainee' ? $w->assign_id : null; $this->dispatchAutomation('workout_assigned',$org,$w->toArray(),$recipient,null,'workout-'.$w->id); } }
