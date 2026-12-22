<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use Impersonate;


    protected $fillable = [
        'name',
        'email',
        'password',
        'type',
        'phone_number',
        'profile',
        'lang',
        'subscription',
        'subscription_expire_date',
        'parent_id',
        'is_active',
        'email_verified_at',
        'twofa_secret',
        'code',
        'feature_overrides',
    ];


    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected $casts = [
        'email_verified_at' => 'datetime',
        'feature_overrides' => 'array',
    ];

    public function resolveTenantOwner(): self
    {
        if (in_array($this->type, ['super admin', 'owner'], true)) {
            return $this;
        }

        return self::find($this->parent_id) ?? $this;
    }

    public function hasPackageFeature(string $featureKey): bool
    {
        if ($this->type === 'super admin') {
            return true;
        }

        $owner = $this->resolveTenantOwner();
        $overrides = is_array($owner->feature_overrides) ? $owner->feature_overrides : [];

        if (isset($overrides['features']) && array_key_exists($featureKey, $overrides['features']) && $overrides['features'][$featureKey] !== null) {
            return (bool) $overrides['features'][$featureKey];
        }

        $plan = $owner->subscription ? Subscription::find($owner->subscription) : null;
        if (! $plan) {
            return true;
        }

        $val = $plan->{$featureKey} ?? true;

        return (bool) $val;
    }

    public function effectivePackageLimit(string $limitKey): int
    {
        if ($this->type === 'super admin') {
            return 0;
        }

        $owner = $this->resolveTenantOwner();
        $overrides = is_array($owner->feature_overrides) ? $owner->feature_overrides : [];

        if ($limitKey === 'outlet_limit' && ! $owner->hasPackageFeature('enabled_multi_gym')) {
            return 1;
        }

        if (isset($overrides['limits']) && array_key_exists($limitKey, $overrides['limits']) && $overrides['limits'][$limitKey] !== null && $overrides['limits'][$limitKey] !== '') {
            return max(0, (int) $overrides['limits'][$limitKey]);
        }

        $plan = $owner->subscription ? Subscription::find($owner->subscription) : null;
        if (! $plan) {
            return 0;
        }

        return max(0, (int) ($plan->{$limitKey} ?? 0));
    }

    public function canImpersonate()
    {
        // Example: Only admins can impersonate others
        return $this->type == 'super admin';
    }

    public function totalUser()
    {
        return User::whereNotIn('type', ['super admin','owner','trainer','trainee'])->where('parent_id',$this->id)->count();
    }
    public function totalTrainer()
    {
        return User::whereIn('type', ['trainer'])->where('parent_id',$this->id)->count();
    }
    public function totalTrainee()
    {
        return User::whereIn('type', ['trainee'])->where('parent_id',$this->id)->count();
    }

    public function totalContact()
    {
        return Contact::where('parent_id', '=', parentId())->count();
    }

    public function roleWiseUserCount($role)
    {
        return User::where('type', $role)->where('parent_id', parentId())->count();
    }

    public static function getDevice($user)
    {
        $mobileType = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tabletType = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';
        if (preg_match_all($mobileType, $user)) {
            return 'mobile';
        } else {
            if (preg_match_all($tabletType, $user)) {
                return 'tablet';
            } else {
                return 'desktop';
            }
        }
    }

    public function subscriptions()
    {
        return $this->hasOne('App\Models\Subscription', 'id', 'subscription');
    }


    public function subscriptionStatus(): array
    {
        $subscription = Subscription::find($this->subscription);
        if (! $subscription) {
            return [
                'has_plan' => false,
                'plan_name' => __('No Active Plan'),
                'interval' => null,
                'is_unlimited' => false,
                'is_trial' => false,
                'is_expired' => true,
                'days_left' => 0,
                'expires_at' => null,
                'badge' => 'danger',
                'label' => __('No Plan Assigned'),
            ];
        }

        $isTrial = $subscription->isTrialPackage();
        if ($subscription->interval === 'Unlimited') {
            return [
                'has_plan' => true,
                'plan_name' => $subscription->title,
                'interval' => $subscription->interval,
                'is_unlimited' => true,
                'is_trial' => false,
                'is_expired' => false,
                'days_left' => null,
                'expires_at' => null,
                'badge' => 'success',
                'label' => __('Unlimited Plan'),
            ];
        }

        if (empty($this->subscription_expire_date)) {
            return [
                'has_plan' => true,
                'plan_name' => $subscription->title,
                'interval' => $subscription->interval,
                'is_unlimited' => false,
                'is_trial' => $isTrial,
                'is_expired' => false,
                'days_left' => null,
                'expires_at' => null,
                'badge' => 'info',
                'label' => $subscription->title,
            ];
        }

        $today = \Carbon\Carbon::today();
        $expiry = \Carbon\Carbon::parse($this->subscription_expire_date)->startOfDay();
        $diffDays = (int) $today->diffInDays($expiry, false);

        if ($diffDays < 0) {
            return [
                'has_plan' => true,
                'plan_name' => $subscription->title,
                'interval' => $subscription->interval,
                'is_unlimited' => false,
                'is_trial' => $isTrial,
                'is_expired' => true,
                'days_left' => 0,
                'expires_at' => $expiry->toDateString(),
                'badge' => 'danger',
                'label' => $isTrial ? __('Trial Ended') : __('Plan Expired'),
            ];
        }

        if ($diffDays === 0) {
            return [
                'has_plan' => true,
                'plan_name' => $subscription->title,
                'interval' => $subscription->interval,
                'is_unlimited' => false,
                'is_trial' => $isTrial,
                'is_expired' => false,
                'days_left' => 0,
                'expires_at' => $expiry->toDateString(),
                'badge' => 'warning',
                'label' => $isTrial ? __('Trial Ends Today') : __('Expires Today'),
            ];
        }

        $badge = $diffDays <= 5 ? 'warning' : ($isTrial ? 'info' : 'success');

        return [
            'has_plan' => true,
            'plan_name' => $subscription->title,
            'interval' => $subscription->interval,
            'is_unlimited' => false,
            'is_trial' => $isTrial,
            'is_expired' => false,
            'days_left' => $diffDays,
            'expires_at' => $expiry->toDateString(),
            'badge' => $badge,
            'label' => $isTrial
                ? __(':days Days Left in Trial', ['days' => $diffDays])
                : __(':days Days Left', ['days' => $diffDays]),
        ];
    }

    public const SUBSCRIPTION_GRACE_DAYS = 3;

    public function isSubscriptionExpired(): bool
    {
        if ($this->type === 'super admin') {
            return false;
        }
        $owner = $this->type === 'owner' ? $this : User::find($this->parent_id);
        if (! $owner) {
            return false;
        }

        return (bool) ($owner->subscriptionStatus()['is_expired'] ?? false);
    }

    /**
     * Option B Fail-Proof Access State Machine:
     * - active: full read + write
     * - grace: 1..3 days past expiry -> read-only (all writes, invoices, check-ins blocked)
     * - locked: >3 days past expiry -> hard lockout (only subscriptions/logout allowed)
     * - suspended: manually disabled by Super Admin (is_active = 0) -> immediate hard lockout
     */
    public function subscriptionAccessState(): array
    {
        if ($this->type === 'super admin') {
            return [
                'state' => 'active',
                'can_write' => true,
                'is_locked' => false,
                'is_grace' => false,
                'is_suspended' => false,
                'days_overdue' => 0,
                'grace_days_left' => 0,
                'expires_at' => null,
                'message' => null,
            ];
        }

        $owner = $this->type === 'owner' ? $this : User::find($this->parent_id);
        if (! $owner) {
            return [
                'state' => 'active',
                'can_write' => true,
                'is_locked' => false,
                'is_grace' => false,
                'is_suspended' => false,
                'days_overdue' => 0,
                'grace_days_left' => 0,
                'expires_at' => null,
                'message' => null,
            ];
        }

        if ((int) ($owner->is_active ?? 1) === 0) {
            return [
                'state' => 'suspended',
                'can_write' => false,
                'is_locked' => true,
                'is_grace' => false,
                'is_suspended' => true,
                'days_overdue' => 0,
                'grace_days_left' => 0,
                'expires_at' => $owner->subscription_expire_date,
                'message' => __('This gym workspace has been suspended by the administrator. Please contact support.'),
            ];
        }

        $st = $owner->subscriptionStatus();
        if (! ($st['is_expired'] ?? false) || empty($owner->subscription_expire_date)) {
            return [
                'state' => 'active',
                'can_write' => true,
                'is_locked' => false,
                'is_grace' => false,
                'is_suspended' => false,
                'days_overdue' => 0,
                'grace_days_left' => 0,
                'expires_at' => $st['expires_at'] ?? null,
                'message' => null,
            ];
        }

        $expiry = \Carbon\Carbon::parse($owner->subscription_expire_date)->startOfDay();
        $daysOverdue = (int) $expiry->diffInDays(\Carbon\Carbon::today(), false);

        if ($daysOverdue >= 1 && $daysOverdue <= self::SUBSCRIPTION_GRACE_DAYS) {
            $graceLeft = (self::SUBSCRIPTION_GRACE_DAYS + 1) - $daysOverdue;

            return [
                'state' => 'grace',
                'can_write' => false,
                'is_locked' => false,
                'is_grace' => true,
                'is_suspended' => false,
                'days_overdue' => $daysOverdue,
                'grace_days_left' => $graceLeft,
                'expires_at' => $expiry->toDateString(),
                'message' => __('Read-Only Grace Period (:days day(s) left): Your plan expired on :date. Invoices, payments, check-ins, and edits are paused until you renew.', [
                    'days' => $graceLeft,
                    'date' => $expiry->toDateString(),
                ]),
            ];
        }

        return [
            'state' => 'locked',
            'can_write' => false,
            'is_locked' => true,
            'is_grace' => false,
            'is_suspended' => false,
            'days_overdue' => max(self::SUBSCRIPTION_GRACE_DAYS + 1, $daysOverdue),
            'grace_days_left' => 0,
            'expires_at' => $expiry->toDateString(),
            'message' => __('Your gym subscription expired on :date. Please renew your plan to unlock invoices, check-ins, and workspace access.', [
                'date' => $expiry->toDateString(),
            ]),
        ];
    }

    public function SubscriptionLeftDay()
    {
        $st = $this->subscriptionStatus();
        if ($st['is_unlimited']) {
            return '<span class="text-success">' . __('Unlimited Days Left') . '</span>';
        }
        if ($st['is_expired']) {
            return '<span class="text-danger">' . $st['label'] . '</span>';
        }
        if ($st['days_left'] === 0) {
            return '<span class="text-warning">' . $st['label'] . '</span>';
        }
        if ($st['days_left'] === null) {
            return '<span class="text-muted">' . __('Active') . '</span>';
        }

        $cls = $st['days_left'] <= 5 ? 'text-warning' : 'text-success';

        return '<span class="' . $cls . '">' . $st['label'] . '</span>';
    }

    public static $gender=[
        'Male'=>'Male',
        'Female'=>'Female',
    ];

    public function trainerDetail()
    {
        return $this->hasOne(TrainerDetail::class);
    }
    public function traineeDetail()
    {
        return $this->hasOne(TraineeDetail::class);
    }

    public function classAssign()
    {
        $classesId=ClassAssign::where('assign_id',$this->id)->get()->pluck('classes_id');
        $classes=Classes::whereIn('id',$classesId)->get()->pluck('title');
        return $classes;
    }


    public static $systemModules=[
        'user',
        'trainer',
        'trainee',
        'class',
        'category',
        'workout',
        'membership',
        'health',
        'attendance',
        'invoice',
        'expense',
        'finance type',
        'notification',
        'contact',
        'note',
        'logged history',
        'settings',
        'locker',
        'event',
        'nutrition schedule',
        'product'
    ];
}
