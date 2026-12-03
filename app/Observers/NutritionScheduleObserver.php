<?php
namespace App\Observers;
use App\Models\NutritionSchedule; use App\Observers\Concerns\DispatchesAutomation;
class NutritionScheduleObserver { use DispatchesAutomation; public function created(NutritionSchedule $n): void { $org=(int)($n->parent_id ?: 1); $this->dispatchAutomation('nutrition_assigned',$org,$n->toArray(),$n->user_id,null,'nutrition-'.$n->id); } }
