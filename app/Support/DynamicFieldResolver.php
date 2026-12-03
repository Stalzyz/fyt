<?php

namespace App\Support;

use App\Models\User;

class DynamicFieldResolver
{
    public function context(int $organizationId, array $payload, ?int $recipientId, array $definition = []): array
    {
        $member = $recipientId ? User::find($recipientId) : null;
        $org = User::find($organizationId);
        $settings = function_exists('settings') ? settings($organizationId) : [];

        return array_merge($payload, [
            'organization_id' => $organizationId,
            'recipient_id' => $recipientId,
            'organization' => ['id'=>$organizationId, 'gym_name'=>$org?->name, 'name'=>$org?->name],
            'outlet' => ['id'=>$definition['outlet_id'] ?? null, 'name'=>null], // mygym has no outlets module
            'member' => $member ? $member->toArray() : ($payload['member'] ?? []),
            'member_name' => $member?->name ?? data_get($payload,'member.name') ?? data_get($payload,'name'),
            'member_first_name' => $member ? explode(' ', $member->name)[0] : null,
            'member_last_name' => $member ? (explode(' ', $member->name)[1] ?? null) : null,
            'member_id' => $member?->id,
            'member_email' => $member?->email,
            'member_phone' => $member?->phone_number,
            'gym_name' => $settings['company_name'] ?? $org?->name ?? 'mygym',
            'gym_phone' => $settings['company_phone'] ?? null,
            'gym_email' => $settings['company_email'] ?? null,
            'gym_address' => $settings['company_address'] ?? null,
            'gym_logo' => $settings['company_logo'] ?? null,
            'website' => config('app.url'),
            'membership_plan' => data_get($payload,'membership_plan') ?? data_get($payload,'membership.title'),
            'membership_start_date' => data_get($payload,'membership_start_date') ?? data_get($payload,'membership.membership_start_date'),
            'membership_expiry_date' => data_get($payload,'membership_expiry_date') ?? data_get($payload,'membership.membership_expiry_date'),
            'membership_amount' => data_get($payload,'membership_amount') ?? data_get($payload,'membership.amount'),
            'outstanding_balance' => data_get($payload,'outstanding_balance', 0),
            'invoice_number' => data_get($payload,'invoice_number') ?? data_get($payload,'invoice.invoice_number'),
            'payment_link' => data_get($payload,'payment_link'),
            'trainer_name' => data_get($payload,'trainer_name') ?? data_get($payload,'trainer.name'),
            'outlet_name' => null,
        ]);
    }

    // WhatsApp uses numeric {{1}}; email uses named {{var}}. Both resolve from actual mygym fields.
    public function mapVariables(array $mapping, array $context): array
    {
        $out = ['body' => [], 'header' => [], 'header_media' => null, 'buttons' => []];
        foreach ($mapping as $key => $value) {
            $resolved = $this->resolveMapping($value, $context);
            if (is_numeric($key)) $out['body'][(int) $key] = $resolved;
            elseif (in_array($key, ['header_media','buttons'], true)) $out[$key] = $resolved;
            elseif (str_starts_with((string) $key, 'header')) $out['header'][] = $resolved;
            else $out['body'][] = $resolved;
        }
        // named email variables
        foreach ($mapping as $key => $value) if (! is_numeric($key)) $out[$key] = $this->resolveMapping($value, $context);
        return $out;
    }

    protected function resolveMapping(mixed $value, array $context): mixed
    {
        if (is_array($value)) {
            if (isset($value['field'])) return data_get($context, $value['field'], $value['fallback'] ?? '');
            return $value;
        }
        if (is_string($value) && str_starts_with($value, 'field:')) return data_get($context, substr($value, 6), '');
        return $value;
    }
}
