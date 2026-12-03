<?php

namespace App\Observers;

use App\Models\TraineeDetail;
use App\Observers\Concerns\DispatchesAutomation;

class TraineeDetailObserver
{
    use DispatchesAutomation;
    public function created(TraineeDetail $t): void { $this->membership($t,'membership_activated','trainee-created-'.$t->id); }
    public function updated(TraineeDetail $t): void
    {
        if ($t->wasChanged('status') && (int)$t->status===1) $this->membership($t,'membership_unfrozen','membership-unfrozen-'.$t->id.'-'.($t->updated_at?->timestamp ?? time()));
        if ($t->wasChanged('status') && (int)$t->status===0) $this->membership($t,'membership_frozen','membership-frozen-'.$t->id.'-'.($t->updated_at?->timestamp ?? time()));
        if ($t->wasChanged('membership_expiry_date')) $this->membership($t,'membership_renewed','membership-renewed-'.$t->id.'-'.($t->updated_at?->timestamp ?? time()));
    }
    protected function membership(TraineeDetail $t, string $event, string $id): void
    {
        $org=$this->organizationFor(null,$t->parent_id,$t->user_id);
        $payload=$t->toArray(); $payload['membership']=optional($t->membership)->toArray();
        $this->dispatchAutomation($event,$org,$payload,$t->user_id,null,$id);
    }
}
