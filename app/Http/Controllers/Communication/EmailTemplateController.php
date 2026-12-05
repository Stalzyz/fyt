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
        'Welcome Email', 'Membership Confirmation', 'Membership Expiry', 'Membership Renewal', 'Payment Confirmation', 'Payment Reminder', 'Invoice Email',
        'Enquiry Follow-up', 'Trial Booking Confirmation', 'Birthday Email', 'Workout Assignment', 'Diet Plan Notification', 'Class Booking Confirmation', 'General Announcement', 'Custom Templates',
    ];

    public function __construct(protected EmailTemplateRenderer $renderer, protected EmailSendingService $email) {}

    protected function organizationId(): int
    {
        return (int) (function_exists('parentId') ? parentId() : \Auth::user()->id);
    }

    public static function defaultTemplates(): array
    {
        return [
            [
                'name' => 'Welcome Onboarding',
                'category' => 'Welcome Email',
                'internal_description' => 'Sent automatically when a new member registers at your gym.',
                'subject' => 'Welcome to {{gym_name}}, {{member_name}}!',
                'preheader' => 'Your membership is active — here is everything you need to get started.',
                'status' => 'active',
                'variables' => ['member_name', 'gym_name', 'membership_plan', 'start_date', 'expiry_date', 'login_url'],
                'body_html' => '<div style="font-family:Inter,Arial,sans-serif;max-width:600px;margin:0 auto;color:#111827;line-height:1.6;">'
                    . '<h2 style="margin:0 0 12px;color:#0F172A;">Welcome to {{gym_name}}, {{member_name}}!</h2>'
                    . '<p>We are excited to have you train with us. Your membership has been set up and you are ready to get started.</p>'
                    . '<div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:16px;margin:18px 0;">'
                    . '<p style="margin:0 0 6px;"><strong>Membership Plan:</strong> {{membership_plan}}</p>'
                    . '<p style="margin:0 0 6px;"><strong>Start Date:</strong> {{start_date}}</p>'
                    . '<p style="margin:0;"><strong>Valid Until:</strong> {{expiry_date}}</p>'
                    . '</div>'
                    . '<p>You can view your membership, attendance, workout plans, and invoices anytime through your Member Portal:</p>'
                    . '<p style="margin:20px 0;"><a href="{{login_url}}" style="display:inline-block;background:#39E600;color:#0B0F17;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:8px;">Open Member Portal</a></p>'
                    . '<p style="color:#475569;font-size:13px;">See you on the floor,<br>Team {{gym_name}}</p>'
                    . '</div>',
            ],
            [
                'name' => 'Membership Validity Warning',
                'category' => 'Membership Expiry',
                'internal_description' => 'Reminds members before their membership plan expires so they renew on time.',
                'subject' => 'Reminder: Your {{membership_plan}} expires in {{days_remaining}} days',
                'preheader' => 'Renew your membership at {{gym_name}} to keep your training uninterrupted.',
                'status' => 'active',
                'variables' => ['member_name', 'gym_name', 'membership_plan', 'expiry_date', 'days_remaining', 'login_url'],
                'body_html' => '<div style="font-family:Inter,Arial,sans-serif;max-width:600px;margin:0 auto;color:#111827;line-height:1.6;">'
                    . '<h2 style="margin:0 0 12px;color:#0F172A;">Your Membership Is Expiring Soon</h2>'
                    . '<p>Hi {{member_name}},</p>'
                    . '<p>This is a friendly reminder that your <strong>{{membership_plan}}</strong> at <strong>{{gym_name}}</strong> will expire on <strong>{{expiry_date}}</strong> ({{days_remaining}} days remaining).</p>'
                    . '<div style="background:#FFFBEB;border:1px solid #FCD34D;border-radius:8px;padding:14px 16px;margin:18px 0;color:#92400E;">'
                    . 'Renew before <strong>{{expiry_date}}</strong> to maintain uninterrupted gym check-ins, class bookings, and coaching access.'
                    . '</div>'
                    . '<p>Visit the front desk or log in to your portal to renew your plan:</p>'
                    . '<p style="margin:20px 0;"><a href="{{login_url}}" style="display:inline-block;background:#39E600;color:#0B0F17;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:8px;">Renew Membership</a></p>'
                    . '<p style="color:#475569;font-size:13px;">Stay consistent,<br>Team {{gym_name}}</p>'
                    . '</div>',
            ],
            [
                'name' => 'Special Offers & Promotions',
                'category' => 'Custom Templates',
                'internal_description' => 'Share seasonal discounts, referral rewards, or renewal offers with members.',
                'subject' => 'Exclusive Member Offer: {{offer_title}} at {{gym_name}}',
                'preheader' => 'Use code {{discount_code}} before {{valid_until}} to claim your offer.',
                'status' => 'active',
                'variables' => ['member_name', 'gym_name', 'offer_title', 'discount_code', 'valid_until', 'login_url'],
                'body_html' => '<div style="font-family:Inter,Arial,sans-serif;max-width:600px;margin:0 auto;color:#111827;line-height:1.6;">'
                    . '<h2 style="margin:0 0 12px;color:#0F172A;">{{offer_title}}</h2>'
                    . '<p>Hi {{member_name}},</p>'
                    . '<p>As a valued member of <strong>{{gym_name}}</strong>, you have unlocked an exclusive limited-time offer.</p>'
                    . '<div style="background:#F0FDF4;border:1px dashed #22C55E;border-radius:8px;padding:16px;margin:18px 0;text-align:center;">'
                    . '<p style="margin:0 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:0.08em;color:#166534;">Promo Code</p>'
                    . '<p style="margin:0;font-size:22px;font-weight:700;letter-spacing:0.06em;color:#0F172A;">{{discount_code}}</p>'
                    . '<p style="margin:8px 0 0;font-size:13px;color:#334155;">Valid until <strong>{{valid_until}}</strong></p>'
                    . '</div>'
                    . '<p style="margin:20px 0;"><a href="{{login_url}}" style="display:inline-block;background:#39E600;color:#0B0F17;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:8px;">Claim Offer Now</a></p>'
                    . '<p style="color:#475569;font-size:13px;">Cheers,<br>Team {{gym_name}}</p>'
                    . '</div>',
            ],
        ];
    }

    protected function ensureDefaultTemplates(int $orgId): void
    {
        if (EmailTemplate::forOrganization($orgId)->count() > 0) {
            return;
        }

        foreach (self::defaultTemplates() as $tpl) {
            EmailTemplate::create($tpl + ['organization_id' => $orgId]);
        }
    }

    public function index(Request $request)
    {
        Gate::authorize('manage email templates');
        $orgId = $this->organizationId();
        $this->ensureDefaultTemplates($orgId);

        $query = EmailTemplate::forOrganization($orgId);
        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('subject', 'like', '%' . $search . '%');
            });
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('communication.email.templates', [
            'templates' => $query->orderByDesc('updated_at')->paginate(30)->withQueryString(),
            'categories' => self::CATEGORIES,
            'defaultPresets' => self::defaultTemplates(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('manage email templates');
        $data = $this->validated($request);
        $data['body_html'] = $this->renderer->sanitize($data['body_html']);
        $data['status'] = $data['status'] ?? 'active';
        $template = EmailTemplate::create($data + ['organization_id' => $this->organizationId()]);

        return response()->json(['success' => true, 'template' => $template]);
    }

    public function update(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int) $template->organization_id !== $this->organizationId(), 403);
        $data = $this->validated($request);
        $data['body_html'] = $this->renderer->sanitize($data['body_html']);
        $template->update($data);

        return response()->json(['success' => true, 'template' => $template->fresh()]);
    }

    public function duplicate(EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int) $template->organization_id !== $this->organizationId(), 403);
        $copy = $template->replicate();
        $copy->name = $template->name . ' (copy)';
        $copy->status = 'draft';
        $copy->save();

        return response()->json(['success' => true, 'template' => $copy]);
    }

    public function archive(EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int) $template->organization_id !== $this->organizationId(), 403);
        $template->forceFill(['status' => 'archived'])->save();

        return response()->json(['success' => true]);
    }

    public function preview(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int) $template->organization_id !== $this->organizationId(), 403);
        $variables = $request->input('variables', []);

        return response()->json([
            'subject' => $this->renderer->subject($template, $variables),
            'html' => $this->renderer->render($template, $variables),
            'text' => $this->renderer->plainText($this->renderer->render($template, $variables)),
        ]);
    }

    public function test(Request $request, EmailTemplate $template)
    {
        Gate::authorize('manage email templates');
        abort_if((int) $template->organization_id !== $this->organizationId(), 403);
        $recipient = $request->validate(['recipient' => ['required', 'email']])['recipient'];
        $wasDraft = $template->status !== 'active';
        if ($wasDraft) {
            $template->forceFill(['status' => 'active'])->save();
        }
        try {
            $result = $this->email->sendTemplate($template->organization_id, $recipient, $template->fresh(), $request->input('variables', []));

            return response()->json($result);
        } finally {
            if ($wasDraft) {
                $template->forceFill(['status' => 'draft'])->save();
            }
        }
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'internal_description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:998'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'sender_name' => ['nullable', 'string', 'max:255'],
            'sender_email' => ['nullable', 'email', 'max:255'],
            'reply_to_email' => ['nullable', 'email', 'max:255'],
            'body_html' => ['required', 'string'],
            'body_text' => ['nullable', 'string'],
            'footer' => ['nullable', 'string'],
            'variables' => ['nullable', 'array'],
            'status' => ['nullable', 'in:draft,active,archived'],
        ]);
    }
}
