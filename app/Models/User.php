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
        'code'
    ];


    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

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
