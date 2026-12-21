<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TraineeDetail extends Model
{
    use HasFactory;
    protected $fillable=[
        'user_id',
        'trainee_id',
        'address',
        'city',
        'state',
        'country',
        'zip_code',
        'dob',
        'age',
        'fitness_goal',
        'membership_plan',
        'trainer_assign',
        'membership_start_date',
        'membership_expiry_date',
        'gender',
        'assign_class',
        'document',
        'category',
        'status',
        'parent_id',
        'outlet_id',
        'emergency_contact',
        'biometric_pin',
        'biometric_access_status',
        'biometric_override',
    ];

    protected static function booted(): void
    {
        static::saved(function (TraineeDetail $detail) {
            if (
                $detail->wasRecentlyCreated ||
                $detail->wasChanged(['status', 'membership_plan', 'membership_expiry_date', 'outlet_id', 'biometric_pin', 'biometric_override'])
            ) {
                try {
                    app(\App\Services\Biometric\EsslAdmsService::class)->syncMemberAcrossTenantDevices($detail, true);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Biometric auto-sync skipped: ' . $e->getMessage());
                }
            }
        });
    }

    public function resolvedBiometricPin(): string
    {
        if (! empty($this->biometric_pin)) {
            return trim((string) $this->biometric_pin);
        }

        return (string) ($this->trainee_id ?: $this->user_id);
    }

    public function isBiometricAccessAllowed(int $graceDays = 0): bool
    {
        $override = $this->biometric_override ?: 'auto';
        if ($override === 'force_allow') {
            return true;
        }
        if ($override === 'force_block') {
            return false;
        }

        if ((int) $this->status === 0) {
            return false;
        }
        if (empty($this->membership_plan) || (int) $this->membership_plan === 0) {
            return false;
        }
        if (! empty($this->membership_expiry_date)) {
            $cutoff = now()->subDays(max(0, $graceDays))->format('Y-m-d');
            if ($this->membership_expiry_date < $cutoff) {
                return false;
            }
        }

        return true;
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function lifecycleState(): array
    {
        if ((int) $this->status === 0) {
            return ['key' => 'inactive', 'label' => 'Inactive Member', 'badge' => 'secondary'];
        }
        if (empty($this->membership_plan) || (int) $this->membership_plan === 0) {
            return ['key' => 'registered', 'label' => 'Registered (No Plan)', 'badge' => 'info'];
        }
        if (! empty($this->membership_expiry_date) && $this->membership_expiry_date < date('Y-m-d')) {
            return ['key' => 'expired', 'label' => 'Membership Expired', 'badge' => 'danger'];
        }
        return ['key' => 'active', 'label' => 'Active Member', 'badge' => 'success'];
    }

    public static $status = [
        1=>'Active',
        0=> 'Inactive',
    ];

    public function categorys()
    {
        return $this->hasOne('App\Models\Category','id','category');
    }

    public function membership()
    {
        return $this->hasOne('App\Models\Membership','id','membership_plan');
    }

    public function userDetail()
    {
        return $this->hasOne('App\Models\User','id','user_id');
    }

    public function trainers()
    {
        return $this->hasOne('App\Models\User','id','trainer_assign');
    }
}
