<?php

namespace App\Console\Commands;

use App\Jobs\RunAutomationSchedule;
use App\Models\AutomationSchedule;
use Illuminate\Console\Command;

class ProcessDueAutomationsCommand extends Command
{
    protected $signature = 'automation:process-due';
    protected $description = 'Dispatch due automation schedules';

    public function handle(): int
    {
        AutomationSchedule::where('status','scheduled')->where('run_at','<=', now())->chunkById(100, function ($schedules) {
            foreach ($schedules as $schedule) {
                $schedule->forceFill(['status'=>'processing'])->save();
                RunAutomationSchedule::dispatch($schedule->automation_execution_id);
            }
        });
        return self::SUCCESS;
    }
}
