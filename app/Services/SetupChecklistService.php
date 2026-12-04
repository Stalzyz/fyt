<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Contact;
use App\Models\Membership;
use App\Models\Outlet;
use App\Models\TraineeDetail;
use App\Models\User;
use App\Models\WhatsAppAccount;
use Illuminate\Support\Facades\DB;

class SetupChecklistService
{
    public function evaluate(int $orgId): array
    {
        $orgSettings = settingsById($orgId);
        $paySettings = invoicePaymentSettings($orgId);

        $hasProfile = ! empty($orgSettings['company_name']) || (! empty($orgSettings['company_phone']) && ! empty($orgSettings['company_address']));
        $outletCount = Outlet::forOrganization($orgId)->count();
        $planCount = Membership::where('parent_id', $orgId)->count();
        $coachCount = User::where('parent_id', $orgId)->where('type', 'trainer')->count();
        $memberCount = User::where('parent_id', $orgId)->where('type', 'trainee')->count();
        $classCount = Classes::where('parent_id', $orgId)->count();

        $hasPayments = ($paySettings['STRIPE_PAYMENT'] ?? 'off') === 'on'
            || ($paySettings['paypal_payment'] ?? 'off') === 'on'
            || ($paySettings['bank_transfer_payment'] ?? 'off') === 'on'
            || ($paySettings['paystack_payment'] ?? 'off') === 'on';

        $hasComm = ! empty($orgSettings['SERVER_HOST'])
            || WhatsAppAccount::forOrganization($orgId)->where('connection_status', 'connected')->exists();

        $tasks = [
            [
                'key' => 'gym_profile',
                'step' => 1,
                'tier' => 'core',
                'title' => __('Set up gym profile'),
                'description' => __('Your business name, currency, contact details and operating hours'),
                'completed' => $hasProfile,
                'status_label' => $hasProfile ? __('Done') : __('Next'),
                'action_label' => $hasProfile ? __('Edit Profile') : __('Configure Profile'),
                'url' => route('onboarding.index', ['step' => 1]),
                'dependency' => null,
            ],
            [
                'key' => 'first_outlet',
                'step' => 2,
                'tier' => 'core',
                'title' => __('Create your first outlet'),
                'description' => __('Set up your primary gym location and branch details'),
                'completed' => $outletCount > 0,
                'status_label' => $outletCount > 0 ? __('Done') : __('Next'),
                'action_label' => $outletCount > 0 ? __('Manage Outlets') : __('Add Outlet'),
                'url' => $outletCount > 0 ? route('outlets.index') : route('onboarding.index', ['step' => 2]),
                'dependency' => null,
            ],
            [
                'key' => 'membership_plans',
                'step' => 3,
                'tier' => 'core',
                'title' => __('Create membership plans'),
                'description' => __('Define pricing and duration before enrolling members'),
                'completed' => $planCount > 0,
                'status_label' => $planCount > 0 ? __('Done') : __('Next'),
                'action_label' => $planCount > 0 ? __('View Plans') : __('Create Plan'),
                'url' => route('onboarding.index', ['step' => 3]),
                'dependency' => null,
            ],
            [
                'key' => 'first_coach',
                'step' => 4,
                'tier' => 'core',
                'title' => __('Add your first coach'),
                'description' => __('Add trainers and staff so they can be assigned to classes and members'),
                'completed' => $coachCount > 0,
                'status_label' => $coachCount > 0 ? __('Done') : __('Next'),
                'action_label' => $coachCount > 0 ? __('View Coaches') : __('Add Coach'),
                'url' => route('onboarding.index', ['step' => 4]),
                'dependency' => null,
            ],
            [
                'key' => 'first_member',
                'step' => 5,
                'tier' => 'core',
                'title' => __('Register your first member'),
                'description' => __('Add members manually or import your existing member CSV'),
                'completed' => $memberCount > 0,
                'status_label' => $memberCount > 0 ? __('Done') : __('Next'),
                'action_label' => $memberCount > 0 ? __('View Members') : __('Add First Member'),
                'url' => route('onboarding.index', ['step' => 5]),
                'dependency' => $planCount === 0 ? __('Tip: Create a membership plan first to enrol immediately, or register now and enrol later.') : null,
            ],
            [
                'key' => 'first_class',
                'step' => 6,
                'tier' => 'recommended',
                'title' => __('Create your first class'),
                'description' => __('Set schedules, capacity and assign a coach'),
                'completed' => $classCount > 0,
                'status_label' => $classCount > 0 ? __('Done') : __('Next'),
                'action_label' => $classCount > 0 ? __('View Classes') : __('Create Class'),
                'url' => route('onboarding.index', ['step' => 6]),
                'dependency' => $coachCount === 0 ? __('You can also add a coach inline while creating a class.') : null,
            ],
            [
                'key' => 'payments',
                'step' => 7,
                'tier' => 'optional',
                'title' => __('Connect payments'),
                'description' => __('Configure Stripe, PayPal, Paystack or bank transfer details'),
                'completed' => $hasPayments,
                'status_label' => $hasPayments ? __('Done') : __('Optional'),
                'action_label' => __('Payment Settings'),
                'url' => route('setting.index'),
                'dependency' => null,
            ],
            [
                'key' => 'communication',
                'step' => 7,
                'tier' => 'optional',
                'title' => __('Connect WhatsApp & Email'),
                'description' => __('Enable automated reminders, receipts and follow-ups'),
                'completed' => $hasComm,
                'status_label' => $hasComm ? __('Done') : __('Optional'),
                'action_label' => __('Connect Channels'),
                'url' => route('communication.whatsapp.settings'),
                'dependency' => null,
            ],
        ];

        $coreAndRec = array_values(array_filter($tasks, fn ($t) => in_array($t['tier'], ['core', 'recommended'], true)));
        $completedPrimary = count(array_filter($coreAndRec, fn ($t) => $t['completed']));
        $totalPrimary = count($coreAndRec);
        $completedAll = count(array_filter($tasks, fn ($t) => $t['completed']));

        $savedStepRow = DB::table('settings')->where('parent_id', $orgId)->where('name', 'onboarding_current_step')->value('value');
        $firstIncompleteStep = collect($tasks)->firstWhere('completed', false)['step'] ?? 8;

        return [
            'tasks' => $tasks,
            'completed_primary' => $completedPrimary,
            'total_primary' => $totalPrimary,
            'completed_all' => $completedAll,
            'total_all' => count($tasks),
            'percent' => $totalPrimary > 0 ? (int) round(($completedPrimary / $totalPrimary) * 100) : 100,
            'is_core_complete' => $completedPrimary >= $totalPrimary,
            'resume_step' => $savedStepRow ? (int) $savedStepRow : (int) $firstIncompleteStep,
            'recommendation' => $this->smartRecommendation($orgId, $planCount, $coachCount, $memberCount, $classCount),
        ];
    }

    public function smartRecommendation(int $orgId, int $planCount, int $coachCount, int $memberCount, int $classCount): ?array
    {
        $dismissedJson = DB::table('settings')->where('parent_id', $orgId)->where('name', 'dismissed_recommendations')->value('value');
        $dismissed = is_string($dismissedJson) ? (json_decode($dismissedJson, true) ?: []) : [];

        $candidates = [];

        if ($planCount === 0) {
            $candidates[] = [
                'key' => 'no_plans',
                'message' => __('Create a membership plan before enrolling members.'),
                'cta_label' => __('Create Membership Plan'),
                'cta_url' => route('onboarding.index', ['step' => 3]),
            ];
        }

        if ($coachCount === 0) {
            $candidates[] = [
                'key' => 'no_coaches',
                'message' => __('Add your first coach to assign trainers to classes and members.'),
                'cta_label' => __('Add First Coach'),
                'cta_url' => route('onboarding.index', ['step' => 4]),
            ];
        }

        if ($memberCount === 0) {
            $candidates[] = [
                'key' => 'no_members',
                'message' => __('Register your first member, then assign a membership and book them into a class.'),
                'cta_label' => __('Add Your First Member'),
                'cta_url' => route('trainees.create'),
            ];
        } else {
            $unassignedMembers = TraineeDetail::where('parent_id', $orgId)
                ->where(function ($q) {
                    $q->whereNull('membership_plan')->orWhere('membership_plan', 0);
                })
                ->count();
            if ($unassignedMembers > 0 && $planCount > 0) {
                $candidates[] = [
                    'key' => 'members_without_plan',
                    'message' => __('Assign memberships to your :count registered member(s) who do not have an active plan yet.', ['count' => $unassignedMembers]),
                    'cta_label' => __('Enrol Members'),
                    'cta_url' => route('trainees.index'),
                ];
            }
        }

        if ($classCount > 0) {
            $scheduledClassIds = ClassSchedule::where('parent_id', $orgId)->pluck('classes_id')->unique()->count();
            if ($scheduledClassIds < $classCount) {
                $candidates[] = [
                    'key' => 'classes_without_schedule',
                    'message' => __('Add weekly schedules to your classes so members can be booked.'),
                    'cta_label' => __('Review Classes'),
                    'cta_url' => route('classes.index'),
                ];
            }
        }

        $openEnquiries = Contact::where('parent_id', $orgId)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereIn('status', ['new', 'follow_up', 'trial_booked']);
            })
            ->count();
        if ($openEnquiries > 0) {
            $candidates[] = [
                'key' => 'open_enquiries',
                'message' => __('You have :count open enquiry(s) ready for follow-up or conversion to member.', ['count' => $openEnquiries]),
                'cta_label' => __('Open Enquiries'),
                'cta_url' => route('contact.index'),
            ];
        }

        foreach ($candidates as $rec) {
            if (! in_array($rec['key'], $dismissed, true)) {
                return $rec;
            }
        }

        return null;
    }
}
