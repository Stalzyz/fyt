<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\Email\EmailSendingService;
use App\Services\Email\EmailTemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EmailTemplateController extends Controller
{
    public const CATEGORIES = [
        'Welcome Email','Membership Confirmation','Membership Expiry','Membership Renewal','Payment Confirmation','Payment Reminder','Invoice Email',
        'Enquiry Follow-up','Trial Booking Confirmation','Birthday Email','Workout Assignment','Diet Plan Notification','Class Booking Confirmation','General Announcement','Custom Templates',
    ];

    public function __construct(protected EmailTemplateRenderer $renderer, protected EmailSendingService $email) {}
    protected function organizationId(): int { return (int) (function_exists('parentId') ? parentId() : \Auth::user()->id); }

    public function index(Request $request)
    {
        Gate::authorize('manage email templates');
        $query = EmailTemplate::forOrganization($this->organizationId());
        if ($request->filled('search')) $query->where('name','like','%'.$request->string('search').'%');
        if ($request->filled('category')) $query->where('category',$request->string('category'));
        if ($request->filled('status')) $query->where('status',$request->string('status'));
        return view('communication.email.templates', ['templates'=>$query->orderBy('name')->paginate(30)->withQueryString(), 'categories'=>self::CATEGORIES]);
    }

    public function store(Request $request)
    {
        Gate::authorize('manage email templates');
        $data = $this->validated($request);
        $data['body_html'] = $this->renderer->sanitize($data['body_html']);
        $template = EmailTemplate::create($data + ['organization_id'=>$this->organizationId()]);
        return response()->json(['success'=>true,'template'=>$template]);
    }

    public function update(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int)$template->organization_id !== $this->organizationId(),403);
        $data = $this->validated($request);
        $data['body_html'] = $this->renderer->sanitize($data['body_html']);
        $template->update($data);
        return response()->json(['success'=>true,'template'=>$template->fresh()]);
    }

    public function duplicate(EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int)$template->organization_id !== $this->organizationId(),403);
        $copy = $template->replicate(); $copy->name = $template->name.' (copy)'; $copy->status='draft'; $copy->save();
        return response()->json(['success'=>true,'template'=>$copy]);
    }

    public function archive(EmailTemplate $template)
    {
        Gate::authorize('manage email templates'); abort_if((int)$template->organization_id !== $this->organizationId(),403);
        $template->forceFill(['status'=>'archived'])->save(); return response()->json(['success'=>true]);
    }

    public function preview(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates'); abort_if((int)$template->organization_id !== $this->organizationId(),403);
        $variables = $request->input('variables', []);
        return response()->json(['subject'=>$this->renderer->subject($template,$variables),'html'=>$this->renderer->render($template,$variables),'text'=>$this->renderer->plainText($this->renderer->render($template,$variables))]);
    }

    public function test(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates'); abort_if((int)$template->organization_id !== $this->organizationId(),403);
        $recipient = $request->validate(['recipient'=>['required','email']])['recipient'];
        // test email still requires active template in sending service; safeguards apply
        $wasDraft = $template->status !== 'active'; if ($wasDraft) $template->forceFill(['status'=>'active'])->save();
        try { $result=$this->email->sendTemplate($template->organization_id,$recipient,$template->fresh(),$request->input('variables',[])); return response()->json($result); }
        finally { if ($wasDraft) $template->forceFill(['status'=>'draft'])->save(); }
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name'=>['required','string','max:255'],'internal_description'=>['nullable','string'],'category'=>['nullable','string','max:100'],
            'subject'=>['required','string','max:998'],'preheader'=>['nullable','string','max:255'],'sender_name'=>['nullable','string','max:255'],
            'sender_email'=>['nullable','email','max:255'],'reply_to_email'=>['nullable','email','max:255'],'body_html'=>['required','string'],
            'body_text'=>['nullable','string'],'footer'=>['nullable','string'],'variables'=>['nullable','array'],'status'=>['nullable','in:draft,active,archived'],
        ]);
    }
}
