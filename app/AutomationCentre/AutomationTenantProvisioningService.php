<?php

namespace App\AutomationCentre;

use App\Models\TenantProvisioning;
use App\Models\User;
use RuntimeException;

class AutomationTenantProvisioningService
{
    /**
     * Provision automation settings for a REAL mygym organisation.
     *
     * organization_id is NOT taken from untrusted payload. It must be an existing users.id.
     * Synthetic tenant ids / organization_id overrides are rejected.
     */
    public function provision(int $organizationId, array $data = []): TenantProvisioning
    {
        if ($organizationId <= 0 || preg_match('/synthetic|fake|test-org/i', (string) $organizationId)) {
            throw new RuntimeException('Invalid organization_id; synthetic tenants are not allowed.');
        }

        if (! User::whereKey($organizationId)->exists()) {
            throw new RuntimeException('organization_id must reference an existing organisation/user.');
        }

        $this->rejectSynthetic($data);

        $allowed = [
            'feature_flags',
            'notification_preferences',
            'crm_settings',
            'default_timezone_locale',
            'queue_prefix_rate_limit',
            'webhook_secrets_refs',
        ];

        $safe = array_intersect_key($data, array_flip($allowed));
        $safe = array_merge([
            'feature_flags' => [],
            'notification_preferences' => [],
            'crm_settings' => [],
            'default_timezone_locale' => ['timezone' => 'UTC', 'locale' => 'en'],
            'queue_prefix_rate_limit' => [],
            'webhook_secrets_refs' => [],
        ], $safe);

        return TenantProvisioning::updateOrCreate(
            ['organization_id' => $organizationId],
            ['organization_id' => $organizationId] + $safe
        );
    }

    protected function rejectSynthetic(array $data): void
    {
        $forbidden = [
            'organization_id', 'organizationId', 'tenant_id', 'tenantId',
            'id', 'synthetic', 'is_synthetic', 'synthetic_tenant',
            'synthetic_tenant_id', 'fake_organization_id', 'test_organization_id',
        ];

        foreach ($forbidden as $key) {
            if (array_key_exists($key, $data)) {
                throw new RuntimeException("Refusing to override {$key}; organisation is resolved server-side.");
            }
        }
    }
}
