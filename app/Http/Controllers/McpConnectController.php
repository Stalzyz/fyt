<?php

namespace App\Http\Controllers;

use App\Models\McpApiToken;
use App\Services\BengridMcpService;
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

    public function index(BengridMcpService $mcp)
    {
        $this->ensureAllowed();

        $tenantId = (int) parentId();
        $tokens = McpApiToken::where('parent_id', $tenantId)->latest()->get();
        $endpointUrl = url('/mcp');
        $tools = $mcp->toolDefinitions();

        return view('mcp.index', compact('tokens', 'endpointUrl', 'tools'));
    }

    public function store(Request $request)
    {
        $this->ensureAllowed();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $issued = McpApiToken::issueForTenant((int) parentId(), $validated['name'], (int) auth()->id());

        return redirect()->route('mcp.connect.index')
            ->with('success', __('MCP Bearer token created. Copy it now — it will only be shown once.'))
            ->with('new_mcp_token', $issued['plain']);
    }

    public function destroy(McpApiToken $token)
    {
        $this->ensureAllowed();

        if ((int) $token->parent_id !== (int) parentId()) {
            abort(403);
        }

        $token->delete();

        return back()->with('success', __('MCP token revoked permanently.'));
    }
}
