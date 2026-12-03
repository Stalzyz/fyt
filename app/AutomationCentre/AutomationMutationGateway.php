<?php
namespace App\AutomationCentre;
use App\Models\User;
class AutomationMutationGateway {
    public function updateMember(int $organizationId,int $userId,array $data): void { $user=User::findOrFail($userId); abort_if((int)$user->id!==$organizationId && (int)$user->parent_id!==$organizationId && $user->type!=='super admin',403); $safe=array_intersect_key($data,array_flip(['name','phone_number','lang','is_active'])); if($safe) $user->forceFill($safe)->save(); }
}
