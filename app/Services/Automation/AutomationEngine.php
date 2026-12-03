<?php

namespace App\Services\Automation;

use App\Jobs\RunAutomationSchedule;
use App\Jobs\SendCommunicationJob;
use App\Models\AutomationCondition;
use App\Models\AutomationEvent;
use App\Models\AutomationExecution;
use App\Models\AutomationExecutionStep;
use App\Models\AutomationSchedule;
use App\Models\AutomationWorkflow;
use App\Models\AutomationWorkflowVersion;
use App\Models\User;
use App\Services\Email\EmailSendingService;
use App\Services\WhatsApp\MetaWhatsAppService;
use App\Support\DynamicFieldResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AutomationEngine
{
    public const EVENTS = [
        // Real mygym triggers only. Unsupported CRM/birthday triggers are not exposed.
        'member_registered',
        'member_profile_updated',
        'membership_activated',
        'membership_renewed',
        'membership_expires_in_x_days',
        'membership_expired',
        'membership_frozen',
        'membership_unfrozen',
        'payment_received',
        'payment_failed',
        'payment_overdue',
        'invoice_generated',
        'refund_processed',
        'member_checked_in',
        'member_has_not_visited_for_x_days',
        'attendance_milestone_reached',
        'contact_received', // mygym Contact; not a full CRM lead pipeline
        'workout_assigned',
        'nutrition_assigned',
        'class_booked',
        'class_cancelled',
        'training_session_scheduled',
        'specific_date',
        'daily_schedule',
        'weekly_schedule',
        'monthly_schedule',
        'membership_expiry_date',
    ];

    public function __construct(
        protected ConditionEvaluator $conditions,
        protected DynamicFieldResolver $fields,
        protected MetaWhatsAppService $whatsapp,
        protected EmailSendingService $email,
    ) {}

    public function recordEvent(int $organizationId, string $eventName, array $payload = [], ?int $recipientId = null, ?int $outletId = null, ?string $triggerEventId = null, ?Carbon $occurredAt = null): void
    {
        if (! in_array($eventName, self::EVENTS, true)) return; // do not fake unsupported triggers

        $triggerEventId = $triggerEventId ?: (string) Str::uuid();
        DB::transaction(function () use ($organizationId, $eventName, $payload, $recipientId, $outletId, $triggerEventId, $occurredAt) {
            $event = AutomationEvent::firstOrCreate(
                ['organization_id' => $organizationId, 'trigger_event_id' => $triggerEventId],
                [
                    'organization_id' => $organizationId,
                    'event_name' => $eventName,
                    'recipient_id' => $recipientId,
                    'outlet_id' => $outletId,
                    'payload' => $payload,
                    'occurred_at' => $occurredAt ?: now(),
                ]
            );

            if (! $event->wasRecentlyCreated) return; // duplicate event prevention

            $workflows = AutomationWorkflow::forOrganization($organizationId)
                ->where('status', 'active')->whereIn('channel', ['email','whatsapp','email_whatsapp'])->get();

            foreach ($workflows as $workflow) {
                $version = $this->currentVersion($workflow);
                if (! $version) continue;
                $definition = $version->definition ?? [];
                $triggerEvent = $definition['trigger']['event_name'] ?? $definition['event_name'] ?? null;
                if ($triggerEvent !== $eventName) continue;

                $context = $this->fields->context($organizationId, $payload, $recipientId, $definition);
                if (! $this->conditions->evaluate($definition['conditions'] ?? [], $context)) continue;

                $execution = AutomationExecution::create([
                    'organization_id' => $organizationId,
                    'automation_workflow_id' => $workflow->id,
                    'automation_workflow_version_id' => $version->id,
                    'trigger_event_id' => $triggerEventId,
                    'recipient_id' => $recipientId,
                    'outlet_id' => $outletId,
                    'channel' => $workflow->channel,
                    'status' => 'scheduled',
                    'trigger_payload' => $payload,
                    'context' => $context,
                    'started_at' => now(),
                ]);

                $workflow->forceFill(['last_executed_at' => now(), 'total_executions' => DB::raw('total_executions + 1')])->save();

                $delaySeconds = $this->delaySeconds($definition['delay'] ?? [], $context);
                if ($delaySeconds > 0) {
                    AutomationSchedule::create([
                        'organization_id' => $organizationId,
                        'automation_workflow_id' => $workflow->id,
                        'automation_execution_id' => $execution->id,
                        'schedule_type' => 'delay',
                        'payload' => ['execution_id' => $execution->id],
                        'run_at' => now()->addSeconds($delaySeconds),
                        'timezone' => $definition['timezone'] ?? 'UTC',
                        'status' => 'scheduled',
                    ]);
                    RunAutomationSchedule::dispatch($execution->id)->delay(now()->addSeconds($delaySeconds));
                } else {
                    SendCommunicationJob::dispatch($execution->id);
                }
            }
        });
    }

    public function currentVersion(AutomationWorkflow $workflow): ?AutomationWorkflowVersion
    {
        return AutomationWorkflowVersion::forOrganization($workflow->organization_id)
            ->where('automation_workflow_id', $workflow->id)
            ->where('version', $workflow->current_version)
            ->where('status', 'published')
            ->first();
    }

    public function execute(string $executionId): void
    {
        $execution = AutomationExecution::findOrFail($executionId);
        $version = AutomationWorkflowVersion::findOrFail($execution->automation_workflow_version_id);
        $definition = $version->definition ?? [];
        $context = $execution->context ?? [];

        $execution->forceFill(['status' => 'processing', 'started_at' => now()])->save();

        try {
            $nodes = $definition['nodes'] ?? [];
            $edges = $definition['edges'] ?? [];
            if (empty($nodes)) $this->sendDefaultChannels($execution, $definition, $context); // simple workflow

            // Execute simple chain/branch graph. Cycles rejected at publish time.
            $byKey = collect($nodes)->keyBy('key');
            $startKey = $definition['trigger_node'] ?? 'trigger';
            $this->runNode($execution, $byKey->get($startKey) ?? collect($nodes)->first(), $byKey, $edges, $context, []);

            $execution->forceFill(['status' => 'sent', 'completed_at' => now()])->save(); // provider delivery tracked separately
            AutomationWorkflow::where('id', $execution->automation_workflow_id)->update(['failed_executions' => DB::raw('failed_executions + 0')]);
            \App\Models\AutomationWorkflow::where('id', $execution->automation_workflow_id)->increment('successful_executions');
        } catch (\Throwable $e) {
            $execution->forceFill(['status' => 'failed', 'failure_reason' => $e->getMessage(), 'completed_at' => now()])->save();
            \App\Models\AutomationWorkflow::where('id', $execution->automation_workflow_id)->increment('failed_executions');
            \App\Models\AutomationDlq::create([
                'organization_id' => $execution->organization_id,
                'automation_execution_id' => $execution->id,
                'queue' => 'automation',
                'payload' => ['execution_id' => $execution->id],
                'exception' => $e->getMessage(),
                'attempts' => 1,
            ]);
            throw $e;
        }
    }

    protected function runNode(AutomationExecution $execution, $node, $byKey, array $edges, array $context, array $seen): void
    {
        if (! $node) return;
        $key = $node['key'] ?? (string) Str::uuid();
        if (in_array($key, $seen, true)) throw new RuntimeException('Invalid workflow cycle detected.');
        $type = $node['type'] ?? 'end';
        $step = AutomationExecutionStep::create([
            'organization_id' => $execution->organization_id,
            'automation_execution_id' => $execution->id,
            'node_key' => $key,
            'node_type' => $type,
            'status' => 'processing',
            'input' => $context,
            'started_at' => now(),
        ]);

        $branch = 'true';
        try {
            match ($type) {
                'trigger' => null,
                'condition' => $branch = $this->conditions->evaluateNode($node['settings'] ?? [], $context) ? 'true' : 'false',
                'delay' => null, // schedule handled around node in production; recorded here
                'whatsapp_message' => $this->sendWhatsAppNode($execution, $node, $context),
                'email_message' => $this->sendEmailNode($execution, $node, $context),
                'wait_for_event' => null,
                'branch' => $branch = $this->conditions->evaluateNode($node['settings'] ?? [], $context) ? 'true' : 'false',
                'update_member' => $this->updateMember($execution, $node, $context),
                'create_task' => $this->createTask($execution, $node, $context),
                'assign_followup' => $this->assignFollowup($execution, $node, $context),
                'end' => null,
                default => throw new RuntimeException('Unsupported automation node type: '.$type),
            };
            $step->forceFill(['status' => 'sent', 'completed_at' => now()])->save();
        } catch (\Throwable $e) {
            $step->forceFill(['status' => 'failed', 'error' => $e->getMessage(), 'completed_at' => now()])->save();
            throw $e;
        }

        if ($type === 'end') return;
        $seen[] = $key;
        foreach ($edges as $edge) {
            if (($edge['from_node_key'] ?? null) !== $key) continue;
            if (! empty($edge['branch']) && $edge['branch'] !== $branch) continue;
            if (isset($edge['condition']) && ! $this->conditions->evaluateNode($edge['condition'], $context)) continue;
            $this->runNode($execution, $byKey->get($edge['to_node_key']), $byKey, $edges, $context, $seen);
        }
    }

    protected function sendDefaultChannels(AutomationExecution $execution, array $definition, array $context): void
    {
        if (in_array($execution->channel, ['whatsapp','email_whatsapp'], true)) $this->sendWhatsAppNode($execution, $definition['whatsapp'] ?? $definition, $context);
        if (in_array($execution->channel, ['email','email_whatsapp'], true)) $this->sendEmailNode($execution, $definition['email'] ?? $definition, $context);
    }

    protected function sendWhatsAppNode(AutomationExecution $execution, array $node, array $context): void
    {
        $settings = $node['settings'] ?? $node;
        $account = $this->whatsapp->account($execution->organization_id);
        $template = \App\Models\WhatsAppTemplate::forOrganization($execution->organization_id)->whereKey($settings['template_id'])->firstOrFail();
        $to = $settings['recipient'] ?? $context['member_phone'] ?? $context['member']['phone_number'] ?? null;
        if (empty($to)) throw new RuntimeException('WhatsApp recipient phone number missing.');
        $variables = $this->fields->mapVariables($settings['variable_mapping'] ?? [], $context);
        $this->whatsapp->sendTemplateMessage($account, $to, $template, $variables, null, null, $execution->recipient_id, $execution->id);
    }

    protected function sendEmailNode(AutomationExecution $execution, array $node, array $context): void
    {
        $settings = $node['settings'] ?? $node;
        $template = \App\Models\EmailTemplate::forOrganization($execution->organization_id)->whereKey($settings['template_id'])->firstOrFail();
        $to = $settings['recipient'] ?? $context['member_email'] ?? $context['member']['email'] ?? null;
        if (empty($to)) throw new RuntimeException('Email recipient missing.');
        $variables = $this->fields->mapVariables($settings['variable_mapping'] ?? [], $context);
        $this->email->sendTemplate($execution->organization_id, $to, $template, $variables, $execution->recipient_id, $execution->id);
    }

    protected function updateMember(AutomationExecution $execution, array $node, array $context): void
    {
        if (empty($execution->recipient_id)) return;
        $user = User::find($execution->recipient_id);
        if (! $user || ! $this->belongsToOrganization($user, $execution->organization_id)) return;
        $allowed = ['name','phone_number','lang','is_active']; // never mass-assign type/parent_id/subscription from automation
        $data = array_intersect_key($node['settings']['data'] ?? [], array_flip($allowed));
        if ($data) $user->forceFill($data)->save();
    }

    protected function createTask(AutomationExecution $execution, array $node, array $context): void
    {
        \App\Models\AutomationTask::create([
            'organization_id' => $execution->organization_id,
            'automation_execution_id' => $execution->id,
            'kind' => $node['settings']['kind'] ?? 'internal_task',
            'status' => 'pending',
            'payload' => array_merge(['title'=>$node['settings']['title'] ?? 'Automation task','description'=>$node['settings']['description'] ?? ''], $context),
        ]);
    }

    protected function assignFollowup(AutomationExecution $execution, array $node, array $context): void
    {
        // mygym Contact has no CRM follow-up assignment; persist as automation task without inventing CRM fields.
        $this->createTask($execution, $node, $context);
    }

    protected function belongsToOrganization(User $user, int $organizationId): bool
    {
        return (int) $user->id === $organizationId || (int) $user->parent_id === $organizationId || $user->type === 'super admin';
    }

    protected function delaySeconds(array $delay, array $context): int
    {
        $type = $delay['type'] ?? 'immediate';
        if ($type === 'immediate') return 0;
        if (isset($delay['seconds'])) return max(0, (int) $delay['seconds']);
        if (isset($delay['minutes'])) return max(0, (int) $delay['minutes'] * 60);
        if (isset($delay['hours'])) return max(0, (int) $delay['hours'] * 3600);
        if (isset($delay['days'])) return max(0, (int) $delay['days'] * 86400);
        if ($type === 'fixed_time' && isset($delay['at'])) return max(0, Carbon::parse($delay['at'])->diffInSeconds(now()));
        return 0;
    }
}
