<?php

namespace App\Services\WhatsApp;

use App\Models\CommunicationConsent;
use App\Models\CommunicationLog;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppCredential;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateComponent;
use App\Models\WhatsAppTemplateSyncLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MetaWhatsAppService
{
    public function account(int|string $organizationId): WhatsAppAccount
    {
        $account = WhatsAppAccount::forOrganization($organizationId)
            ->whereNotNull('waba_id')->whereNotNull('phone_number_id')->latest()->first();

        if (! $account) {
            throw new RuntimeException('WhatsApp Cloud API is not configured for this organisation.');
        }

        return $account;
    }

    public function credential(WhatsAppAccount $account, string $type = 'access_token'): ?string
    {
        $credential = WhatsAppCredential::forOrganization($account->organization_id)
            ->where('whatsapp_account_id', $account->id)->where('credential_type', $type)->first();

        if (! $credential) return null;
        return Crypt::decryptString($credential->encrypted_value);
    }

    public function storeCredential(WhatsAppAccount $account, string $value, string $type = 'access_token'): void
    {
        $encrypted = Crypt::encryptString($value);
        WhatsAppCredential::updateOrCreate(
            ['whatsapp_account_id' => $account->id, 'credential_type' => $type, 'organization_id' => $account->organization_id],
            ['organization_id' => $account->organization_id, 'encrypted_value' => $encrypted]
        );
    }

    public function graphBase(WhatsAppAccount $account): string
    {
        $version = trim($account->graph_api_version ?: 'v20.0');
        return rtrim('https://graph.facebook.com', '/').'/'.$version;
    }

    protected function client(WhatsAppAccount $account)
    {
        $token = $this->credential($account, 'access_token');
        if (empty($token)) {
            throw new RuntimeException('Meta access token is missing. Connect WhatsApp with a valid system-user/permanent token.');
        }

        return Http::withToken($token)->acceptJson()->asJson()->timeout(30)->retry(3, 500, throw: false);
    }

    public function verifyConnection(WhatsAppAccount $account): array
    {
        $response = $this->client($account)->get($this->graphBase($account).'/'.$account->phone_number_id, [
            'fields' => 'id,display_phone_number,verified_name,quality_rating,platform_type,code_verification_status,name_status',
        ]);

        if (! $response->successful()) {
            $account->forceFill(['connection_status' => $this->statusForError($response->status())])->save();
            throw new RuntimeException($this->metaError($response->json(), 'Unable to verify Meta WhatsApp phone number.'));
        }

        $data = $response->json();
        $account->forceFill([
            'business_phone_number' => $data['display_phone_number'] ?? $account->business_phone_number,
            'business_display_name' => $data['verified_name'] ?? $account->business_display_name,
            'connection_status' => 'connected',
            'last_verified_at' => now(),
        ])->save();

        return $data;
    }

    public function fetchWabaDetails(WhatsAppAccount $account): array
    {
        $response = $this->client($account)->get($this->graphBase($account).'/'.$account->waba_id, [
            'fields' => 'id,name,currency,timezone_id,message_template_namespace',
        ]);

        if (! $response->successful()) throw new RuntimeException($this->metaError($response->json(), 'Unable to retrieve WABA details.'));
        return $response->json();
    }

    public function syncTemplates(WhatsAppAccount $account): array
    {
        $log = WhatsAppTemplateSyncLog::create([
            'organization_id' => $account->organization_id,
            'whatsapp_account_id' => $account->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $templates = [];
            $next = $this->graphBase($account).'/'.$account->waba_id.'/message_templates';
            $params = ['limit' => 100];

            while ($next) {
                $response = $this->client($account)->get($next, $params);
                if (! $response->successful()) throw new RuntimeException($this->metaError($response->json(), 'Meta template synchronisation failed.'));

                $json = $response->json();
                foreach (($json['data'] ?? []) as $meta) $templates[] = $meta;

                $next = $json['paging']['next'] ?? null; // real pagination; never assume one page
                $params = []; // next URL already contains cursor
            }

            $synced = DB::transaction(function () use ($account, $templates) {
                $count = 0;
                foreach ($templates as $meta) {
                    $template = WhatsAppTemplate::updateOrCreate(
                        [
                            'organization_id' => $account->organization_id,
                            'whatsapp_account_id' => $account->id,
                            'name' => $meta['name'],
                            'language' => $meta['language'] ?? 'en',
                        ],
                        [
                            'organization_id' => $account->organization_id,
                            'whatsapp_account_id' => $account->id,
                            'external_id' => $meta['id'] ?? null,
                            'category' => strtoupper($meta['category'] ?? 'UNKNOWN'),
                            'status' => strtoupper($meta['status'] ?? 'UNKNOWN'),
                            'components' => $meta['components'] ?? [],
                            'header_type' => $this->headerType($meta['components'] ?? []),
                            'body' => $this->bodyText($meta['components'] ?? []),
                            'footer' => $this->footerText($meta['components'] ?? []),
                            'buttons' => $this->buttons($meta['components'] ?? []),
                            'meta_updated_at' => isset($meta['updated_time']) ? date('Y-m-d H:i:s', strtotime($meta['updated_time'])) : null,
                            'synced_at' => now(),
                        ]
                    );

                    WhatsAppTemplateComponent::where('whatsapp_template_id', $template->id)->delete();
                    foreach (($meta['components'] ?? []) as $component) {
                        WhatsAppTemplateComponent::create([
                            'organization_id' => $account->organization_id,
                            'whatsapp_template_id' => $template->id,
                            'component_type' => strtoupper($component['type'] ?? 'BODY'),
                            'format' => $component['format'] ?? null,
                            'text' => $component['text'] ?? null,
                            'example' => $component['example'] ?? null,
                            'buttons' => $component['buttons'] ?? null,
                            'variables' => $this->variablesFor($component),
                        ]);
                    }
                    $count++;
                }
                return $count;
            });

            $counts = WhatsAppTemplate::forOrganization($account->organization_id)->where('whatsapp_account_id', $account->id)
                ->selectRaw("SUM(status='APPROVED') approved, SUM(status='REJECTED') rejected, SUM(status='PENDING') pending")->first();

            $account->forceFill([
                'last_template_synced_at' => now(),
                'approved_template_count' => (int) ($counts->approved ?? 0),
                'rejected_template_count' => (int) ($counts->rejected ?? 0),
                'pending_template_count' => (int) ($counts->pending ?? 0),
            ])->save();

            $log->forceFill(['status' => 'success', 'templates_synced' => $synced, 'completed_at' => now()])->save();
            return ['success' => true, 'templates_synced' => $synced];
        } catch (\Throwable $e) {
            $log->forceFill(['status' => 'failed', 'error' => $e->getMessage(), 'completed_at' => now()])->save();
            Log::warning('WhatsApp template sync failed', ['organization_id' => $account->organization_id, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function sendTemplateMessage(WhatsAppAccount $account, string $to, WhatsAppTemplate $template, array $variables = [], ?string $idempotencyKey = null, ?string $recipientType = null, ?int $recipientId = null, ?string $automationExecutionId = null): array
    {
        if ($template->organization_id != $account->organization_id || $template->whatsapp_account_id != $account->id) {
            throw new RuntimeException('Template does not belong to this organisation/account.');
        }
        if (strtoupper($template->status) !== 'APPROVED') {
            throw new RuntimeException('Only Meta-approved WhatsApp templates may be used for outbound template messages.');
        }
        if ($template->category === 'MARKETING' && ! $this->hasConsent($account->organization_id, $this->e164($to), 'marketing')) {
            throw new RuntimeException('Marketing WhatsApp consent is missing.');
        }

        $to = $this->e164($to);
        if ($to === '') throw new RuntimeException('Recipient phone number is not valid E.164.');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template->name,
                'language' => ['code' => $template->language],
                'components' => $this->constructComponents($template, $variables),
            ],
        ];

        $message = WhatsAppMessage::create([
            'organization_id' => $account->organization_id,
            'whatsapp_account_id' => $account->id,
            'whatsapp_template_id' => $template->id,
            'automation_execution_id' => $automationExecutionId,
            'recipient' => $to,
            'recipient_id' => $recipientId,
            'direction' => 'outbound',
            'status' => 'processing',
            'payload' => $payload,
            'queued_at' => now(),
        ]);

        try {
            $response = $this->client($account)->post($this->graphBase($account).'/'.$account->phone_number_id.'/messages', $payload);
            $json = $response->json();
            if (! $response->successful()) throw new RuntimeException($this->metaError($json, 'Meta WhatsApp send failed.'));

            $providerId = $json['messages'][0]['id'] ?? null;
            $message->forceFill(['provider_message_id' => $providerId, 'response' => $json, 'status' => 'sent', 'sent_at' => now()])->save();
            CommunicationLog::create([
                'organization_id' => $account->organization_id,
                'channel' => 'whatsapp',
                'recipient' => $to,
                'recipient_id' => $recipientId,
                'template_id' => $template->id,
                'automation_execution_id' => $automationExecutionId,
                'provider_message_id' => $providerId,
                'status' => 'sent', // provider 'delivered/read' arrives via webhook; never invent it
                'payload' => $payload,
                'occurred_at' => now(),
            ]);
            return ['success' => true, 'provider_message_id' => $providerId, 'response' => $json];
        } catch (\Throwable $e) {
            $message->forceFill(['status' => 'failed', 'error' => $e->getMessage(), 'failed_at' => now()])->save();
            throw $e;
        }
    }

    public function constructComponents(WhatsAppTemplate $template, array $variables): array
    {
        $components = [];
        $raw = is_array($template->components) ? $template->components : [];
        $n = 0;

        foreach ($raw as $component) {
            $type = strtoupper($component['type'] ?? '');
            if ($type === 'HEADER') {
                $format = strtoupper($component['format'] ?? 'TEXT');
                $values = $variables['header'] ?? [];
                if ($format === 'TEXT' && ! empty($component['text'])) {
                    $params = $this->textParameters($component['text'], $values);
                    if ($params) $components[] = ['type' => 'header', 'parameters' => $params];
                } elseif (in_array($format, ['IMAGE','VIDEO','DOCUMENT'], true)) {
                    $media = $variables['header_media'] ?? null;
                    if ($media) {
                        $param = ['type' => strtolower($format)];
                        $param[strtolower($format)] = is_array($media) ? $media : ['link' => $media];
                        $components[] = ['type' => 'header', 'parameters' => [$param]];
                    }
                }
            } elseif ($type === 'BODY') {
                $values = $variables['body'] ?? [];
                $params = $this->textParameters($component['text'] ?? '', $values);
                if ($params) $components[] = ['type' => 'body', 'parameters' => $params];
            } elseif ($type === 'BUTTONS') {
                foreach (($component['buttons'] ?? []) as $button) {
                    $n++;
                    $subType = strtolower($button['type'] ?? 'quick_reply');
                    $values = $variables['buttons'][$n - 1] ?? [];
                    if ($subType === 'quick_reply') {
                        $components[] = ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => (string) ($n - 1), 'parameters' => [['type' => 'payload', 'payload' => (string) ($values['payload'] ?? $values ?? $button['text'] ?? 'OK')]]];
                    } elseif ($subType === 'url') {
                        $suffix = $values['url_suffix'] ?? null;
                        if ($suffix !== null) $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => (string) ($n - 1), 'parameters' => [['type' => 'text', 'text' => (string) $suffix]]];
                    } elseif ($subType === 'phone_number' || $subType === 'copy_code') {
                        if ($subType === 'copy_code') $components[] = ['type' => 'button', 'sub_type' => 'copy_code', 'index' => (string) ($n - 1), 'parameters' => [['type' => 'coupon_code', 'coupon_code' => (string) ($values['coupon_code'] ?? '')]]];
                    }
                }
            }
        }
        return $components;
    }

    protected function textParameters(string $text, array $values): array
    {
        preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $text, $matches);
        $keys = $matches[1] ?? [];
        $params = [];
        foreach ($keys as $key) {
            $v = $values[(int) $key - 1] ?? $values[$key] ?? null;
            if ($v === null) throw new RuntimeException("Missing required WhatsApp template variable {{" . $key . "}}.");
            $params[] = ['type' => 'text', 'text' => (string) $v];
        }
        return $params;
    }

    public function canSendFreeForm(WhatsAppAccount $account, string $recipient): bool
    {
        $conversation = \App\Models\WhatsAppConversation::forOrganization($account->organization_id)
            ->where('whatsapp_account_id', $account->id)->where('recipient', $this->e164($recipient))->latest()->first();
        return $conversation && $conversation->window_expires_at && $conversation->window_expires_at->isFuture();
    }

    public function e164(string $phone): string
    {
        $phone = trim($phone);
        $phone = preg_replace('/[\s\-\.\(\)]+/', '', $phone);
        if (str_starts_with($phone, '00')) $phone = '+'.substr($phone, 2);
        if ($phone !== '' && ! str_starts_with($phone, '+')) $phone = '+'.$phone;
        $digits = substr($phone, 1);
        if (! ctype_digit($digits) || strlen($digits) < 8 || strlen($digits) > 15) return '';
        return $phone;
    }

    protected function hasConsent(int $organizationId, string $recipient, string $category): bool
    {
        return CommunicationConsent::forOrganization($organizationId)
            ->where('channel','whatsapp')->where('category',$category)->where('recipient',$recipient)->where('consented',true)->whereNull('revoked_at')->exists();
    }

    protected function headerType(array $components): string
    {
        foreach ($components as $c) if (strtoupper($c['type'] ?? '') === 'HEADER') return strtoupper($c['format'] ?? 'TEXT');
        return 'NONE';
    }
    protected function bodyText(array $components): ?string { foreach ($components as $c) if (strtoupper($c['type'] ?? '') === 'BODY') return $c['text'] ?? null; return null; }
    protected function footerText(array $components): ?string { foreach ($components as $c) if (strtoupper($c['type'] ?? '') === 'FOOTER') return $c['text'] ?? null; return null; }
    protected function buttons(array $components): array { foreach ($components as $c) if (strtoupper($c['type'] ?? '') === 'BUTTONS') return $c['buttons'] ?? []; return []; }
    protected function variablesFor(array $component): array
    {
        preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $component['text'] ?? '', $m);
        return array_values($m[1] ?? []);
    }
    protected function statusForError(int $status): string
    {
        if ($status === 401 || $status === 403) return 'permission_error';
        return 'authentication_failed';
    }
    protected function metaError(?array $json, string $fallback): string
    {
        return $json['error']['message'] ?? $json['message'] ?? $fallback;
    }
}
