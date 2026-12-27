<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpAuditLog extends Model
{
    protected $fillable = [
        'mcp_api_token_id',
        'actor_user_id',
        'scope',
        'tool_name',
        'target_gym_id',
        'arguments',
        'before_state',
        'after_state',
        'status',
        'error_message',
        'ip_address',
    ];

    protected $casts = [
        'arguments' => 'array',
        'before_state' => 'array',
        'after_state' => 'array',
    ];
}
