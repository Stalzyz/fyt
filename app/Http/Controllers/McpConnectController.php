<?php

namespace App\Http\Controllers;

use App\Models\McpApiToken;
use App\Services\BengridMcpService;
use App\Services\BengridSuperAdminMcpService;
use Illuminate\Http\Request;

class McpConnectController extends Controller
{
    protected function ensureAllowed(): void
    {
        $user = auth()->user();
        if (! $user || in_array(strtolower((string) $user->type), ['trainee', 'trainer'], true)) {
            abort(403, __('Only gym owners and authorised staff can manage MCP connectors.'));
        }
    }

    public function index(BengridMcpService $tenantMcp, BengridSuperAdminMcpService $adminMcp)
    {
        $this->ensureAllowed();

        $isSuperAdmin = auth()->user()->type === 'super admin';
        $tenantId = (int) parentId();
        $tokens = $isSuperAdmin
            ? McpApiToken::where('scope', McpApiToken::SCOPE_SUPER_ADMIN)->latest()->get()
            : McpApiToken::where('parent_id', $tenantId)->where('scope', McpApiToken::SCOPE_TENANT)->latest()->get();

        $endpointUrl = url('/mcp');
        $tools = $isSuperAdmin ? $adminMcp->toolDefinitions() : $tenantMcp->toolDefinitions();

        return view('mcp.index', compact('tokens', 'endpointUrl', 'tools', 'isSuperAdmin'));
    }

    public function store(Request $request)
    {
        $this->ensureAllowed();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        if (auth()->user()->type === 'super admin') {
            $issued = McpApiToken::issueSuperAdmin((int) auth()->id(), $validated['name']);
        } else {
            $issued = McpApiToken::issueForTenant((int) parentId(), $validated['name'], (int) auth()->id());
        }

        return redirect()->route('mcp.connect.index')
            ->with('success', __('MCP Bearer token created. Store it securely in Meta Muse Vault — it will only be shown once.'))
            ->with('new_mcp_token', $issued['plain']);
    }

    public function destroy(McpApiToken $token)
    {
        $this->ensureAllowed();

        $isSuperAdmin = auth()->user()->type === 'super admin';
        if (! $isSuperAdmin && (int) $token->parent_id !== (int) parentId()) {
            abort(403);
        }

        $token->delete();

        return back()->with('success', __('MCP token revoked permanently.'));
    }
}
