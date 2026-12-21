<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'outlet_id',
        'name',
        'model',
        'serial_number',
        'grace_days',
        'block_mode',
        'active_group',
        'blocked_group',
        'auto_sync_enabled',
        'notify_on_expired_scan',
        'sync_staff_enabled',
        'staff_group',
        'is_active',
        'last_seen_at',
        'last_ip',
        'firmware_version',
    ];

    protected $casts = [
        'grace_days' => 'integer',
        'active_group' => 'integer',
        'blocked_group' => 'integer',
        'staff_group' => 'integer',
        'auto_sync_enabled' => 'boolean',
        'notify_on_expired_scan' => 'boolean',
        'sync_staff_enabled' => 'boolean',
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function commands()
    {
        return $this->hasMany(BiometricCommand::class, 'device_id');
    }

    public function logs()
    {
        return $this->hasMany(BiometricLog::class, 'device_id');
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(5));
    }
}
