<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\CommunicationLog;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsAppWebhookController extends Controller
{
    // GET https://fyt.grekam.in/api/whatsapp/webhook
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $account = WhatsAppAccount::whereNotNull('webhook_verify_token')->get()->first(function ($a) use ($token) {
            $stored = $a->webhook_verify_token;
            try { if (str_starts_with($stored, 'eyJ') || strlen($stored) > 80) $stored = Crypt::decryptString($stored); } catch (\Throwable) {}
            return hash_equals((string) $stored, (string) $token);
        });

        if ($mode === 'subscribe' && $account) {
            $account->forceFill(['connection_status' => 'webhook_connected'])->save();
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }
        abort(403);
    }

    // POST https://fyt.grekam.in/api/whatsapp/webhook
    public function receive(Request $request)
    {
        $raw = $request->getContent();
        $json = $request->json()->all();

        // Process entries; verify signature per matched account before trusting organisation.
        foreach (($json['entry'] ?? []) as $entry) {
            $wabaId = (string) ($entry['id'] ?? '');
            foreach (($entry['changes'] ?? []) as $change) {
                $value = $change['value'] ?? [];
                $phoneNumberId = (string) ($value['metadata']['phone_number_id'] ?? '');
                $account = $this->accountForWebhook($wabaId, $phoneNumberId);

                // Meta X-Hub-Signature-256: sha256=<hex HMAC(rawBody, app_secret)>
                if (! $this->validSignature($request, $raw, $account)) return response('Invalid signature', 403);

                DB::transaction(function () use ($change, $value, $account, $wabaId, $phoneNumberId) {
                    $eventType = $change['field'] ?? 'unknown';
                    $providerEventId = $this->eventId($change, $value);
                    $event = WhatsAppWebhookEvent::firstOrCreate(
                        ['organization_id' => $account?->organization_id, 'provider_event_id' => $providerEventId],
                        [
                            'organization_id' => $account?->organization_id,
                            'whatsapp_account_id' => $account?->id,
                            'event_type' => $eventType,
                            'payload' => $change,
                        ]
                    );
                    if (! $event->wasRecentlyCreated) return;

                    if ($eventType === 'message_template_status_update') $this->templateStatus($account, $change);
                    foreach (($value['statuses'] ?? []) as $status) $this->statusUpdate($account, $status);
                    foreach (($value['messages'] ?? []) as $message) $this->incomingMessage($account, $value, $message);
                    $event->forceFill(['processed_at' => now()])->save();
                });
            }
        }

        return response()->json(['success' => true], 200);
    }

    protected function accountForWebhook(string $wabaId, string $phoneNumberId): ?WhatsAppAccount
    {
        // organisation is resolved from stored verified account mapping, never untrusted payload organization_id
        return WhatsAppAccount::where('phone_number_id', $phoneNumberId)
            ->when($wabaId !== '', fn ($q) => $q->where('waba_id', $wabaId))->first();
    }

    protected function validSignature(Request $request, string $raw, ?WhatsAppAccount $account): bool
    {
        $header = $request->header('X-Hub-Signature-256', '');
        if (! str_starts_with($header, 'sha256=')) return false;
        $secret = $account ? $this->appSecret($account) : null;
        if (! $secret) return false;
        $expected = 'sha256='.hash_hmac('sha256', $raw, $secret);
        return hash_equals($expected, $header);
    }

    protected function appSecret(WhatsAppAccount $account): ?string
    {
        $cred = \App\Models\WhatsAppCredential::where('whatsapp_account_id',$account->id)->where('credential_type','app_secret')->first();
        if (! $cred) return null;
        try { return Crypt::decryptString($cred->encrypted_value); } catch (\Throwable) { return null; }
    }

    protected function eventId(array $change, array $value): string
    {
        if (! empty($value['statuses'][0]['id'])) return $value['statuses'][0]['id'].':'.($value['statuses'][0]['status'] ?? '');
        if (! empty($value['messages'][0]['id'])) return 'message:'.$value['messages'][0]['id'];
        if (! empty($change['value']['id'])) return (string) $change['value']['id'];
        return hash('sha256', json_encode($change));
    }

    protected function templateStatus(?WhatsAppAccount $account, array $change): void
    {
        if (! $account) return;
        $value = $change['value'] ?? $change;
        $name = $value['message_template_name'] ?? $value['name'] ?? null;
        $language = $value['message_template_language'] ?? $value['language'] ?? null;
        $status = strtoupper($value['message_template_status'] ?? $value['status'] ?? 'UNKNOWN');
        WhatsAppTemplate::where('organization_id',$account->organization_id)->where('whatsapp_account_id',$account->id)
            ->where('name',$name)->when($language, fn($q)=>$q->where('language',$language))->update(['status'=>$status, 'synced_at'=>now()]);
    }

    protected function statusUpdate(?WhatsAppAccount $account, array $status): void
    {
        $id = $status['id'] ?? null;
        if (! $id) return;
        $map = ['sent'=>'sent','delivered'=>'delivered','read'=>'read','failed'=>'failed'];
        $new = $map[$status['status'] ?? ''] ?? null;
        if (! $new) return;
        $timestamp = isset($status['timestamp']) ? \Carbon\Carbon::createFromTimestamp((int)$status['timestamp']) : now();
        $message = WhatsAppMessage::where('provider_message_id',$id)->when($account, fn($q)=>$q->where('organization_id',$account->organization_id))->first();
        if (! $message) return;
        $patch = ['status'=>$new];
        if ($new==='sent') $patch['sent_at']=$timestamp;
        if ($new==='delivered') $patch['delivered_at']=$timestamp;
        if ($new==='read') $patch['read_at']=$timestamp;
        if ($new==='failed') { $patch['failed_at']=$timestamp; $patch['error']=json_encode($status['errors'] ?? []); }
        $message->forceFill($patch)->save();
        CommunicationLog::create([
            'organization_id'=>$message->organization_id,'channel'=>'whatsapp','recipient'=>$message->recipient,'recipient_id'=>$message->recipient_id,
            'template_id'=>$message->whatsapp_template_id,'automation_execution_id'=>$message->automation_execution_id,'provider_message_id'=>$id,
            'status'=>$new,'occurred_at'=>$timestamp,
        ]);
    }

    protected function incomingMessage(?WhatsAppAccount $account, array $value, array $message): void
    {
        if (! $account) return;
        $from = preg_replace('/[^0-9]/','',$message['from'] ?? '');
        $recipient = '+'.$from;
        $contactName = $value['contacts'][0]['profile']['name'] ?? null;
        $window = isset($message['timestamp']) ? \Carbon\Carbon::createFromTimestamp((int)$message['timestamp'])->addHours(24) : now()->addHours(24);
        $conversation = WhatsAppConversation::updateOrCreate(
            ['organization_id'=>$account->organization_id,'whatsapp_account_id'=>$account->id,'recipient'=>$recipient],
            ['organization_id'=>$account->organization_id,'whatsapp_account_id'=>$account->id,'recipient'=>$recipient,'contact_name'=>$contactName,'last_message_at'=>now(),'window_expires_at'=>$window]
        );
        $conversation->increment('unread_count');

        WhatsAppMessage::firstOrCreate(['provider_message_id'=>$message['id'] ?? null], [
            'organization_id'=>$account->organization_id,'whatsapp_account_id'=>$account->id,'whatsapp_conversation_id'=>$conversation->id,
            'provider_message_id'=>$message['id'] ?? null,'recipient'=>$recipient,'direction'=>'inbound','status'=>'received','payload'=>$message,
        ]);
        CommunicationLog::create(['organization_id'=>$account->organization_id,'channel'=>'whatsapp','recipient'=>$recipient,'status'=>'received','payload'=>$message,'occurred_at'=>now()]);
        // Incoming messages are stored; no unbounded automatic reply loop.
    }
}
