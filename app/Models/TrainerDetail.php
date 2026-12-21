<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainerDetail extends Model
{
    use HasFactory;
    protected $fillable=[
        'user_id',
        'trainer_id',
        'address',
        'city',
        'state',
        'country',
        'zip_code',
        'dob',
        'gender',
        'qualification',
        'document',
        'status',
        'parent_id',
        'outlet_id',
        'availability',
        'biometric_pin',
    ];

    protected static function booted(): void
    {
        static::saved(function (TrainerDetail $detail) {
            if ($detail->wasRecentlyCreated || $detail->wasChanged(['status', 'outlet_id', 'biometric_pin'])) {
                try {
                    app(\App\Services\Biometric\EsslAdmsService::class)->syncStaffAcrossTenantDevices($detail);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Biometric staff auto-sync skipped: ' . $e->getMessage());
                }
            }
        });
    }

    public function resolvedBiometricPin(): string
    {
        if (! empty($this->biometric_pin)) {
            return trim((string) $this->biometric_pin);
        }

        $num = (int) ($this->trainer_id ?: $this->user_id);

        return '9' . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }

    public function userDetail()
    {
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public static $status = [
        1=>'Active',
        0=> 'Inactive',
    ];

}
