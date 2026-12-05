<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = [
        'title',
        'package_amount',
        'interval',
        'trial_days',
        'user_limit',
        'trainer_limit',
        'trainee_limit',
        'outlet_limit',
        'enabled_logged_history',
        'enabled_whitelabel',
        'enabled_automation',
    ];

    public static $intervals = [
        'Trial' => 'Trial',
        'Monthly' => 'Monthly',
        'Quarterly' => 'Quarterly',
        'Half-Yearly' => 'Half-Yearly',
        'Yearly' => 'Yearly',
        'Unlimited' => 'Unlimited',
    ];

    public function couponCheck()
    {
        return Coupon::whereRaw("find_in_set($this->id,applicable_packages)")->count();
    }

    public function isTrialPackage(): bool
    {
        return $this->interval === 'Trial' || ((float) $this->package_amount <= 0 && (int) ($this->trial_days ?? 0) > 0);
    }

    /**
     * Single source of truth for package expiry date calculation.
     * Returns Y-m-d string, or null when the package is Unlimited.
     */
    public function calculateExpiryDate(?Carbon $from = null, bool $useTrial = false): ?string
    {
        $base = ($from ? $from->copy() : Carbon::today())->startOfDay();
        $trialDays = max(0, (int) ($this->trial_days ?? 0));

        if ($this->interval === 'Unlimited') {
            return null;
        }

        if ($this->interval === 'Trial') {
            return $base->addDays($trialDays > 0 ? $trialDays : 14)->toDateString();
        }

        if ($useTrial && $trialDays > 0) {
            return $base->addDays($trialDays)->toDateString();
        }

        return match ($this->interval) {
            'Monthly' => $base->addMonthsNoOverflow(1)->toDateString(),
            'Quarterly' => $base->addMonthsNoOverflow(3)->toDateString(),
            'Half-Yearly' => $base->addMonthsNoOverflow(6)->toDateString(),
            'Yearly' => $base->addYearsNoOverflow(1)->toDateString(),
            default => $base->addMonthsNoOverflow(1)->toDateString(),
        };
    }

    public static function formatLimit($value): string
    {
        return (int) $value <= 0 ? __('Unlimited') : number_format((int) $value);
    }
}
