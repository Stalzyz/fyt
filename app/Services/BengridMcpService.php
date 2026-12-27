<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\TraineeDetail;
use App\Models\User;
use Carbon\Carbon;

class BengridMcpService
{
    /**
     * MCP tools/list definitions with strict JSON Schemas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toolDefinitions(): array
    {
        return [
            [
                'name' => 'get_gym_summary',
                'description' => 'Get today\'s live gym snapshot: total members, expiring soon count, today\'s check-ins, unpaid invoices, open enquiries, and connected biometric doors.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'list_members',
                'description' => 'Search or list gym members by name, email, phone, or membership status (all, active, expiring_soon, expired).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Optional name, email, or phone query'],
                        'status' => ['type' => 'string', 'enum' => ['all', 'active', 'expiring_soon', 'expired'], 'description' => 'Filter by membership status'],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'description' => 'Max records (default 15)'],
                    ],
                ],
            ],
            [
                'name' => 'get_today_checkins',
                'description' => 'List members who checked in today via Reception QR or eSSL Biometric door.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'Optional YYYY-MM-DD date (defaults to today)'],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100],
                    ],
                ],
            ],
            [
                'name' => 'list_overdue_invoices',
                'description' => 'List unpaid or partially paid member invoices with balance due and contact details.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
                    ],
                ],
            ],
            [
                'name' => 'list_leads',
                'description' => 'List recent gym enquiries and CRM leads.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
                    ],
                ],
            ],
            [
                'name' => 'create_lead',
                'description' => 'Create a new gym enquiry / CRM lead in Bengrid.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['name', 'contact_number'],
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Lead full name'],
                        'contact_number' => ['type' => 'string', 'description' => 'Phone or WhatsApp number'],
                        'email' => ['type' => 'string', 'description' => 'Optional email address'],
                        'subject' => ['type' => 'string', 'description' => 'Goal or enquiry subject (e.g. Personal Training)'],
                        'message' => ['type' => 'string', 'description' => 'Additional notes'],
                    ],
                ],
            ],
            [
                'name' => 'list_membership_plans',
                'description' => 'List all gym membership plans and prices.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'list_biometric_doors',
                'description' => 'List connected eSSL ADMS biometric door devices, their online status, and last seen time.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
        ];
    }

    /**
     * Execute a named tool strictly scoped to $tenantId.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function callTool(int $tenantId, string $toolName, array $args = []): array
    {
        return match ($toolName) {
            'get_gym_summary' => $this->getGymSummary($tenantId),
            'list_members' => $this->listMembers($tenantId, $args),
            'get_today_checkins' => $this->getTodayCheckins($tenantId, $args),
            'list_overdue_invoices' => $this->listOverdueInvoices($tenantId, $args),
            'list_leads' => $this->listLeads($tenantId, $args),
            'create_lead' => $this->createLead($tenantId, $args),
            'list_membership_plans' => $this->listMembershipPlans($tenantId),
            'list_biometric_doors' => $this->listBiometricDoors($tenantId),
            default => throw new \InvalidArgumentException("Unknown MCP tool: {$toolName}"),
        };
    }

    protected function getGymSummary(int $tenantId): array
    {
        $today = Carbon::today()->toDateString();
        $in7Days = Carbon::today()->addDays(7)->toDateString();
        $orgSettings = settingsById($tenantId);
        $currency = $orgSettings['CURRENCY_SYMBOL'] ?? '₹';

        $totalMembers = User::where('parent_id', $tenantId)->where('type', 'trainee')->count();
        $todayCheckins = Attendance::where('parent_id', $tenantId)->whereDate('date', $today)->count();

        $expiringSoon = TraineeDetail::where('parent_id', $tenantId)
            ->whereNotNull('membership_expiry_date')
            ->whereBetween('membership_expiry_date', [$today, $in7Days])
            ->count();

        $unpaidInvoices = Invoice::where('parent_id', $tenantId)
            ->whereIn('status', ['unpaid', 'partial_paid'])
            ->count();

        $totalLeads = Contact::where('parent_id', $tenantId)->count();
        $biometricDoors = BiometricDevice::where('parent_id', $tenantId)->count();

        return [
            'gym_name' => $orgSettings['company_name'] ?? $orgSettings['app_name'] ?? 'Bengrid Gym',
            'date' => $today,
            'currency' => $currency,
            'total_members' => $totalMembers,
            'today_checkins' => $todayCheckins,
            'memberships_expiring_next_7_days' => $expiringSoon,
            'unpaid_or_partial_invoices' => $unpaidInvoices,
            'total_leads' => $totalLeads,
            'biometric_doors_configured' => $biometricDoors,
        ];
    }

    protected function listMembers(int $tenantId, array $args): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        $status = (string) ($args['status'] ?? 'all');
        $limit = max(1, min(50, (int) ($args['limit'] ?? 15)));
        $today = Carbon::today()->toDateString();
        $in7Days = Carbon::today()->addDays(7)->toDateString();

        $query = User::where('parent_id', $tenantId)
            ->where('type', 'trainee')
            ->with('traineeDetail.membership');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->whereHas('traineeDetail', fn ($q) => $q->whereNull('membership_expiry_date')->orWhere('membership_expiry_date', '>=', $today));
        } elseif ($status === 'expiring_soon') {
            $query->whereHas('traineeDetail', fn ($q) => $q->whereBetween('membership_expiry_date', [$today, $in7Days]));
        } elseif ($status === 'expired') {
            $query->whereHas('traineeDetail', fn ($q) => $q->whereNotNull('membership_expiry_date')->where('membership_expiry_date', '<', $today));
        }

        $members = $query->latest()->limit($limit)->get()->map(function (User $u) {
            $d = $u->traineeDetail;
            return [
                'id' => $u->id,
                'name' => $u->name,
                'phone' => $u->phone_number,
                'email' => $u->email,
                'plan' => $d?->membership?->title ?? 'None',
                'expiry_date' => $d?->membership_expiry_date,
                'biometric_override' => $d?->biometric_access_override ?? 'auto',
            ];
        })->values()->all();

        return ['count' => count($members), 'members' => $members];
    }

    protected function getTodayCheckins(int $tenantId, array $args): array
    {
        $date = ! empty($args['date']) ? Carbon::parse((string) $args['date'])->toDateString() : Carbon::today()->toDateString();
        $limit = max(1, min(100, (int) ($args['limit'] ?? 30)));

        $rows = Attendance::where('parent_id', $tenantId)
            ->whereDate('date', $date)
            ->with('users')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Attendance $a) => [
                'id' => $a->id,
                'member_name' => $a->users?->name ?? ('User #' . $a->user_id),
                'date' => $a->date,
                'checked_in_time' => $a->checked_in_time,
                'checked_out_time' => $a->checked_out_time,
                'notes' => $a->notes,
            ])
            ->values()
            ->all();

        return ['date' => $date, 'count' => count($rows), 'checkins' => $rows];
    }

    protected function listOverdueInvoices(int $tenantId, array $args): array
    {
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));
        $currency = settingsById($tenantId)['CURRENCY_SYMBOL'] ?? '₹';

        $invoices = Invoice::where('parent_id', $tenantId)
            ->whereIn('status', ['unpaid', 'partial_paid'])
            ->with('users')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Invoice $inv) => [
                'invoice_id' => $inv->invoice_id,
                'member_name' => $inv->users?->name ?? ('User #' . $inv->user_id),
                'member_phone' => $inv->users?->phone_number,
                'status' => $inv->status,
                'due_date' => $inv->invoice_due_date,
                'total_amount' => $inv->getInvoiceSubTotalAmount(),
                'balance_due' => $inv->getInvoiceDueAmount(),
                'currency' => $currency,
            ])
            ->values()
            ->all();

        return ['count' => count($invoices), 'invoices' => $invoices];
    }

    protected function listLeads(int $tenantId, array $args): array
    {
        $limit = max(1, min(50, (int) ($args['limit'] ?? 15)));

        $leads = Contact::where('parent_id', $tenantId)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
                'contact_number' => $c->contact_number,
                'subject' => $c->subject,
                'message' => $c->message,
                'created_at' => optional($c->created_at)->toDateTimeString(),
            ])
            ->values()
            ->all();

        return ['count' => count($leads), 'leads' => $leads];
    }

    protected function createLead(int $tenantId, array $args): array
    {
        $name = trim((string) ($args['name'] ?? ''));
        $phone = trim((string) ($args['contact_number'] ?? ''));
        if ($name === '' || $phone === '') {
            throw new \InvalidArgumentException('Both name and contact_number are required.');
        }

        $contact = Contact::create([
            'parent_id' => $tenantId,
            'name' => $name,
            'contact_number' => $phone,
            'email' => trim((string) ($args['email'] ?? '')) ?: null,
            'subject' => trim((string) ($args['subject'] ?? 'MCP Lead Enquiry')),
            'message' => trim((string) ($args['message'] ?? 'Created via Meta Muse MCP connector')),
        ]);

        return [
            'ok' => true,
            'lead' => [
                'id' => $contact->id,
                'name' => $contact->name,
                'contact_number' => $contact->contact_number,
                'subject' => $contact->subject,
            ],
        ];
    }

    protected function listMembershipPlans(int $tenantId): array
    {
        $currency = settingsById($tenantId)['CURRENCY_SYMBOL'] ?? '₹';

        $plans = Membership::where('parent_id', $tenantId)
            ->orderBy('amount')
            ->get()
            ->map(fn (Membership $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'package' => Membership::$package[strtolower((string) $m->package)] ?? ucfirst((string) $m->package),
                'amount' => (float) $m->amount,
                'currency' => $currency,
                'notes' => $m->notes,
            ])
            ->values()
            ->all();

        return ['count' => count($plans), 'plans' => $plans];
    }

    protected function listBiometricDoors(int $tenantId): array
    {
        $owner = User::find($tenantId);
        if ($owner && ! $owner->hasPackageFeature('enabled_biometric')) {
            throw new \InvalidArgumentException('Biometric door access (enabled_biometric) is disabled for this gym.');
        }

        $doors = BiometricDevice::where('parent_id', $tenantId)
            ->get()
            ->map(fn (BiometricDevice $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'serial_number' => $d->serial_number,
                'model' => $d->device_model,
                'is_online' => $d->isOnline(),
                'last_seen_at' => optional($d->last_seen_at)->toDateTimeString(),
                'grace_days' => (int) $d->grace_days,
            ])
            ->values()
            ->all();

        return ['count' => count($doors), 'doors' => $doors];
    }
}
