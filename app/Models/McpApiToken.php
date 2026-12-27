<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpApiToken extends Model
{
    protected $fillable = [
        'parent_id',
        'created_by',
        'name',
        'token_prefix',
        'token_hash',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * Issue a new per-tenant Bearer token. Returns both the model and the one-time plaintext token.
     *
     * @return array{token: self, plain: string}
     */
    public static function issueForTenant(int $parentId, string $name = 'Meta Muse', ?int $createdBy = null): array
    {
        $plain = 'bg_mcp_' . bin2hex(random_bytes(24));
        $prefix = substr($plain, 0, 14) . '...';
        $hash = hash('sha256', $plain);

        $record = self::create([
            'parent_id' => $parentId,
            'created_by' => $createdBy,
            'name' => trim($name) ?: 'Meta Muse',
            'token_prefix' => $prefix,
            'token_hash' => $hash,
            'is_active' => true,
        ]);

        return ['token' => $record, 'plain' => $plain];
    }

    public static function resolvePlaintext(?string $plain): ?self
    {
        if (! is_string($plain) || trim($plain) === '') {
            return null;
        }

        $hash = hash('sha256', trim($plain));
        $token = self::where('token_hash', $hash)->where('is_active', true)->first();

        if ($token) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $token;
    }
}
