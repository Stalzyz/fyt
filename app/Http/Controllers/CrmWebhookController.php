<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmWebhookController extends Controller
{
    protected function corsHeaders(): array
    {
        return [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Accept, X-Requested-With, Authorization',
        ];
    }

    protected function verifyOrgToken(int $orgId, string $token): bool
    {
        if ($orgId <= 0 || empty($token)) {
            return false;
        }

        $stored = DB::table('settings')
            ->where('parent_id', $orgId)
            ->where('name', 'crm_webhook_token')
            ->value('value');

        return !empty($stored) && hash_equals((string) $stored, $token);
    }

    protected function createLead(int $orgId, array $fields, string $defaultSource): Contact
    {
        $name = trim((string) ($fields['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) (($fields['first_name'] ?? '') . ' ' . ($fields['last_name'] ?? '')));
        }
        if ($name === '') {
            $name = $fields['email'] ?? $fields['phone'] ?? 'Website Lead';
        }

        $source = trim((string) ($fields['source'] ?? '')) ?: $defaultSource;
        $subject = trim((string) ($fields['subject'] ?? '')) ?: ($source . ' Enquiry');
        $message = trim((string) ($fields['message'] ?? $fields['notes'] ?? ''));

        return Contact::create([
            'name' => mb_substr($name, 0, 255),
            'email' => mb_substr(trim((string) ($fields['email'] ?? '')), 0, 255),
            'contact_number' => mb_substr(trim((string) ($fields['phone'] ?? $fields['phone_number'] ?? '')), 0, 50),
            'subject' => mb_substr($subject, 0, 255),
            'message' => $message !== '' ? $message : ('Captured automatically via ' . $source),
            'parent_id' => $orgId,
            'status' => 'new',
            'source' => mb_substr($source, 0, 100),
        ]);
    }

    // 1. Custom Website Form / Generic Webhook (HTML, WordPress, Zapier, Make)
    public function website(Request $request, int $orgId, string $token)
    {
        if ($request->isMethod('options')) {
            return response('', 204, $this->corsHeaders());
        }

        if (!$this->verifyOrgToken($orgId, $token)) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook token.'], 403, $this->corsHeaders());
        }

        $payload = $request->all();
        if (empty($payload['name']) && empty($payload['email']) && empty($payload['phone']) && empty($payload['phone_number'])) {
            return response()->json(['success' => false, 'message' => 'Please provide at least name, email, or phone.'], 422, $this->corsHeaders());
        }

        $contact = $this->createLead($orgId, $payload, 'Website Form');

        return response()->json([
            'success' => true,
            'enquiry_id' => $contact->id,
            'message' => 'Lead received and added to CRM.',
        ], 201, $this->corsHeaders());
    }

    // 2. Meta (Facebook / Instagram) Lead Ads Webhook (GET challenge + POST lead intake)
    public function meta(Request $request, int $orgId, string $token)
    {
        if ($request->isMethod('options')) {
            return response('', 204, $this->corsHeaders());
        }

        // Meta Webhook verification handshake (GET ?hub.mode=subscribe&hub.verify_token=...&hub.challenge=...)
        if ($request->isMethod('get')) {
            $verifyToken = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token') ?? '');
            $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? '');
            if ($this->verifyOrgToken($orgId, $token) && hash_equals($token, $verifyToken)) {
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }

            return response('Forbidden', 403);
        }

        if (!$this->verifyOrgToken($orgId, $token)) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook token.'], 403, $this->corsHeaders());
        }

        $payload = $request->all();
        $createdIds = [];

        // Support direct Meta Leadgen field_data array OR flat mapped payload (Zapier / Make / Pabbly)
        if (!empty($payload['field_data']) && is_array($payload['field_data'])) {
            $mapped = [];
            foreach ($payload['field_data'] as $item) {
                $k = strtolower((string) ($item['name'] ?? ''));
                $v = is_array($item['values'] ?? null) ? ($item['values'][0] ?? '') : ($item['value'] ?? '');
                if (in_array($k, ['full_name', 'name'], true)) $mapped['name'] = $v;
                elseif ($k === 'first_name') $mapped['first_name'] = $v;
                elseif ($k === 'last_name') $mapped['last_name'] = $v;
                elseif ($k === 'email') $mapped['email'] = $v;
                elseif (in_array($k, ['phone_number', 'phone', 'mobile'], true)) $mapped['phone'] = $v;
            }
            $mapped['source'] = 'Meta Lead Ads';
            $mapped['subject'] = 'Meta Lead Ad' . (!empty($payload['ad_name']) ? ' — ' . $payload['ad_name'] : '');
            $createdIds[] = $this->createLead($orgId, $mapped, 'Meta Lead Ads')->id;
        } elseif (!empty($payload['entry']) && is_array($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                foreach (($entry['changes'] ?? []) as $change) {
                    $val = $change['value'] ?? [];
                    $leadId = $val['leadgen_id'] ?? null;
                    $formId = $val['form_id'] ?? null;
                    $createdIds[] = $this->createLead($orgId, [
                        'name' => $val['full_name'] ?? ('Meta Lead #' . ($leadId ?: 'New')),
                        'email' => $val['email'] ?? '',
                        'phone' => $val['phone_number'] ?? '',
                        'source' => 'Meta Lead Ads',
                        'subject' => 'Meta Lead Ads Submission',
                        'message' => 'Leadgen ID: ' . ($leadId ?: 'N/A') . ' | Form ID: ' . ($formId ?: 'N/A'),
                    ], 'Meta Lead Ads')->id;
                }
            }
        } else {
            $createdIds[] = $this->createLead($orgId, $payload + ['source' => 'Meta Lead Ads'], 'Meta Lead Ads')->id;
        }

        return response()->json([
            'success' => true,
            'created' => count($createdIds),
            'enquiry_ids' => $createdIds,
        ], 200, $this->corsHeaders());
    }

    // 3. Google Ads Lead Form Extension Webhook
    public function google(Request $request, int $orgId, string $token)
    {
        if ($request->isMethod('options')) {
            return response('', 204, $this->corsHeaders());
        }

        if (!$this->verifyOrgToken($orgId, $token)) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook token.'], 403, $this->corsHeaders());
        }

        $payload = $request->all();

        // If google_key is supplied by Google Ads, verify it matches the organisation's token
        if (!empty($payload['google_key']) && !hash_equals($token, (string) $payload['google_key'])) {
            return response()->json(['success' => false, 'message' => 'Invalid google_key.'], 403, $this->corsHeaders());
        }

        $mapped = [
            'source' => 'Google Ads',
            'subject' => 'Google Ads Lead Form' . (!empty($payload['campaign_id']) ? ' (Campaign ' . $payload['campaign_id'] . ')' : ''),
        ];

        $notes = [];
        if (!empty($payload['user_column_data']) && is_array($payload['user_column_data'])) {
            foreach ($payload['user_column_data'] as $col) {
                $colId = strtoupper((string) ($col['column_id'] ?? ''));
                $val = (string) ($col['string_value'] ?? '');
                if ($colId === 'FULL_NAME') $mapped['name'] = $val;
                elseif ($colId === 'FIRST_NAME') $mapped['first_name'] = $val;
                elseif ($colId === 'LAST_NAME') $mapped['last_name'] = $val;
                elseif ($colId === 'EMAIL') $mapped['email'] = $val;
                elseif ($colId === 'PHONE_NUMBER') $mapped['phone'] = $val;
                elseif ($val !== '') $notes[] = ($col['column_name'] ?? $colId) . ': ' . $val;
            }
            if (!empty($notes)) {
                $mapped['message'] = implode(' | ', $notes);
            }
        } else {
            $mapped = array_merge($payload, $mapped);
        }

        $contact = $this->createLead($orgId, $mapped, 'Google Ads');

        return response()->json([
            'success' => true,
            'enquiry_id' => $contact->id,
            'message' => 'Google Ads lead received and added to CRM.',
        ], 200, $this->corsHeaders());
    }
}
