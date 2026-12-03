<?php
namespace App\AutomationCentre;
use App\Models\CommunicationIdempotencyKey;
class IdempotencyStore {
    public function once(int $organizationId,string $key,callable $callback): mixed { $existing=CommunicationIdempotencyKey::forOrganization($organizationId)->where('key',$key)->first(); if($existing) return $existing->response; $result=$callback(); CommunicationIdempotencyKey::updateOrCreate(['organization_id'=>$organizationId,'key'=>$key],['organization_id'=>$organizationId,'key'=>$key,'response'=>$result]); return $result; }
}
