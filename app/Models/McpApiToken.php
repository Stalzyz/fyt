<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpApiToken extends Model
{
    public const SCOPE_TENANT = 'tenant';
    public const SCOPE_SUPER_ADMIN = 'super_admin';

    protected $fillable = [
        'parent_id',
        'created_by',
        'name',
        'scope',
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

    public function isSuperAdmin(): bool
    {
        return $this->scope === self::SCOPE_SUPER_ADMIN;
    }

    /**
     * Issue a new per-tenant Bearer token (`bg_mcp_...`).
     *
     * @return array{token: self, plain: string}
     */
    public static function issueForTenant(int $parentId, string $name = 'Meta Muse', ?int $createdBy = null): array
    {
        return self::issueWithScope($parentId, self::SCOPE_TENANT, 'bg_mcp_', $name, $createdBy);
    }

    /**
     * Issue a new platform-wide Super Admin Bearer token (`bg_mcp_admin_...`).
     *
     * @return array{token: self, plain: string}
     */
    public static function issueSuperAdmin(int $superAdminUserId, string $name = 'Meta Muse Super Admin Vault'): array
    {
        return self::issueWithScope($superAdminUserId, self::SCOPE_SUPER_ADMIN, 'bg_mcp_admin_', $name, $superAdminUserId);
    }

    /**
     * @return array{token: self, plain: string}
     */
    protected static function issueWithScope(int $parentId, string $scope, string $prefixBase, string $name, ?int $createdBy): array
    {
        $plain = $prefixBase . bin2hex(random_bytes(24));
        $prefix = substr($plain, 0, strlen($prefixBase) + 8) . '...';
        $hash = hash('sha256', $plain);

        $record = self::create([
            'parent_id' => $parentId,
            'created_by' => $createdBy,
            'name' => trim($name) ?: 'Meta Muse',
            'scope' => $scope,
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
