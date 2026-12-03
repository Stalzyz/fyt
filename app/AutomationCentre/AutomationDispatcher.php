<?php
namespace App\AutomationCentre;
class AutomationDispatcher { public function __construct(protected AutomationEventEmitter $emitter) {} public function dispatch(AutomationEvent $event): void { $this->emitter->emit($event); } }
