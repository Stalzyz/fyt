<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Jobs\SendCommunicationJob;
use App\Models\AutomationCondition;
use App\Models\AutomationEdge;
use App\Models\AutomationExecution;
use App\Models\AutomationNode;
use App\Models\AutomationTrigger;
use App\Models\AutomationWorkflow;
use App\Models\AutomationWorkflowVersion;
use App\Models\EmailTemplate;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use App\Services\Automation\AutomationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AutomationController extends Controller
{
    protected function organizationId(): int { return (int) (function_exists('parentId') ? parentId() : \Auth::user()->id); }

    public function index(Request $request)
    {
        Gate::authorize('manage automation');
        $organizationId = $this->organizationId();
        $workflows = AutomationWorkflow::forOrganization($organizationId)->orderByDesc('updated_at')->paginate(30)->withQueryString();
        $stats = [
            'total' => AutomationWorkflow::forOrganization($organizationId)->count(),
            'active' => AutomationWorkflow::forOrganization($organizationId)->where('status','active')->count(),
            'paused' => AutomationWorkflow::forOrganization($organizationId)->where('status','paused')->count(),
            'executions' => AutomationExecution::forOrganization($organizationId)->count(),
            'sent' => AutomationExecution::forOrganization($organizationId)->whereIn('status',['sent','delivered','read'])->count(),
            'failed' => AutomationExecution::forOrganization($organizationId)->where('status','failed')->count(),
        ];

        $workflowIds = $workflows->pluck('id')->all();
        $workflowDefinitions = [];
        if (! empty($workflowIds)) {
            $versions = AutomationWorkflowVersion::forOrganization($organizationId)
                ->whereIn('automation_workflow_id', $workflowIds)
                ->orderByDesc('version')
                ->get()
                ->unique('automation_workflow_id');
            foreach ($versions as $v) {
                $workflowDefinitions[$v->automation_workflow_id] = $v->definition ?? [];
            }
        }

        $events = AutomationEngine::EVENTS;
        $whatsappAccounts = WhatsAppAccount::forOrganization($organizationId)
            ->get(['id', 'business_display_name', 'business_phone_number', 'connection_status']);
        $whatsappTemplates = WhatsAppTemplate::forOrganization($organizationId)
            ->get(['id', 'name', 'language', 'status', 'category']);
        $emailTemplates = EmailTemplate::forOrganization($organizationId)
            ->get(['id', 'name', 'subject', 'status', 'category']);

        return view('automation.index', compact(
            'workflows',
            'stats',
            'workflowDefinitions',
            'events',
            'whatsappAccounts',
            'whatsappTemplates',
            'emailTemplates'
        ));
    }

    public function events(): \Illuminate\Http\JsonResponse
    {
        Gate::authorize('manage automation');
        return response()->json(['events'=>AutomationEngine::EVENTS, 'note'=>'Only triggers actually emitted/supported by mygym are exposed.']);
    }

    public function store(Request $request)
    {
        Gate::authorize('manage automation');
        $data = $request->validate([
            'name'=>['required','string','max:255'],'description'=>['nullable','string'],'category'=>['nullable','string','max:100'],
            'channel'=>['required','in:email,whatsapp,email_whatsapp'],'outlet_id'=>['nullable','integer'],'definition'=>['nullable','array'],
        ]);
        $workflow = AutomationWorkflow::create([
            'organization_id'=>$this->organizationId(),'name'=>$data['name'],'description'=>$data['description']??null,'category'=>$data['category']??null,
            'channel'=>$data['channel'],'outlet_id'=>$data['outlet_id']??null,'status'=>'draft','current_version'=>1,'created_by'=>\Auth::id(),
        ]);
        $version = AutomationWorkflowVersion::create(['organization_id'=>$workflow->organization_id,'automation_workflow_id'=>$workflow->id,'version'=>1,'definition'=>$data['definition']??[],'status'=>'draft']);
        $this->syncGraphRows($workflow, $version, $data['definition']??[]);
        return response()->json(['success'=>true,'workflow'=>$workflow,'version'=>$version]);
    }

    public function update(Request $request, AutomationWorkflow $workflow)
    {
        Gate::authorize('manage automation'); $this->assertOwnership($workflow);
        $data = $request->validate(['name'=>['required','string','max:255'],'description'=>['nullable','string'],'category'=>['nullable','string','max:100'],'channel'=>['required','in:email,whatsapp,email_whatsapp'],'definition'=>['required','array']]);
        $workflow->forceFill(['name'=>$data['name'],'description'=>$data['description']??null,'category'=>$data['category']??null,'channel'=>$data['channel']])->save();
        $next = ((int)$workflow->current_version)+1;
        $version = AutomationWorkflowVersion::create(['organization_id'=>$workflow->organization_id,'automation_workflow_id'=>$workflow->id,'version'=>$next,'definition'=>$data['definition'],'status'=>'draft']);
        $this->syncGraphRows($workflow,$version,$data['definition']);
        return response()->json(['success'=>true,'workflow'=>$workflow->fresh(),'version'=>$version]);
    }

    public function publish(AutomationWorkflow $workflow)
    {
        Gate::authorize('manage automation'); $this->assertOwnership($workflow);
        $version = AutomationWorkflowVersion::forOrganization($workflow->organization_id)->where('automation_workflow_id',$workflow->id)->orderByDesc('version')->firstOrFail();
        $definition = $version->definition ?? [];
        $this->validateDefinition($workflow, $definition);
        $version->forceFill(['status'=>'published','published_at'=>now()])->save();
        $workflow->forceFill(['status'=>'active','current_version'=>$version->version])->save();
        return response()->json(['success'=>true,'workflow'=>$workflow->fresh(),'version'=>$version->fresh()]);
    }

    public function pause(AutomationWorkflow $workflow) { Gate::authorize('manage automation'); $this->assertOwnership($workflow); $workflow->forceFill(['status'=>'paused'])->save(); return response()->json(['success'=>true]); }
    public function activate(AutomationWorkflow $workflow) { Gate::authorize('manage automation'); $this->assertOwnership($workflow); $this->publish($workflow); return response()->json(['success'=>true]); }
    public function duplicate(AutomationWorkflow $workflow) { Gate::authorize('manage automation'); $this->assertOwnership($workflow); $copy=$workflow->replicate(); $copy->name=$workflow->name.' (copy)'; $copy->status='draft'; $copy->save(); return response()->json(['success'=>true,'workflow'=>$copy]); }
    public function archive(AutomationWorkflow $workflow) { Gate::authorize('manage automation'); $this->assertOwnership($workflow); $workflow->forceFill(['status'=>'archived'])->save(); return response()->json(['success'=>true]); }

    public function executions(AutomationWorkflow $workflow)
    {
        Gate::authorize('manage automation'); $this->assertOwnership($workflow);
        return response()->json(AutomationExecution::forOrganization($workflow->organization_id)->where('automation_workflow_id',$workflow->id)->with('steps')->latest()->paginate(50));
    }

    public function test(Request $request, AutomationWorkflow $workflow)
    {
        Gate::authorize('manage automation'); $this->assertOwnership($workflow);
        // Queue a real test execution against the stored version; no fake provider success.
        $version = AutomationWorkflowVersion::where('automation_workflow_id',$workflow->id)->orderByDesc('version')->firstOrFail();
        $execution = AutomationExecution::create([
            'organization_id'=>$workflow->organization_id,'automation_workflow_id'=>$workflow->id,'automation_workflow_version_id'=>$version->id,
            'trigger_event_id'=>'test-'.str()->uuid(),'recipient_id'=>$request->input('recipient_id'),'channel'=>$workflow->channel,'status'=>'scheduled',
            'trigger_payload'=>$request->input('payload',[]),'context'=>$request->input('context',[]),'started_at'=>now(),
        ]);
        SendCommunicationJob::dispatch($execution->id);
        return response()->json(['success'=>true,'execution'=>$execution]);
    }

    public function communicationLogs(Request $request)
    {
        Gate::authorize('manage communication');
        $organizationId=$this->organizationId();
        $query=\App\Models\CommunicationLog::forOrganization($organizationId);
        foreach (['channel','status'] as $key) if ($request->filled($key)) $query->where($key,$request->string($key));
        if ($request->filled('from')) $query->whereDate('occurred_at','>=',$request->string('from'));
        if ($request->filled('to')) $query->whereDate('occurred_at','<=',$request->string('to'));
        return view('communication.logs.index', ['logs'=>$query->latest('occurred_at')->paginate(50)->withQueryString()]);
    }

    protected function validateDefinition(AutomationWorkflow $workflow, array $definition): void
    {
        $event = $definition['trigger']['event_name'] ?? $definition['event_name'] ?? null;
        if (! $event || ! in_array($event, AutomationEngine::EVENTS, true)) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Unsupported trigger event.']);
        $nodes = $definition['nodes'] ?? [];
        $edges = $definition['edges'] ?? [];
        $keys = collect($nodes)->pluck('key')->filter()->all();
        if (count($keys)!==count(array_unique($keys))) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Duplicate node keys.']);
        foreach ($edges as $edge) if (! in_array($edge['from_node_key']??'',$keys,true) || ! in_array($edge['to_node_key']??'',$keys,true)) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Invalid edge.']);
        if ($this->hasCycle($nodes,$edges)) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Invalid cycles are not allowed.']);
        foreach ($nodes as $node) {
            $type=$node['type']??''; $s=$node['settings']??[];
            if (! in_array($type,['trigger','condition','delay','whatsapp_message','email_message','wait_for_event','branch','update_member','create_task','assign_followup','end'],true)) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Unsupported node type.']);
            if ($type==='whatsapp_message') {
                if (! WhatsAppAccount::forOrganization($workflow->organization_id)->where('connection_status','connected')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'WhatsApp account not connected.']);
                if (! WhatsAppTemplate::forOrganization($workflow->organization_id)->whereKey($s['template_id']??null)->where('status','APPROVED')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'WhatsApp template missing/not approved.']);
            }
            if ($type==='email_message' && ! EmailTemplate::forOrganization($workflow->organization_id)->whereKey($s['template_id']??null)->where('status','active')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['definition'=>'Email template missing/not active.']);
        }
    }

    protected function hasCycle(array $nodes, array $edges): bool
    {
        $adj=[]; foreach ($nodes as $n) $adj[$n['key']??'']=[]; foreach ($edges as $e) $adj[$e['from_node_key']??''][]=$e['to_node_key']??'';
        $state=[]; $visit=function($k) use (&$visit,&$state,$adj) { $state[$k]=1; foreach($adj[$k]??[] as $to) { if(($state[$to]??0)===1) return true; if(($state[$to]??0)===0 && $visit($to)) return true; } $state[$k]=2; return false; };
        foreach(array_keys($adj) as $k) if(($state[$k]??0)===0 && $visit($k)) return true; return false;
    }

    protected function syncGraphRows(AutomationWorkflow $workflow, AutomationWorkflowVersion $version, array $definition): void
    {
        $org=$workflow->organization_id;
        AutomationTrigger::where('automation_workflow_version_id',$version->id)->delete();
        AutomationCondition::where('automation_workflow_version_id',$version->id)->delete();
        AutomationNode::where('automation_workflow_version_id',$version->id)->delete();
        AutomationEdge::where('automation_workflow_version_id',$version->id)->delete();
        if (! empty($definition['trigger']['event_name']) || ! empty($definition['event_name'])) AutomationTrigger::create(['organization_id'=>$org,'automation_workflow_id'=>$workflow->id,'automation_workflow_version_id'=>$version->id,'event_name'=>$definition['trigger']['event_name']??$definition['event_name'],'config'=>$definition['trigger']??[]]);
        foreach ($definition['conditions']??[] as $c) AutomationCondition::create(['organization_id'=>$org,'automation_workflow_id'=>$workflow->id,'automation_workflow_version_id'=>$version->id,'group'=>$c['group']??'and','field'=>$c['field']??'','operator'=>$c['operator']??'equals','value'=>$c['value']??null,'conditions'=>$c['conditions']??null]);
        foreach ($definition['nodes']??[] as $n) AutomationNode::create(['organization_id'=>$org,'automation_workflow_id'=>$workflow->id,'automation_workflow_version_id'=>$version->id,'key'=>$n['key'],'type'=>$n['type'],'settings'=>$n['settings']??[]]);
        foreach ($definition['edges']??[] as $e) AutomationEdge::create(['organization_id'=>$org,'automation_workflow_id'=>$workflow->id,'automation_workflow_version_id'=>$version->id,'from_node_key'=>$e['from_node_key'],'to_node_key'=>$e['to_node_key'],'branch'=>$e['branch']??null,'condition'=>$e['condition']??null]);
    }

    protected function assertOwnership(AutomationWorkflow $workflow): void { abort_if((int)$workflow->organization_id !== $this->organizationId(),403); }
}
