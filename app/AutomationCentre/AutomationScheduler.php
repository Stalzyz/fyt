<?php
namespace App\AutomationCentre;
use App\Jobs\RunAutomationSchedule;
use App\Models\AutomationSchedule;
class AutomationScheduler {
    public function dispatchDue(int $limit=100): int { $n=0; AutomationSchedule::where('status','scheduled')->where('run_at','<=',now())->limit($limit)->get()->each(function($s)use(&$n){ $s->forceFill(['status'=>'processing'])->save(); RunAutomationSchedule::dispatch($s->automation_execution_id); $n++; }); return $n; }
}
