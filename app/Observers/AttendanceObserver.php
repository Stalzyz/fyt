<?php

namespace App\Observers;

use App\Models\Attendance;
use App\Observers\Concerns\DispatchesAutomation;

class AttendanceObserver
{
    use DispatchesAutomation;
    public function created(Attendance $a): void
    {
        $org=$this->organizationFor(null,$a->parent_id,$a->user_id);
        $this->dispatchAutomation('member_checked_in',$org,$a->toArray(),$a->user_id,null,'attendance-'.$a->id);
    }
}
