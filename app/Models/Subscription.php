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
        'biometric_device_limit',
        'is_public',
        'enabled_logged_history',
        'enabled_whitelabel',
        'enabled_automation',
        'enabled_multi_gym',
        'enabled_mobile_app',
        'enabled_biometric',
        'enabled_qr_checkin',
        'enabled_whatsapp',
        'enabled_crm_leads',
        'enabled_push_notifications',
        'enabled_member_portal',
        'enabled_training_studio',
        'enabled_classes',
        'enabled_facility_retail',
        'enabled_expenses',
        'enabled_custom_roles',
        'enabled_data_export',
        'enabled_online_payments',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'biometric_device_limit' => 'integer',
        'enabled_logged_history' => 'boolean',
        'enabled_whitelabel' => 'boolean',
        'enabled_automation' => 'boolean',
        'enabled_multi_gym' => 'boolean',
        'enabled_mobile_app' => 'boolean',
        'enabled_biometric' => 'boolean',
        'enabled_qr_checkin' => 'boolean',
        'enabled_whatsapp' => 'boolean',
        'enabled_crm_leads' => 'boolean',
        'enabled_push_notifications' => 'boolean',
        'enabled_member_portal' => 'boolean',
        'enabled_training_studio' => 'boolean',
        'enabled_classes' => 'boolean',
        'enabled_facility_retail' => 'boolean',
        'enabled_expenses' => 'boolean',
        'enabled_custom_roles' => 'boolean',
        'enabled_data_export' => 'boolean',
        'enabled_online_payments' => 'boolean',
    ];

    public static $intervals = [
        'Trial' => 'Trial',
        'Monthly' => 'Monthly',
        'Quarterly' => 'Quarterly',
        'Half-Yearly' => 'Half-Yearly',
        'Yearly' => 'Yearly',
        'Unlimited' => 'Unlimited',
    ];

    public static function featureCatalog(): array
    {
        return [
            'enabled_multi_gym' => ['label' => 'Multi-Gym / Multiple Branches', 'group' => 'Multi-Gym & Branding'],
            'enabled_whitelabel' => ['label' => 'Custom White-Label & Domain', 'group' => 'Multi-Gym & Branding'],
            'enabled_mobile_app' => ['label' => 'Mobile App Access', 'group' => 'Multi-Gym & Branding'],
            'enabled_biometric' => ['label' => 'eSSL Biometric Doors', 'group' => 'Access & Hardware'],
            'enabled_qr_checkin' => ['label' => 'Reception QR & Workout Clock', 'group' => 'Access & Hardware'],
            'enabled_whatsapp' => ['label' => 'WhatsApp Automation & Alerts', 'group' => 'Growth & Comms'],
            'enabled_automation' => ['label' => 'Automation Studio & Workflows', 'group' => 'Growth & Comms'],
            'enabled_crm_leads' => ['label' => 'CRM Enquiries & Leads', 'group' => 'Growth & Comms'],
            'enabled_push_notifications' => ['label' => 'Notice Board & Push Alerts', 'group' => 'Growth & Comms'],
            'enabled_member_portal' => ['label' => 'Member Self-Service Portal', 'group' => 'Training & Portal'],
            'enabled_training_studio' => ['label' => 'Workouts, Diet & Health/BMI', 'group' => 'Training & Portal'],
            'enabled_classes' => ['label' => 'Classes & Schedule', 'group' => 'Training & Portal'],
            'enabled_facility_retail' => ['label' => 'Facility, Lockers, Events & Shop', 'group' => 'Operations & Data'],
            'enabled_expenses' => ['label' => 'Expense Tracking', 'group' => 'Operations & Data'],
            'enabled_custom_roles' => ['label' => 'Custom Staff Roles', 'group' => 'Operations & Data'],
            'enabled_data_export' => ['label' => 'CSV Import & Exports', 'group' => 'Operations & Data'],
            'enabled_online_payments' => ['label' => 'Online Fee Payments', 'group' => 'Operations & Data'],
            'enabled_logged_history' => ['label' => 'Login & Audit History', 'group' => 'Operations & Data'],
        ];
    }

    public static function limitCatalog(): array
    {
        return [
            'trainee_limit' => 'Members Limit',
            'trainer_limit' => 'Coaches Limit',
            'user_limit' => 'Staff Users Limit',
            'outlet_limit' => 'Branches / Outlets Limit',
            'biometric_device_limit' => 'Biometric Doors Limit',
        ];
    }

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
