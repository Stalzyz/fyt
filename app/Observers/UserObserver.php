<?php

namespace App\Observers;

use App\Models\User;
use App\Observers\Concerns\DispatchesAutomation;

class UserObserver
{
    use DispatchesAutomation;
    public function created(User $user): void
    {
        $org = $this->organizationFor($user->type==='owner'||$user->type==='super admin' ? $user->id : null, $user->parent_id, $user->id);
        $event = in_array($user->type,['trainee','member'],true) ? 'member_registered' : 'member_registered';
        $this->dispatchAutomation($event, $org, ['member'=>$user->toArray(),'name'=>$user->name,'member_email'=>$user->email,'member_phone'=>$user->phone_number], $user->id, null, 'user-created-'.$user->id);
    }
    public function updated(User $user): void
    {
        $org = $this->organizationFor($user->type==='owner'||$user->type==='super admin' ? $user->id : null, $user->parent_id, $user->id);
        $this->dispatchAutomation('member_profile_updated', $org, ['member'=>$user->toArray()], $user->id, null, 'user-updated-'.$user->id.'-'.($user->updated_at?->timestamp ?? time()));
    }
}
