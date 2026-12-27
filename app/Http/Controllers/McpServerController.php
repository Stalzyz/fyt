<?php

namespace App\Http\Controllers;

use App\Models\McpApiToken;
use App\Services\BengridMcpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpServerController extends Controller
{
    public const PROTOCOL_VERSION = '2025-03-26';

    /**
     * GET /mcp — Discovery / health metadata for Streamable HTTP MCP clients (Meta Muse, Muse Code, etc.)
     */
    public function info(): JsonResponse
    {
        return response()->json([
            'name' => 'bengrid-mcp',
            'version' => '1.0.0',
            'protocolVersion' => self::PROTOCOL_VERSION,
            'transport' => 'streamable_http',
            'endpoint' => url('/mcp'),
            'authentication' => 'Bearer token (generate inside Bengrid -> AI & MCP Connectors)',
        ]);
    }

    /**
     * DELETE /mcp — Stateless Streamable HTTP session termination.
     */
    public function close()
    {
        return response()->noContent();
    }

    /**
     * POST /mcp — JSON-RPC 2.0 Streamable HTTP MCP endpoint.
     */
    public function handle(Request $request, BengridMcpService $mcp)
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

        // Notifications (no id) return 202 Accepted per MCP Streamable HTTP spec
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
                    'name' => 'bengrid-mcp',
                    'version' => '1.0.0',
                ],
                'instructions' => 'Bengrid Gym Management MCP server. All queries and actions are strictly scoped to the authenticated gym workspace.',
            ]),

            'ping' => $this->rpcResult($id, (object) []),

            'tools/list' => $this->rpcResult($id, [
                'tools' => $mcp->toolDefinitions(),
            ]),

            'tools/call' => $this->executeToolCall($id, (int) $token->parent_id, $params, $mcp),

            default => $this->rpcError($id, -32601, "Method not found: {$method}", 200),
        };
    }

    protected function executeToolCall($id, int $tenantId, array $params, BengridMcpService $mcp): JsonResponse
    {
        $toolName = (string) ($params['name'] ?? '');
        $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if ($toolName === '') {
            return $this->rpcError($id, -32602, 'Invalid params: tool name is required.');
        }

        try {
            $data = $mcp->callTool($tenantId, $toolName, $arguments);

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
            return $this->rpcResult($id, [
                'content' => [
                    ['type' => 'text', 'text' => $e->getMessage()],
                ],
                'isError' => true,
            ]);
        } catch (\Throwable $e) {
            return $this->rpcResult($id, [
                'content' => [
                    ['type' => 'text', 'text' => 'Tool execution error: ' . $e->getMessage()],
                ],
                'isError' => true,
            ]);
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
