<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\McpApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BengridMcpServerTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeOwner(string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'type' => 'owner',
            'parent_id' => 1,
            'is_active' => 1,
        ]);
    }

    public function test_mcp_discovery_and_unauthorized_rejection(): void
    {
        $this->getJson('/mcp')
            ->assertOk()
            ->assertJsonPath('name', 'bengrid-mcp')
            ->assertJsonPath('transport', 'streamable_http');

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertStatus(401);
    }

    public function test_mcp_full_lifecycle_and_strict_tenant_isolation(): void
    {
        $gymA = $this->makeOwner('Gym Alpha', 'alpha.' . uniqid() . '@example.com');
        $gymB = $this->makeOwner('Gym Beta', 'beta.' . uniqid() . '@example.com');

        // Seed a lead strictly in Gym B
        Contact::create([
            'parent_id' => $gymB->id,
            'name' => 'Secret Beta Lead',
            'contact_number' => '+919000000002',
            'subject' => 'Beta Only',
        ]);

        // Gym A creates a token via UI
        $this->actingAs($gymA)
            ->get(route('mcp.connect.index'))
            ->assertOk()
            ->assertSee('Remote MCP Server Endpoint');

        $issued = McpApiToken::issueForTenant($gymA->id, 'Meta Muse', $gymA->id);
        $headers = ['Authorization' => 'Bearer ' . $issued['plain']];

        // 1. initialize
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-03-26'],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'bengrid-mcp');

        // 2. notifications/initialized -> 202
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'method' => 'notifications/initialized',
        ], $headers)->assertStatus(202);

        // 3. tools/list -> 8 tools
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ], $headers)
            ->assertOk()
            ->assertJsonCount(8, 'result.tools');

        // 4. tools/call -> create_lead in Gym A
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_lead',
                'arguments' => [
                    'name' => 'Rahul Kumar',
                    'contact_number' => '+919843100099',
                    'subject' => 'Personal Training',
                ],
            ],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.isError', false)
            ->assertJsonPath('result.structuredContent.ok', true);

        // 5. tools/call -> list_leads sees ONLY Gym A lead, NEVER Gym B's lead
        $listRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => ['name' => 'list_leads', 'arguments' => ['limit' => 20]],
        ], $headers)->assertOk();

        $leads = $listRes->json('result.structuredContent.leads');
        $this->assertCount(1, $leads);
        $this->assertSame('Rahul Kumar', $leads[0]['name']);

        // 6. Security: Tenant token CANNOT call super-admin tools (403)
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => ['name' => 'list_gyms', 'arguments' => []],
        ], $headers)->assertStatus(403);

        // 7. Revoke token -> immediately 401
        $this->actingAs($gymA)
            ->delete(route('mcp.connect.destroy', $issued['token']))
            ->assertRedirect();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'ping',
        ], $headers)->assertStatus(401);
    }

    public function test_super_admin_mcp_acceptance_suite(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa.mcp.' . uniqid() . '@example.com',
            'password' => Hash::make('Password123!'),
            'type' => 'super admin',
            'parent_id' => 0,
            'is_active' => 1,
        ]);

        $issued = McpApiToken::issueSuperAdmin($superAdmin->id, 'Meta Muse Vault');
        $this->assertStringStartsWith('bg_mcp_admin_', $issued['plain']);
        $headers = ['Authorization' => 'Bearer ' . $issued['plain']];

        // tools/list returns all 28 Super Admin tools
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], $headers)
            ->assertOk()
            ->assertJsonCount(28, 'result.tools');

        // 1. Create test gym -> appears in list_gyms, readable via impersonate_read, trial expiry correct
        $email = 'iron.test.' . uniqid() . '@example.com';
        $createRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_gym',
                'arguments' => [
                    'name' => 'Iron Test Gym',
                    'ownerName' => 'Arun Kumar',
                    'email' => $email,
                    'phone' => '+919843111222',
                    'city' => 'Coimbatore',
                    'trialDays' => 14,
                ],
            ],
        ], $headers)->assertOk()->assertJsonPath('result.isError', false);

        $gymId = $createRes->json('result.structuredContent.gymId');
        $this->assertNotEmpty($gymId);
        $this->assertSame(now()->addDays(14)->toDateString(), $createRes->json('result.structuredContent.trial_expiry'));
        $this->assertStringStartsWith('bg_mcp_', $createRes->json('result.structuredContent.tenant_token'));

        $listRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => ['name' => 'list_gyms', 'arguments' => ['search' => $email]],
        ], $headers)->assertOk();
        $this->assertSame(1, $listRes->json('result.structuredContent.count'));

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => ['name' => 'impersonate_read', 'arguments' => ['gymId' => $gymId, 'tool' => 'get_gym_summary']],
        ], $headers)->assertOk()->assertJsonPath('result.structuredContent.result.gym_name', 'Iron Test Gym');

        // 2. Create yearly plan + assign with discount -> revenue report reconciles
        $planRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_pricing_plan',
                'arguments' => ['title' => 'Yearly Pro Test', 'packageAmount' => 9999, 'interval' => 'Yearly', 'trialDays' => 7],
            ],
        ], $headers)->assertOk();
        $planId = $planRes->json('result.structuredContent.planId');

        $assignRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => [
                'name' => 'assign_plan',
                'arguments' => ['gymId' => $gymId, 'planId' => $planId, 'discountAmount' => 1000, 'reason' => 'Launch Offer'],
            ],
        ], $headers)->assertOk()->assertJsonPath('result.structuredContent.net_amount', 8999);

        $revRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 7,
            'method' => 'tools/call',
            'params' => ['name' => 'revenue_report', 'arguments' => []],
        ], $headers)->assertOk();
        $this->assertGreaterThanOrEqual(8999, $revRes->json('result.structuredContent.total_collected'));

        // 3. Toggle biometric feature off -> door tool refuses; on -> works
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 8,
            'method' => 'tools/call',
            'params' => ['name' => 'set_gym_features', 'arguments' => ['gymId' => $gymId, 'features' => ['enabled_biometric' => false]]],
        ], $headers)->assertOk();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 9,
            'method' => 'tools/call',
            'params' => ['name' => 'impersonate_read', 'arguments' => ['gymId' => $gymId, 'tool' => 'list_biometric_doors']],
        ], $headers)->assertOk()->assertJsonPath('result.isError', true);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/call',
            'params' => ['name' => 'set_gym_features', 'arguments' => ['gymId' => $gymId, 'features' => ['enabled_biometric' => true]]],
        ], $headers)->assertOk();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 11,
            'method' => 'tools/call',
            'params' => ['name' => 'impersonate_read', 'arguments' => ['gymId' => $gymId, 'tool' => 'list_biometric_doors']],
        ], $headers)->assertOk()->assertJsonPath('result.isError', false);

        // 4. Suspend with full_lock & reactivate restores
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 12,
            'method' => 'tools/call',
            'params' => ['name' => 'suspend_gym', 'arguments' => ['gymId' => $gymId, 'doorBehavior' => 'full_lock', 'reason' => 'Overdue']],
        ], $headers)->assertOk()->assertJsonPath('result.structuredContent.is_active', false);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 13,
            'method' => 'tools/call',
            'params' => ['name' => 'reactivate_gym', 'arguments' => ['gymId' => $gymId]],
        ], $headers)->assertOk()->assertJsonPath('result.structuredContent.is_active', true);

        // 5. Audit log recorded actions
        $auditRes = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 14,
            'method' => 'tools/call',
            'params' => ['name' => 'list_audit_logs', 'arguments' => ['gymId' => $gymId]],
        ], $headers)->assertOk();
        $this->assertNotEmpty($auditRes->json('result.structuredContent.logs'));
    }
}
