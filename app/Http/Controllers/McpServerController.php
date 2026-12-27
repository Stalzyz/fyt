<?php

namespace App\Http\Controllers;

use App\Models\McpApiToken;
use App\Models\McpAuditLog;
use App\Services\BengridMcpService;
use App\Services\BengridSuperAdminMcpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpServerController extends Controller
{
    public const PROTOCOL_VERSION = '2025-03-26';

    public function info(): JsonResponse
    {
        return response()->json([
            'name' => 'bengrid-mcp',
            'version' => '2.0.0',
            'protocolVersion' => self::PROTOCOL_VERSION,
            'transport' => 'streamable_http',
            'endpoint' => url('/mcp'),
            'scopes' => ['tenant (bg_mcp_*)', 'super_admin (bg_mcp_admin_*)'],
            'authentication' => 'Bearer token (generate inside Bengrid -> AI & MCP Connectors)',
        ]);
    }

    public function close()
    {
        return response()->noContent();
    }

    public function handle(Request $request, BengridMcpService $tenantMcp, BengridSuperAdminMcpService $adminMcp)
    {
        $token = $this->authenticate($request);
        if (! $token) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => [
                    'code' => -32001,
                    'message' => 'Unauthorized. Provide a valid Bengrid MCP token via Authorization: Bearer <token>.',
                ],
            ], 401);
        }

        $payload = $request->json()->all();
        if (empty($payload) || ! is_array($payload)) {
            return $this->rpcError(null, -32700, 'Parse error: expected JSON-RPC 2.0 object.', 400);
        }

        $id = $payload['id'] ?? null;
        $method = (string) ($payload['method'] ?? '');
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];

        if ($id === null && str_starts_with($method, 'notifications/')) {
            return response('', 202);
        }

        return match ($method) {
            'initialize' => $this->rpcResult($id, [
                'protocolVersion' => self::PROTOCOL_VERSION,
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                ],
                'serverInfo' => [
                    'name' => $token->isSuperAdmin() ? 'bengrid-super-admin-mcp' : 'bengrid-mcp',
                    'version' => '2.0.0',
                ],
                'instructions' => $token->isSuperAdmin()
                    ? 'Bengrid Super Admin MCP server. Every gym operation requires explicit gymId and is audit-logged.'
                    : 'Bengrid Gym Tenant MCP server. All queries and actions are strictly scoped to your gym workspace.',
            ]),

            'ping' => $this->rpcResult($id, (object) []),

            'tools/list' => $this->rpcResult($id, [
                'tools' => $token->isSuperAdmin()
                    ? $adminMcp->toolDefinitions()
                    : $tenantMcp->toolDefinitions(),
            ]),

            'tools/call' => $this->executeToolCall($request, $id, $token, $params, $tenantMcp, $adminMcp),

            default => $this->rpcError($id, -32601, "Method not found: {$method}", 200),
        };
    }

    protected function executeToolCall(
        Request $request,
        $id,
        McpApiToken $token,
        array $params,
        BengridMcpService $tenantMcp,
        BengridSuperAdminMcpService $adminMcp
    ): JsonResponse {
        $toolName = (string) ($params['name'] ?? '');
        $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if ($toolName === '') {
            return $this->rpcError($id, -32602, 'Invalid params: tool name is required.');
        }

        $isAdminTool = in_array($toolName, $adminMcp->toolNames(), true);

        // Strict scope enforcement: tenant token CANNOT call any super-admin tool -> HTTP 403
        if ($isAdminTool && ! $token->isSuperAdmin()) {
            $this->writeAudit($request, $token, $toolName, null, $arguments, null, null, 'forbidden', 'Tenant token cannot invoke Super Admin MCP tools.');

            return $this->rpcError($id, -32003, 'Forbidden: Super Admin MCP token (bg_mcp_admin_*) is required for this tool.', 403);
        }

        try {
            if ($token->isSuperAdmin()) {
                if ($isAdminTool) {
                    $res = $adminMcp->callTool($toolName, $arguments);
                    $data = $res['data'];
                    $this->writeAudit(
                        $request,
                        $token,
                        $toolName,
                        $res['target_gym_id'] ?? null,
                        $arguments,
                        $res['before'] ?? null,
                        $res['after'] ?? null,
                        'ok',
                        null
                    );
                } else {
                    // Super admin calling a tenant tool directly must pass explicit gymId (no implicit tenant)
                    if (empty($arguments['gymId'])) {
                        throw new \InvalidArgumentException('Super Admin calls require explicit gymId (or use impersonate_read).');
                    }
                    $gymId = (int) $arguments['gymId'];
                    $data = $tenantMcp->callTool($gymId, $toolName, $arguments);
                    $this->writeAudit($request, $token, $toolName, $gymId, $arguments, null, null, 'ok', null);
                }
            } else {
                $data = $tenantMcp->callTool((int) $token->parent_id, $toolName, $arguments);
            }

            return $this->rpcResult($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                    ],
                ],
                'structuredContent' => $data,
                'isError' => false,
            ]);
        } catch (\InvalidArgumentException $e) {
            if ($token->isSuperAdmin()) {
                $this->writeAudit($request, $token, $toolName, isset($arguments['gymId']) ? (int) $arguments['gymId'] : null, $arguments, null, null, 'error', $e->getMessage());
            }

            return $this->rpcResult($id, [
                'content' => [['type' => 'text', 'text' => $e->getMessage()]],
                'isError' => true,
            ]);
        } catch (\Throwable $e) {
            if ($token->isSuperAdmin()) {
                $this->writeAudit($request, $token, $toolName, isset($arguments['gymId']) ? (int) $arguments['gymId'] : null, $arguments, null, null, 'error', $e->getMessage());
            }

            return $this->rpcResult($id, [
                'content' => [['type' => 'text', 'text' => 'Tool execution error: ' . $e->getMessage()]],
                'isError' => true,
            ]);
        }
    }

    protected function writeAudit(
        Request $request,
        McpApiToken $token,
        string $toolName,
        ?int $targetGymId,
        array $arguments,
        ?array $before,
        ?array $after,
        string $status,
        ?string $errorMessage
    ): void {
        try {
            McpAuditLog::create([
                'mcp_api_token_id' => $token->id,
                'actor_user_id' => $token->created_by ?: $token->parent_id,
                'scope' => $token->scope,
                'tool_name' => $toolName,
                'target_gym_id' => $targetGymId,
                'arguments' => $arguments,
                'before_state' => $before,
                'after_state' => $after,
                'status' => $status,
                'error_message' => $errorMessage,
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Never block response if audit log insert fails
        }
    }

    protected function authenticate(Request $request): ?McpApiToken
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            $bearer = $request->header('X-API-Key');
        }

        return McpApiToken::resolvePlaintext($bearer);
    }

    protected function rpcResult($id, $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ], 200, ['Content-Type' => 'application/json']);
    }

    protected function rpcError($id, int $code, string $message, int $httpStatus = 200): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $httpStatus, ['Content-Type' => 'application/json']);
    }
}
