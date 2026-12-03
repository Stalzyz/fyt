<?php

namespace App\Jobs;

use App\Models\AutomationSchedule;
use App\Services\Automation\AutomationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunAutomationSchedule implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;
    public int $backoff = 120;

    public function __construct(public string $executionId) { $this->onQueue('automation'); }

    public function handle(AutomationEngine $engine): void
    {
        // schedule row retained; execution resumes using stored workflow version
        AutomationSchedule::where('automation_execution_id', $this->executionId)->where('status','scheduled')->update(['status'=>'done']);
        $engine->execute($this->executionId);
    }
}
