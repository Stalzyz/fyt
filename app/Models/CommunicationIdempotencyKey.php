<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunicationIdempotencyKey extends Model
{
    use HasFactory, HasUuids, BelongsToOrganization;

    protected $table = 'communication_idempotency_keys';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = [
        'components' => 'array',
        'buttons' => 'array',
        'variables' => 'array',
        'example' => 'array',
        'definition' => 'array',
        'config' => 'array',
        'value' => 'array',
        'conditions' => 'array',
        'settings' => 'array',
        'condition' => 'array',
        'payload' => 'array',
        'response' => 'array',
        'trigger_payload' => 'array',
        'context' => 'array',
        'input' => 'array',
        'output' => 'array',
        'consented' => 'boolean',
        'email_transactional' => 'boolean',
        'email_marketing' => 'boolean',
        'whatsapp_transactional' => 'boolean',
        'whatsapp_marketing' => 'boolean',
    ];

    public function organization()
    {
        return $this->belongsTo(\App\Models\User::class, 'organization_id');
    }
}
