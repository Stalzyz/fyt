<?php
namespace App\AutomationCentre;
use App\Services\Automation\AutomationEngine;
class AutomationEventEmitter {
    public function __construct(protected AutomationEngine $engine) {}
    public function emit(AutomationEvent $event): void { $this->engine->recordEvent($event->organizationId,$event->name,$event->payload,$event->recipientId,$event->outletId,$event->eventId, $event->occurredAt ? new \Carbon\Carbon($event->occurredAt) : null); }
    public function emitIfSupported(string $name,int $organizationId,array $payload=[],?int $recipientId=null,?int $outletId=null,?string $eventId=null): void { if(in_array($name, AutomationEngine::EVENTS,true)) $this->emit(new AutomationEvent($name,$organizationId,$payload,$recipientId,$outletId,$eventId)); }
}
