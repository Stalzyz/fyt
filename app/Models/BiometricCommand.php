<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiometricCommand extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'device_id',
        'user_id',
        'command_type',
        'command_payload',
        'status',
        'return_code',
        'sent_at',
        'completed_at',
    ];

    protected $casts = [
        'return_code' => 'integer',
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(BiometricDevice::class, 'device_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
