<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WhatsAppAccount extends Model
{
    use HasFactory, HasUuids, BelongsToOrganization, SoftDeletes;

    protected $table = 'whatsapp_accounts';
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

    public function credentials() { return $this->hasMany(WhatsAppCredential::class, 'whatsapp_account_id'); }
    public function templates() { return $this->hasMany(WhatsAppTemplate::class, 'whatsapp_account_id'); }
}
