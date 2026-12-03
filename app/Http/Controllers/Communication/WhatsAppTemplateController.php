<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WhatsAppTemplateController extends Controller
{
    public function __construct(protected MetaWhatsAppService $meta) {}

    protected function organizationId(): int { return (int) (function_exists('parentId') ? parentId() : \Auth::user()->id); }

    public function index(Request $request)
    {
        Gate::authorize('manage whatsapp');
        $organizationId = $this->organizationId();
        $query = WhatsAppTemplate::forOrganization($organizationId)->with('account');
        if ($request->filled('search')) $query->where('name','like','%'.$request->string('search').'%');
        if ($request->filled('category')) $query->where('category', strtoupper($request->string('category')));
        if ($request->filled('language')) $query->where('language',$request->string('language'));
        if ($request->filled('status')) $query->where('status', strtoupper($request->string('status')));
        if ($request->filled('header_type')) $query->where('header_type',$request->string('header_type'));
        $templates = $query->orderBy('name')->paginate(30)->withQueryString();

        // This route must render the same real Meta-synced library in the UI; no hardcoded templates.
        return view('communication.whatsapp.templates', compact('templates'));
    }

    public function sync(WhatsAppAccount $account)
    {
        Gate::authorize('manage whatsapp');
        abort_if((int)$account->organization_id !== $this->organizationId(), 403);
        return response()->json($this->meta->syncTemplates($account));
    }

    public function show(WhatsAppTemplate $template)
    {
        Gate::authorize('manage whatsapp');
        abort_if((int)$template->organization_id !== $this->organizationId(), 403);
        return response()->json(['template'=>$template->load('components'), 'preview'=>$this->preview($template)]);
    }

    public function preview(WhatsAppTemplate $template): array
    {
        $components = is_array($template->components) ? $template->components : [];
        return [
            'name'=>$template->name,'category'=>$template->category,'language'=>$template->language,'status'=>$template->status,
            'header'=>collect($components)->first(fn($c)=>strtoupper($c['type']??'')==='HEADER'),
            'body'=>$template->body,'footer'=>$template->footer,'buttons'=>$template->buttons ?? [],
            'variables'=>collect($components)->flatMap(fn($c)=>$this->variables($c['text']??''))->values(),
        ];
    }

    protected function variables(string $text): array { preg_match_all('/\{\{\s*(\d+)\s*\}\}/',$text,$m); return $m[1] ?? []; }
}
