<?php
namespace App\AutomationCentre;
use App\Services\Automation\AutomationEngine;
class WorkflowExecutionService { public function __construct(protected AutomationEngine $engine) {} public function execute(string $executionId): void { $this->engine->execute($executionId); } }
