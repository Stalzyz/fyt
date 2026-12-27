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

        // 6. Revoke token -> immediately 401
        $this->actingAs($gymA)
            ->delete(route('mcp.connect.destroy', $issued['token']))
            ->assertRedirect();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'ping',
        ], $headers)->assertStatus(401);
    }
}
