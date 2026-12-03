<?php
namespace App\Models;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class CommunicationSuppression extends Model {
    use HasUuids, BelongsToOrganization;
    protected $table = 'communication_suppressions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['payload'=>'array','value'=>'array','feature_flags'=>'array','notification_preferences'=>'array','crm_settings'=>'array','default_timezone_locale'=>'array','queue_prefix_rate_limit'=>'array','webhook_secrets_refs'=>'array'];
    public function organization() { return $this->belongsTo(\App\Models\User::class, 'organization_id'); }
}
