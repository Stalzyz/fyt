<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\Invoice;
use App\Models\McpApiToken;
use App\Models\McpAuditLog;
use App\Models\Outlet;
use App\Models\PackageTransaction;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class BengridSuperAdminMcpService
{
    public function __construct(
        protected BengridMcpService $tenantMcp
    ) {}

    /**
     * All Super Admin MCP tool definitions (26 tools covering Vendor, Pricing, Feature, Hardware & Ops).
     *
     * @return array<int, array<string, mixed>>
     */
    public function toolDefinitions(): array
    {
        return [
            // --- A. VENDOR (GYM TENANT) MANAGEMENT ---
            [
                'name' => 'list_gyms',
                'description' => '[Super Admin] Search and filter gym tenants by search, status (trial|active|suspended|expired|deleted), planId, city, or created range with member/door counts.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'enum' => ['all', 'trial', 'active', 'suspended', 'expired', 'deleted']],
                        'planId' => ['type' => 'integer'],
                        'city' => ['type' => 'string'],
                        'createdFrom' => ['type' => 'string'],
                        'createdTo' => ['type' => 'string'],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100],
                    ],
                ],
            ],
            [
                'name' => 'get_gym',
                'description' => '[Super Admin] Get full profile, owner contact, white-label domain, plan, licence/expiry, resolved feature flags, limits, and usage for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'create_gym',
                'description' => '[Super Admin] Provision a new gym tenant with owner account, city/branch, plan, trial days, and optional white-label domain. Returns gymId and one-time tenant token.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['name', 'ownerName', 'email'],
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'ownerName' => ['type' => 'string'],
                        'email' => ['type' => 'string'],
                        'phone' => ['type' => 'string'],
                        'city' => ['type' => 'string'],
                        'planId' => ['type' => 'integer'],
                        'trialDays' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 365],
                        'whitelabelDomain' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'update_gym',
                'description' => '[Super Admin] Update gym profile, owner contact, white-label domain, or active status for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'name' => ['type' => 'string'],
                        'ownerName' => ['type' => 'string'],
                        'email' => ['type' => 'string'],
                        'phone' => ['type' => 'string'],
                        'whitelabelDomain' => ['type' => 'string'],
                        'isActive' => ['type' => 'boolean'],
                    ],
                ],
            ],
            [
                'name' => 'suspend_gym',
                'description' => '[Super Admin] Suspend a gym tenant with explicit doorBehavior (block_new_checkins | full_lock) and reason.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'doorBehavior'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'doorBehavior' => ['type' => 'string', 'enum' => ['block_new_checkins', 'full_lock']],
                        'reason' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'reactivate_gym',
                'description' => '[Super Admin] Reactivate a suspended gym tenant and restore door access.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'delete_gym',
                'description' => '[Super Admin] Soft-delete a gym tenant and return a full export snapshot (restorable via restore_gym).',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'restore_gym',
                'description' => '[Super Admin] Restore a previously soft-deleted gym tenant.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'impersonate_read',
                'description' => '[Super Admin] Read-only support view of any tenant tool (get_gym_summary, list_members, get_today_checkins, list_overdue_invoices, list_leads, list_membership_plans, list_biometric_doors) for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'tool'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'tool' => [
                            'type' => 'string',
                            'enum' => ['get_gym_summary', 'list_members', 'get_today_checkins', 'list_overdue_invoices', 'list_leads', 'list_membership_plans', 'list_biometric_doors'],
                        ],
                        'arguments' => ['type' => 'object'],
                    ],
                ],
            ],

            // --- B. PRICING & SUBSCRIPTION CONTROL ---
            [
                'name' => 'list_pricing_plans',
                'description' => '[Super Admin] List all dynamic subscription pricing plans from the database with amounts, intervals, limits, and feature flags.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
            ],
            [
                'name' => 'create_pricing_plan',
                'description' => '[Super Admin] Create a new subscription pricing plan with limits and trial days.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['title', 'packageAmount', 'interval'],
                    'properties' => [
                        'title' => ['type' => 'string'],
                        'packageAmount' => ['type' => 'number'],
                        'interval' => ['type' => 'string', 'enum' => ['Monthly', 'Quarterly', 'Yearly', 'Unlimited']],
                        'trialDays' => ['type' => 'integer'],
                        'traineeLimit' => ['type' => 'integer'],
                        'outletLimit' => ['type' => 'integer'],
                        'biometricDeviceLimit' => ['type' => 'integer'],
                        'userLimit' => ['type' => 'integer'],
                        'isPublic' => ['type' => 'boolean'],
                    ],
                ],
            ],
            [
                'name' => 'update_pricing_plan',
                'description' => '[Super Admin] Update an existing subscription pricing plan by planId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['planId'],
                    'properties' => [
                        'planId' => ['type' => 'integer'],
                        'title' => ['type' => 'string'],
                        'packageAmount' => ['type' => 'number'],
                        'interval' => ['type' => 'string', 'enum' => ['Monthly', 'Quarterly', 'Yearly', 'Unlimited']],
                        'trialDays' => ['type' => 'integer'],
                        'traineeLimit' => ['type' => 'integer'],
                        'outletLimit' => ['type' => 'integer'],
                        'biometricDeviceLimit' => ['type' => 'integer'],
                        'isPublic' => ['type' => 'boolean'],
                    ],
                ],
            ],
            [
                'name' => 'assign_plan',
                'description' => '[Super Admin] Assign a subscription plan to explicit gymId with optional discount, custom price override, start date, and reason; reconciles revenue ledger.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'planId'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'planId' => ['type' => 'integer'],
                        'startDate' => ['type' => 'string'],
                        'discountAmount' => ['type' => 'number'],
                        'customPrice' => ['type' => 'number'],
                        'reason' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'list_subscriptions',
                'description' => '[Super Admin] List active/trial/expired gym subscriptions with renewal date, amount, and payment state.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['all', 'active', 'trial', 'expired']],
                        'limit' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'record_payment',
                'description' => '[Super Admin] Record a manual subscription payment for explicit gymId in PackageTransaction.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'amount'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'planId' => ['type' => 'integer'],
                        'amount' => ['type' => 'number'],
                        'paymentType' => ['type' => 'string'],
                        'notes' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'extend_trial',
                'description' => '[Super Admin] Extend a gym\'s trial or subscription expiry by N days.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'days'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 365],
                        'reason' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'apply_credit',
                'description' => '[Super Admin] Apply a billing credit/adjustment entry for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'amount', 'reason'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'amount' => ['type' => 'number'],
                        'reason' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'revenue_report',
                'description' => '[Super Admin] Platform revenue report: total collections, collections by month and plan, estimated MRR, trials expiring in 7 days, and expired/churned gyms.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
            ],

            // --- C. FEATURE & HARDWARE CONTROL ---
            [
                'name' => 'list_feature_flags',
                'description' => '[Super Admin] List all controllable feature flag keys and resource limit keys.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
            ],
            [
                'name' => 'set_gym_features',
                'description' => '[Super Admin] Toggle per-gym feature overrides (e.g. enabled_biometric, enabled_whatsapp, enabled_whitelabel, enabled_qr_checkin) for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'features'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'features' => ['type' => 'object'],
                    ],
                ],
            ],
            [
                'name' => 'set_limits',
                'description' => '[Super Admin] Set per-gym resource limit overrides (trainee_limit, outlet_limit, biometric_device_limit, user_limit, whatsapp_limit) for explicit gymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['gymId', 'limits'],
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'limits' => ['type' => 'object'],
                    ],
                ],
            ],
            [
                'name' => 'list_all_doors',
                'description' => '[Super Admin] List all eSSL ADMS biometric doors across all gyms with online status and last seen.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
            ],
            [
                'name' => 'force_sync_door',
                'description' => '[Super Admin] Trigger an ADMS sync check / touch for an eSSL biometric door by doorId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['doorId'],
                    'properties' => ['doorId' => ['type' => 'integer']],
                ],
            ],
            [
                'name' => 'transfer_door',
                'description' => '[Super Admin] Transfer an eSSL biometric door device (doorId) to targetGymId.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['doorId', 'targetGymId'],
                    'properties' => [
                        'doorId' => ['type' => 'integer'],
                        'targetGymId' => ['type' => 'integer'],
                    ],
                ],
            ],

            // --- D. OPERATIONS & AUDIT ---
            [
                'name' => 'global_search',
                'description' => '[Super Admin] Search gyms, members, phone numbers, and invoices across all tenants.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['query'],
                    'properties' => [
                        'query' => ['type' => 'string'],
                        'limit' => ['type' => 'integer'],
                    ],
                ],
            ],
            [
                'name' => 'broadcast_gyms',
                'description' => '[Super Admin] Preview or send an in-app announcement to gym owners filtered by audience (all | trial_expiring | payment_due | active). Set confirm=true to send; otherwise previews recipient counts.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['audience', 'title', 'message'],
                    'properties' => [
                        'audience' => ['type' => 'string', 'enum' => ['all', 'trial_expiring', 'payment_due', 'active']],
                        'title' => ['type' => 'string'],
                        'message' => ['type' => 'string'],
                        'confirm' => ['type' => 'boolean'],
                    ],
                ],
            ],
            [
                'name' => 'system_health',
                'description' => '[Super Admin] Check DB connectivity, failed jobs count, ADMS biometric relay status, OpenAI API config, and recent MCP audit activity.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
            ],
            [
                'name' => 'list_audit_logs',
                'description' => '[Super Admin] View recent MCP audit log entries (who, tool, gymId, before/after, timestamp).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'gymId' => ['type' => 'integer'],
                        'limit' => ['type' => 'integer'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function toolNames(): array
    {
        return array_column($this->toolDefinitions(), 'name');
    }

    /**
     * Execute a Super Admin tool and return ['data' => ..., 'target_gym_id' => ..., 'before' => ..., 'after' => ...].
     *
     * @param  array<string, mixed>  $args
     * @return array{data: array<string, mixed>, target_gym_id: ?int, before: ?array, after: ?array}
     */
    public function callTool(string $toolName, array $args = []): array
    {
        return match ($toolName) {
            'list_gyms' => ['data' => $this->listGyms($args), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'get_gym' => $this->getGym($args),
            'create_gym' => $this->createGym($args),
            'update_gym' => $this->updateGym($args),
            'suspend_gym' => $this->suspendGym($args),
            'reactivate_gym' => $this->reactivateGym($args),
            'delete_gym' => $this->deleteGym($args),
            'restore_gym' => $this->restoreGym($args),
            'impersonate_read' => $this->impersonateRead($args),
            'list_pricing_plans' => ['data' => $this->listPricingPlans(), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'create_pricing_plan' => $this->createPricingPlan($args),
            'update_pricing_plan' => $this->updatePricingPlan($args),
            'assign_plan' => $this->assignPlan($args),
            'list_subscriptions' => ['data' => $this->listSubscriptions($args), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'record_payment' => $this->recordPayment($args),
            'extend_trial' => $this->extendTrial($args),
            'apply_credit' => $this->applyCredit($args),
            'revenue_report' => ['data' => $this->revenueReport(), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'list_feature_flags' => ['data' => $this->listFeatureFlags(), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'set_gym_features' => $this->setGymFeatures($args),
            'set_limits' => $this->setLimits($args),
            'list_all_doors' => ['data' => $this->listAllDoors(), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'force_sync_door' => $this->forceSyncDoor($args),
            'transfer_door' => $this->transferDoor($args),
            'global_search' => ['data' => $this->globalSearch($args), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'broadcast_gyms' => ['data' => $this->broadcastGyms($args), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'system_health' => ['data' => $this->systemHealth(), 'target_gym_id' => null, 'before' => null, 'after' => null],
            'list_audit_logs' => ['data' => $this->listAuditLogs($args), 'target_gym_id' => isset($args['gymId']) ? (int) $args['gymId'] : null, 'before' => null, 'after' => null],
            default => throw new \InvalidArgumentException("Unknown Super Admin MCP tool: {$toolName}"),
        };
    }

    protected function findGymOrFail(int $gymId, bool $includeDeleted = false): User
    {
        $q = User::where('id', $gymId)->where('type', 'owner');
        if (! $includeDeleted) {
            $q->whereNull('deleted_at');
        }
        $gym = $q->first();
        if (! $gym) {
            throw new \InvalidArgumentException("Gym tenant #{$gymId} not found.");
        }

        return $gym;
    }

    protected function listGyms(array $args): array
    {
        $status = (string) ($args['status'] ?? 'all');
        $search = trim((string) ($args['search'] ?? ''));
        $city = trim((string) ($args['city'] ?? ''));
        $limit = max(1, min(100, (int) ($args['limit'] ?? 30)));
        $today = Carbon::today()->toDateString();

        $q = User::where('type', 'owner');
        if ($status === 'deleted') {
            $q->whereNotNull('deleted_at');
        } else {
            $q->whereNull('deleted_at');
        }

        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }
        if (! empty($args['planId'])) {
            $q->where('subscription', (int) $args['planId']);
        }
        if (! empty($args['createdFrom'])) {
            $q->whereDate('created_at', '>=', $args['createdFrom']);
        }
        if (! empty($args['createdTo'])) {
            $q->whereDate('created_at', '<=', $args['createdTo']);
        }
        if ($status === 'suspended') {
            $q->where('is_active', 0);
        } elseif ($status === 'active') {
            $q->where('is_active', 1)->where(fn ($sub) => $sub->whereNull('subscription_expire_date')->orWhere('subscription_expire_date', '>=', $today));
        } elseif ($status === 'expired') {
            $q->whereNotNull('subscription_expire_date')->where('subscription_expire_date', '<', $today);
        }

        $gyms = $q->latest('id')->limit($limit)->get();

        $rows = [];
        foreach ($gyms as $g) {
            $outlet = Outlet::where('organization_id', $g->id)->first();
            if ($city !== '' && stripos((string) ($outlet?->city ?? ''), $city) === false) {
                continue;
            }
            $sub = Subscription::find($g->subscription);
            $st = $g->subscriptionStatus();
            if ($status === 'trial' && ! ($st['is_trial'] ?? false)) {
                continue;
            }
            $rows[] = [
                'gymId' => $g->id,
                'name' => $g->name,
                'email' => $g->email,
                'phone' => $g->phone_number,
                'city' => $outlet?->city,
                'is_active' => (bool) $g->is_active,
                'is_deleted' => $g->deleted_at !== null,
                'plan' => $sub?->title ?? 'None',
                'expiry_date' => $g->subscription_expire_date,
                'members_count' => User::where('parent_id', $g->id)->where('type', 'trainee')->count(),
                'doors_count' => BiometricDevice::where('parent_id', $g->id)->count(),
                'last_activity' => optional(Attendance::where('parent_id', $g->id)->latest('id')->first()?->created_at)->toDateTimeString(),
                'created_at' => optional($g->created_at)->toDateTimeString(),
            ];
        }

        return ['count' => count($rows), 'gyms' => $rows];
    }

    protected function getGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId'], true);
        $orgSettings = settingsById($gym->id);
        $sub = Subscription::find($gym->subscription);
        $status = $gym->subscriptionStatus();

        $features = [];
        foreach (array_keys(Subscription::featureCatalog()) as $key) {
            $features[$key] = $gym->hasPackageFeature($key);
        }

        $data = [
            'gymId' => $gym->id,
            'name' => $orgSettings['company_name'] ?? $gym->name,
            'owner_name' => $gym->name,
            'email' => $gym->email,
            'phone' => $gym->phone_number,
            'is_active' => (bool) $gym->is_active,
            'is_deleted' => $gym->deleted_at !== null,
            'whitelabel_domain' => $orgSettings['custom_domain'] ?? null,
            'whitelabel_slug' => $orgSettings['portal_slug'] ?? null,
            'suspension_door_behavior' => $orgSettings['suspension_door_behavior'] ?? null,
            'plan' => $sub ? ['id' => $sub->id, 'title' => $sub->title, 'interval' => $sub->interval, 'amount' => (float) $sub->package_amount] : null,
            'subscription_status' => $status,
            'feature_flags' => $features,
            'feature_overrides' => $gym->feature_overrides ?? [],
            'usage' => [
                'members' => User::where('parent_id', $gym->id)->where('type', 'trainee')->count(),
                'coaches' => User::where('parent_id', $gym->id)->where('type', 'trainer')->count(),
                'outlets' => Outlet::where('organization_id', $gym->id)->count(),
                'doors' => BiometricDevice::where('parent_id', $gym->id)->count(),
            ],
        ];

        return ['data' => $data, 'target_gym_id' => $gym->id, 'before' => null, 'after' => null];
    }

    protected function createGym(array $args): array
    {
        $email = strtolower(trim((string) $args['email']));
        if (User::where('email', $email)->exists()) {
            throw new \InvalidArgumentException("Email {$email} already exists.");
        }

        $plan = ! empty($args['planId'])
            ? Subscription::find((int) $args['planId'])
            : (Subscription::first());

        $trialDays = isset($args['trialDays']) ? (int) $args['trialDays'] : (int) ($plan?->trial_days ?? 7);
        $expireDate = $trialDays > 0
            ? Carbon::today()->addDays($trialDays)->toDateString()
            : (($plan && $plan->interval === 'Unlimited') ? null : Carbon::today()->addDays(30)->toDateString());

        $gym = User::create([
            'name' => trim((string) $args['ownerName']),
            'email' => $email,
            'password' => Hash::make(Str::random(16)),
            'type' => 'owner',
            'phone_number' => trim((string) ($args['phone'] ?? '')) ?: null,
            'lang' => 'english',
            'subscription' => $plan?->id ?? 1,
            'subscription_expire_date' => $expireDate,
            'parent_id' => 1,
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);

        $ownerRole = Role::where('name', 'owner')->first();
        if ($ownerRole && ! $gym->hasRole($ownerRole)) {
            $gym->assignRole($ownerRole);
        }

        $gymName = trim((string) $args['name']);
        $settings = [
            'company_name' => $gymName,
            'app_name' => $gymName,
            'company_email' => $email,
            'company_phone' => trim((string) ($args['phone'] ?? '')),
            'CURRENCY' => 'INR',
            'CURRENCY_SYMBOL' => '₹',
        ];
        if (! empty($args['whitelabelDomain'])) {
            $settings['custom_domain'] = trim((string) $args['whitelabelDomain']);
        }
        foreach ($settings as $k => $v) {
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $gym->id, 'name' => $k],
                ['value' => $v, 'type' => 'company', 'updated_at' => now(), 'created_at' => now()]
            );
        }

        Outlet::create([
            'organization_id' => $gym->id,
            'name' => $gymName . ' Main Branch',
            'city' => trim((string) ($args['city'] ?? 'Coimbatore')),
            'country' => 'India',
            'phone' => trim((string) ($args['phone'] ?? '')) ?: null,
            'timezone' => 'Asia/Kolkata',
            'is_active' => true,
        ]);

        $issued = McpApiToken::issueForTenant($gym->id, 'Tenant MCP Token', $gym->id);

        $result = [
            'ok' => true,
            'gymId' => $gym->id,
            'name' => $gymName,
            'email' => $email,
            'plan_id' => $gym->subscription,
            'trial_expiry' => $expireDate,
            'tenant_token' => $issued['plain'],
            'token_notice' => 'Store tenant_token securely — shown once only.',
        ];

        return ['data' => $result, 'target_gym_id' => $gym->id, 'before' => null, 'after' => ['gymId' => $gym->id, 'name' => $gymName, 'trial_expiry' => $expireDate]];
    }

    protected function updateGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $before = ['name' => $gym->name, 'email' => $gym->email, 'phone' => $gym->phone_number, 'is_active' => (bool) $gym->is_active];

        $updates = [];
        if (isset($args['ownerName'])) {
            $updates['name'] = trim((string) $args['ownerName']);
        }
        if (isset($args['email'])) {
            $updates['email'] = strtolower(trim((string) $args['email']));
        }
        if (isset($args['phone'])) {
            $updates['phone_number'] = trim((string) $args['phone']);
        }
        if (isset($args['isActive'])) {
            $updates['is_active'] = $args['isActive'] ? 1 : 0;
        }
        if (count($updates) > 0) {
            $gym->update($updates);
        }

        if (isset($args['name'])) {
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $gym->id, 'name' => 'company_name'],
                ['value' => trim((string) $args['name']), 'type' => 'company', 'updated_at' => now(), 'created_at' => now()]
            );
        }
        if (isset($args['whitelabelDomain'])) {
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $gym->id, 'name' => 'custom_domain'],
                ['value' => trim((string) $args['whitelabelDomain']), 'type' => 'company', 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $gym->refresh();
        $after = ['name' => $gym->name, 'email' => $gym->email, 'phone' => $gym->phone_number, 'is_active' => (bool) $gym->is_active];

        return ['data' => ['ok' => true, 'gymId' => $gym->id, 'updated' => $after], 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $after];
    }

    protected function suspendGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $behavior = (string) $args['doorBehavior'];
        $before = ['is_active' => (bool) $gym->is_active];

        $gym->update(['is_active' => 0]);

        DB::table('settings')->updateOrInsert(
            ['parent_id' => $gym->id, 'name' => 'suspension_door_behavior'],
            ['value' => $behavior, 'type' => 'company', 'updated_at' => now(), 'created_at' => now()]
        );

        $affectedDoors = 0;
        if ($behavior === 'full_lock') {
            $affectedDoors = BiometricDevice::where('parent_id', $gym->id)->update(['is_active' => false]);
        }

        $after = ['is_active' => false, 'door_behavior' => $behavior, 'doors_locked' => $affectedDoors, 'reason' => $args['reason'] ?? null];

        return ['data' => array_merge(['ok' => true, 'gymId' => $gym->id], $after), 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $after];
    }

    protected function reactivateGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $before = ['is_active' => (bool) $gym->is_active];

        $gym->update(['is_active' => 1]);
        DB::table('settings')->where('parent_id', $gym->id)->where('name', 'suspension_door_behavior')->delete();
        $restoredDoors = BiometricDevice::where('parent_id', $gym->id)->update(['is_active' => true]);

        $after = ['is_active' => true, 'doors_restored' => $restoredDoors];

        return ['data' => array_merge(['ok' => true, 'gymId' => $gym->id], $after), 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $after];
    }

    protected function deleteGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $exportSnapshot = $this->getGym(['gymId' => $gym->id])['data'];

        DB::table('users')->where('id', $gym->id)->update([
            'is_active' => 0,
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'data' => ['ok' => true, 'gymId' => $gym->id, 'soft_deleted' => true, 'export_snapshot' => $exportSnapshot],
            'target_gym_id' => $gym->id,
            'before' => ['deleted_at' => null, 'is_active' => (bool) $gym->is_active],
            'after' => ['deleted_at' => now()->toDateTimeString(), 'is_active' => false],
        ];
    }

    protected function restoreGym(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId'], true);

        DB::table('users')->where('id', $gym->id)->update([
            'is_active' => 1,
            'deleted_at' => null,
            'updated_at' => now(),
        ]);

        return [
            'data' => ['ok' => true, 'gymId' => $gym->id, 'restored' => true],
            'target_gym_id' => $gym->id,
            'before' => ['deleted_at' => (string) $gym->deleted_at],
            'after' => ['deleted_at' => null, 'is_active' => true],
        ];
    }

    protected function impersonateRead(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $tool = (string) $args['tool'];
        $allowedReadTools = [
            'get_gym_summary',
            'list_members',
            'get_today_checkins',
            'list_overdue_invoices',
            'list_leads',
            'list_membership_plans',
            'list_biometric_doors',
        ];
        if (! in_array($tool, $allowedReadTools, true)) {
            throw new \InvalidArgumentException("Tool '{$tool}' is not allowed in read-only impersonation.");
        }

        $toolArgs = is_array($args['arguments'] ?? null) ? $args['arguments'] : [];
        $result = $this->tenantMcp->callTool($gym->id, $tool, $toolArgs);

        return ['data' => ['gymId' => $gym->id, 'tool' => $tool, 'result' => $result], 'target_gym_id' => $gym->id, 'before' => null, 'after' => null];
    }

    protected function listPricingPlans(): array
    {
        $plans = Subscription::orderBy('package_amount')->get()->map(fn (Subscription $s) => [
            'planId' => $s->id,
            'title' => $s->title,
            'interval' => $s->interval,
            'package_amount' => (float) $s->package_amount,
            'trial_days' => (int) ($s->trial_days ?? 0),
            'limits' => [
                'trainee_limit' => (int) $s->trainee_limit,
                'outlet_limit' => (int) $s->outlet_limit,
                'biometric_device_limit' => (int) $s->biometric_device_limit,
                'user_limit' => (int) $s->user_limit,
            ],
            'is_public' => (bool) $s->is_public,
        ])->values()->all();

        return ['count' => count($plans), 'plans' => $plans];
    }

    protected function createPricingPlan(array $args): array
    {
        $plan = Subscription::create([
            'title' => trim((string) $args['title']),
            'package_amount' => (float) $args['packageAmount'],
            'interval' => (string) $args['interval'],
            'trial_days' => (int) ($args['trialDays'] ?? 0),
            'trainee_limit' => (int) ($args['traineeLimit'] ?? 0),
            'outlet_limit' => (int) ($args['outletLimit'] ?? 1),
            'biometric_device_limit' => (int) ($args['biometricDeviceLimit'] ?? 1),
            'user_limit' => (int) ($args['userLimit'] ?? 5),
            'is_public' => isset($args['isPublic']) ? (bool) $args['isPublic'] : true,
            'enabled_logged_history' => true,
        ]);

        return ['data' => ['ok' => true, 'planId' => $plan->id, 'title' => $plan->title, 'amount' => (float) $plan->package_amount], 'target_gym_id' => null, 'before' => null, 'after' => $plan->toArray()];
    }

    protected function updatePricingPlan(array $args): array
    {
        $plan = Subscription::findOrFail((int) $args['planId']);
        $before = $plan->only(['title', 'package_amount', 'interval', 'trial_days', 'trainee_limit', 'outlet_limit', 'biometric_device_limit', 'is_public']);

        $map = [
            'title' => 'title',
            'packageAmount' => 'package_amount',
            'interval' => 'interval',
            'trialDays' => 'trial_days',
            'traineeLimit' => 'trainee_limit',
            'outletLimit' => 'outlet_limit',
            'biometricDeviceLimit' => 'biometric_device_limit',
            'isPublic' => 'is_public',
        ];
        $updates = [];
        foreach ($map as $argKey => $col) {
            if (array_key_exists($argKey, $args)) {
                $updates[$col] = $args[$argKey];
            }
        }
        $plan->update($updates);
        $after = $plan->fresh()->only(array_keys($before));

        return ['data' => ['ok' => true, 'planId' => $plan->id, 'updated' => $after], 'target_gym_id' => null, 'before' => $before, 'after' => $after];
    }

    protected function assignPlan(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $plan = Subscription::findOrFail((int) $args['planId']);
        $before = ['subscription' => $gym->subscription, 'subscription_expire_date' => $gym->subscription_expire_date];

        $start = ! empty($args['startDate']) ? Carbon::parse((string) $args['startDate']) : Carbon::today();
        $expiry = match ($plan->interval) {
            'Monthly' => $start->copy()->addMonth()->toDateString(),
            'Quarterly' => $start->copy()->addMonths(3)->toDateString(),
            'Yearly' => $start->copy()->addYear()->toDateString(),
            default => null,
        };

        $baseAmount = isset($args['customPrice']) ? (float) $args['customPrice'] : (float) $plan->package_amount;
        $discount = isset($args['discountAmount']) ? max(0.0, (float) $args['discountAmount']) : 0.0;
        $netAmount = max(0.0, $baseAmount - $discount);

        $gym->update([
            'subscription' => $plan->id,
            'subscription_expire_date' => $expiry,
        ]);

        $txId = 'MCP-' . strtoupper(Str::random(10));
        $tx = PackageTransaction::create([
            'user_id' => $gym->id,
            'subscription_id' => $plan->id,
            'subscription_transactions_id' => $txId,
            'amount' => $netAmount,
            'transaction_id' => $txId,
            'payment_status' => 'Success',
            'payment_type' => trim((string) ($args['reason'] ?? 'Super Admin Plan Assignment')),
            'holder_name' => $gym->name,
        ]);

        $after = [
            'subscription' => $plan->id,
            'plan_title' => $plan->title,
            'subscription_expire_date' => $expiry,
            'net_amount' => $netAmount,
            'discount' => $discount,
            'transaction_id' => $tx->transaction_id,
        ];

        return ['data' => array_merge(['ok' => true, 'gymId' => $gym->id], $after), 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $after];
    }

    protected function listSubscriptions(array $args): array
    {
        $limit = max(1, min(100, (int) ($args['limit'] ?? 30)));
        $statusFilter = (string) ($args['status'] ?? 'all');
        $gyms = User::where('type', 'owner')->whereNull('deleted_at')->latest('id')->limit($limit)->get();

        $rows = [];
        foreach ($gyms as $g) {
            $st = $g->subscriptionStatus();
            if ($statusFilter === 'expired' && ! ($st['is_expired'] ?? false)) {
                continue;
            }
            if ($statusFilter === 'trial' && ! ($st['is_trial'] ?? false)) {
                continue;
            }
            if ($statusFilter === 'active' && ($st['is_expired'] ?? false)) {
                continue;
            }
            $lastTx = PackageTransaction::where('user_id', $g->id)->latest('id')->first();
            $rows[] = [
                'gymId' => $g->id,
                'gym_name' => $g->name,
                'plan' => $st['plan_name'] ?? 'None',
                'interval' => $st['interval'] ?? null,
                'renewal_date' => $g->subscription_expire_date,
                'is_expired' => (bool) ($st['is_expired'] ?? false),
                'last_payment_amount' => $lastTx ? (float) $lastTx->amount : 0.0,
                'last_payment_status' => $lastTx?->payment_status ?? 'none',
            ];
        }

        return ['count' => count($rows), 'subscriptions' => $rows];
    }

    protected function recordPayment(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $txId = 'PAY-' . strtoupper(Str::random(10));
        $tx = PackageTransaction::create([
            'user_id' => $gym->id,
            'subscription_id' => (int) ($args['planId'] ?? $gym->subscription ?? 1),
            'subscription_transactions_id' => $txId,
            'amount' => (float) $args['amount'],
            'transaction_id' => $txId,
            'payment_status' => 'Success',
            'payment_type' => trim((string) ($args['paymentType'] ?? 'Manual UPI/Bank')),
            'holder_name' => trim((string) ($args['notes'] ?? $gym->name)),
        ]);

        return ['data' => ['ok' => true, 'gymId' => $gym->id, 'transaction_id' => $tx->transaction_id, 'amount' => (float) $tx->amount], 'target_gym_id' => $gym->id, 'before' => null, 'after' => ['transaction_id' => $tx->transaction_id, 'amount' => (float) $tx->amount]];
    }

    protected function extendTrial(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $days = (int) $args['days'];
        $before = ['subscription_expire_date' => $gym->subscription_expire_date];

        $base = ! empty($gym->subscription_expire_date) && Carbon::parse($gym->subscription_expire_date)->isFuture()
            ? Carbon::parse($gym->subscription_expire_date)
            : Carbon::today();
        $newExpiry = $base->addDays($days)->toDateString();

        $gym->update(['subscription_expire_date' => $newExpiry]);
        $after = ['subscription_expire_date' => $newExpiry, 'extended_days' => $days];

        return ['data' => array_merge(['ok' => true, 'gymId' => $gym->id], $after), 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $after];
    }

    protected function applyCredit(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $credit = abs((float) $args['amount']);
        $txId = 'CRD-' . strtoupper(Str::random(10));
        $tx = PackageTransaction::create([
            'user_id' => $gym->id,
            'subscription_id' => (int) ($gym->subscription ?? 1),
            'subscription_transactions_id' => $txId,
            'amount' => -$credit,
            'transaction_id' => $txId,
            'payment_status' => 'Credit',
            'payment_type' => 'Super Admin Credit',
            'holder_name' => trim((string) $args['reason']),
        ]);

        return ['data' => ['ok' => true, 'gymId' => $gym->id, 'credit_amount' => $credit, 'transaction_id' => $tx->transaction_id], 'target_gym_id' => $gym->id, 'before' => null, 'after' => ['credit' => $credit]];
    }

    protected function revenueReport(): array
    {
        $txs = PackageTransaction::where('payment_status', 'Success')->get();
        $totalCollected = round((float) $txs->sum('amount'), 2);

        $byMonth = $txs->groupBy(fn ($t) => optional($t->created_at)->format('Y-m') ?? 'unknown')
            ->map(fn ($grp) => round((float) $grp->sum('amount'), 2))
            ->all();

        $plansMap = Subscription::pluck('title', 'id')->all();
        $byPlan = $txs->groupBy('subscription_id')
            ->mapWithKeys(fn ($grp, $pid) => [($plansMap[$pid] ?? "Plan #{$pid}") => round((float) $grp->sum('amount'), 2)])
            ->all();

        $today = Carbon::today()->toDateString();
        $in7Days = Carbon::today()->addDays(7)->toDateString();
        $owners = User::where('type', 'owner')->whereNull('deleted_at')->get();

        $mrr = 0.0;
        $expiringTrials = 0;
        $churned = 0;
        foreach ($owners as $o) {
            $st = $o->subscriptionStatus();
            if ($st['is_expired'] ?? false) {
                $churned++;
                continue;
            }
            if (! empty($o->subscription_expire_date) && $o->subscription_expire_date >= $today && $o->subscription_expire_date <= $in7Days) {
                $expiringTrials++;
            }
            $sub = Subscription::find($o->subscription);
            if ($sub) {
                $mrr += match ($sub->interval) {
                    'Monthly' => (float) $sub->package_amount,
                    'Quarterly' => (float) $sub->package_amount / 3,
                    'Yearly' => (float) $sub->package_amount / 12,
                    default => 0.0,
                };
            }
        }

        return [
            'currency' => 'INR',
            'total_collected' => $totalCollected,
            'estimated_mrr' => round($mrr, 2),
            'collections_by_month' => $byMonth,
            'collections_by_plan' => $byPlan,
            'trials_expiring_next_7_days' => $expiringTrials,
            'expired_or_churned_gyms' => $churned,
            'total_active_gyms' => $owners->where('is_active', 1)->count(),
        ];
    }

    protected function listFeatureFlags(): array
    {
        return [
            'features' => Subscription::featureCatalog(),
            'limits' => ['trainee_limit', 'outlet_limit', 'biometric_device_limit', 'user_limit', 'whatsapp_limit'],
        ];
    }

    protected function setGymFeatures(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $overrides = is_array($gym->feature_overrides) ? $gym->feature_overrides : [];
        $before = $overrides['features'] ?? [];

        $features = is_array($overrides['features'] ?? null) ? $overrides['features'] : [];
        foreach (($args['features'] ?? []) as $k => $v) {
            $features[(string) $k] = (bool) $v;
        }
        $overrides['features'] = $features;
        $gym->update(['feature_overrides' => $overrides]);

        return ['data' => ['ok' => true, 'gymId' => $gym->id, 'features' => $features], 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $features];
    }

    protected function setLimits(array $args): array
    {
        $gym = $this->findGymOrFail((int) $args['gymId']);
        $overrides = is_array($gym->feature_overrides) ? $gym->feature_overrides : [];
        $before = $overrides['limits'] ?? [];

        $limits = is_array($overrides['limits'] ?? null) ? $overrides['limits'] : [];
        foreach (($args['limits'] ?? []) as $k => $v) {
            $limits[(string) $k] = (int) $v;
        }
        $overrides['limits'] = $limits;
        $gym->update(['feature_overrides' => $overrides]);

        return ['data' => ['ok' => true, 'gymId' => $gym->id, 'limits' => $limits], 'target_gym_id' => $gym->id, 'before' => $before, 'after' => $limits];
    }

    protected function listAllDoors(): array
    {
        $doors = BiometricDevice::latest('id')->get()->map(function (BiometricDevice $d) {
            $owner = User::find($d->parent_id);
            return [
                'doorId' => $d->id,
                'gymId' => $d->parent_id,
                'gym_name' => $owner?->name,
                'name' => $d->name,
                'serial_number' => $d->serial_number,
                'is_active' => (bool) $d->is_active,
                'is_online' => $d->isOnline(),
                'last_seen_at' => optional($d->last_seen_at)->toDateTimeString(),
            ];
        })->values()->all();

        return ['count' => count($doors), 'doors' => $doors];
    }

    protected function forceSyncDoor(array $args): array
    {
        $door = BiometricDevice::findOrFail((int) $args['doorId']);
        $door->touch();

        return ['data' => ['ok' => true, 'doorId' => $door->id, 'gymId' => $door->parent_id, 'serial_number' => $door->serial_number, 'sync_queued_at' => now()->toDateTimeString()], 'target_gym_id' => (int) $door->parent_id, 'before' => null, 'after' => ['doorId' => $door->id]];
    }

    protected function transferDoor(array $args): array
    {
        $door = BiometricDevice::findOrFail((int) $args['doorId']);
        $targetGym = $this->findGymOrFail((int) $args['targetGymId']);
        $before = ['parent_id' => $door->parent_id, 'outlet_id' => $door->outlet_id];

        $targetOutlet = Outlet::where('organization_id', $targetGym->id)->first();
        $door->update([
            'parent_id' => $targetGym->id,
            'outlet_id' => $targetOutlet?->id,
        ]);

        $after = ['parent_id' => $targetGym->id, 'outlet_id' => $targetOutlet?->id];

        return ['data' => ['ok' => true, 'doorId' => $door->id, 'transferred_to_gymId' => $targetGym->id], 'target_gym_id' => $targetGym->id, 'before' => $before, 'after' => $after];
    }

    protected function globalSearch(array $args): array
    {
        $q = trim((string) $args['query']);
        $limit = max(1, min(30, (int) ($args['limit'] ?? 10)));

        $gyms = User::where('type', 'owner')->whereNull('deleted_at')
            ->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone_number', 'like', "%{$q}%"))
            ->limit($limit)->get(['id', 'name', 'email', 'phone_number'])->toArray();

        $members = User::where('type', 'trainee')
            ->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone_number', 'like', "%{$q}%"))
            ->limit($limit)->get(['id', 'parent_id', 'name', 'email', 'phone_number'])->toArray();

        $invoices = Invoice::where('invoice_id', 'like', "%{$q}%")
            ->limit($limit)->get(['id', 'parent_id', 'invoice_id', 'status', 'invoice_due_date'])->toArray();

        return ['query' => $q, 'gyms' => $gyms, 'members' => $members, 'invoices' => $invoices];
    }

    protected function broadcastGyms(array $args): array
    {
        $audience = (string) $args['audience'];
        $today = Carbon::today()->toDateString();
        $in7Days = Carbon::today()->addDays(7)->toDateString();

        $q = User::where('type', 'owner')->whereNull('deleted_at')->where('is_active', 1);
        if ($audience === 'trial_expiring') {
            $q->whereBetween('subscription_expire_date', [$today, $in7Days]);
        } elseif ($audience === 'payment_due') {
            $q->whereNotNull('subscription_expire_date')->where('subscription_expire_date', '<', $today);
        } elseif ($audience === 'active') {
            $q->where(fn ($sub) => $sub->whereNull('subscription_expire_date')->orWhere('subscription_expire_date', '>=', $today));
        }

        $recipients = $q->get(['id', 'name', 'email']);

        if (empty($args['confirm'])) {
            return [
                'mode' => 'preview',
                'audience' => $audience,
                'recipient_count' => $recipients->count(),
                'sample_recipients' => $recipients->take(10)->toArray(),
                'instruction' => 'Re-call broadcast_gyms with confirm=true to dispatch.',
            ];
        }

        foreach ($recipients as $r) {
            AppNotification::create([
                'parent_id' => $r->id,
                'user_id' => $r->id,
                'title' => trim((string) $args['title']),
                'body' => trim((string) $args['message']),
                'category' => 'platform_broadcast',
                'data' => ['audience' => $audience],
            ]);
        }

        return [
            'mode' => 'sent',
            'audience' => $audience,
            'sent_count' => $recipients->count(),
        ];
    }

    protected function systemHealth(): array
    {
        $failedJobs = DB::getSchemaBuilder()->hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $totalDoors = BiometricDevice::count();
        $onlineDoors = BiometricDevice::all()->filter(fn ($d) => $d->isOnline())->count();

        return [
            'status' => 'healthy',
            'timestamp' => now()->toDateTimeString(),
            'database' => 'connected',
            'failed_jobs' => $failedJobs,
            'biometric_adms' => [
                'total_devices' => $totalDoors,
                'online_devices' => $onlineDoors,
            ],
            'openai_configured' => ! empty(config('services.openai.key') ?: env('OPENAI_API_KEY')),
            'mcp_audit_logs_24h' => McpAuditLog::where('created_at', '>=', now()->subDay())->count(),
        ];
    }

    protected function listAuditLogs(array $args): array
    {
        $limit = max(1, min(100, (int) ($args['limit'] ?? 25)));
        $q = McpAuditLog::latest('id');
        if (! empty($args['gymId'])) {
            $q->where('target_gym_id', (int) $args['gymId']);
        }

        return ['logs' => $q->limit($limit)->get()->toArray()];
    }
}
