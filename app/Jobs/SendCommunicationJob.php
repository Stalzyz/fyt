<?php

namespace App\Jobs;

use App\Models\AutomationDlq;
use App\Models\AutomationExecution;
use App\Services\Automation\AutomationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCommunicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $backoff = 60;
    public int $timeout = 120;

    public function __construct(public string $executionId) { $this->onQueue('automation'); }

    public function handle(AutomationEngine $engine): void { $engine->execute($this->executionId); }

    public function failed(\Throwable $exception): void
    {
        $execution = AutomationExecution::find($this->executionId);
        if (! $execution) return;
        AutomationDlq::create([
            'organization_id' => $execution->organization_id,
            'automation_execution_id' => $execution->id,
            'queue' => $this->queue ?? 'automation',
            'payload' => ['execution_id' => $execution->id],
            'exception' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
