<?php
namespace App\AutomationCentre;
final class AutomationEvent {
    public function __construct(public string $name, public int $organizationId, public array $payload=[], public ?int $recipientId=null, public ?int $outletId=null, public ?string $eventId=null, public ?string $occurredAt=null) {}
    public function toArray(): array { return ['event'=>$this->name,'organization_id'=>$this->organizationId,'payload'=>$this->payload,'recipient_id'=>$this->recipientId,'outlet_id'=>$this->outletId,'event_id'=>$this->eventId,'occurred_at'=>$this->occurredAt]; }
}
