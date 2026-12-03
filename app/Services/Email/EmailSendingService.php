<?php

namespace App\Services\Email;

use App\Models\CommunicationLog;
use App\Models\EmailMessage;
use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class EmailSendingService
{
    public function __construct(protected EmailTemplateRenderer $renderer) {}

    public function sendTemplate(int $organizationId, string $recipient, EmailTemplate $template, array $variables = [], ?int $recipientId = null, ?string $automationExecutionId = null): array
    {
        if ($template->organization_id != $organizationId) throw new RuntimeException('Email template does not belong to this organisation.');
        if ($template->status !== 'active') throw new RuntimeException('Email template is not active.');
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid email recipient.');
        if ($this->renderer->isSuppressed($organizationId, $recipient)) throw new RuntimeException('Recipient is suppressed/unsubscribed.');

        $subject = $this->renderer->subject($template, $variables);
        $html = $this->renderer->render($template, $variables);
        $text = $template->body_text ? $this->renderer->replaceVariables($template->body_text, $variables) : $this->renderer->plainText($html);
        $fromEmail = $template->sender_email ?: null;
        $fromName = $template->sender_name ?: null;

        $message = EmailMessage::create([
            'organization_id' => $organizationId,
            'email_template_id' => $template->id,
            'automation_execution_id' => $automationExecutionId,
            'recipient' => $recipient,
            'recipient_id' => $recipientId,
            'subject' => $subject,
            'status' => 'processing',
            'payload' => ['subject' => $subject, 'html' => $html, 'text' => $text, 'variables' => $variables],
            'queued_at' => now(),
        ]);

        try {
            $mail = Mail::raw($text, function ($m) use ($recipient, $subject, $html, $fromEmail, $fromName) {
                $m->to($recipient)->subject($subject);
                if ($fromEmail) $m->from($fromEmail, $fromName ?: null);
                $m->html($html); // Laravel mailable raw + html alternative
            });

            $message->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            CommunicationLog::create([
                'organization_id' => $organizationId,
                'channel' => 'email',
                'recipient' => $recipient,
                'recipient_id' => $recipientId,
                'template_id' => $template->id,
                'automation_execution_id' => $automationExecutionId,
                'provider_message_id' => null,
                'status' => 'sent', // not 'delivered' unless provider webhook proves it
                'occurred_at' => now(),
            ]);
            return ['success' => true, 'message_id' => $message->id];
        } catch (\Throwable $e) {
            $message->forceFill(['status' => 'failed', 'error' => $e->getMessage(), 'failed_at' => now()])->save();
            throw $e;
        }
    }
}
