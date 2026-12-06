<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Health;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Locker;
use App\Models\Membership;
use App\Models\NoticeBoard;
use App\Models\Product;
use App\Models\TraineeDetail;
use App\Models\Type;
use App\Models\User;
use App\Services\AppNotificationService;
use App\Services\ExpoPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class MobileModulesApiController extends Controller
{
    protected function orgIdFor(User $user): int
    {
        return in_array($user->type, ['owner', 'super admin'], true)
            ? (int) $user->id
            : (int) ($user->parent_id ?: $user->id);
    }

    protected function isOwnerOrStaff(User $user): bool
    {
        return ! in_array($user->type, ['trainee', 'trainer'], true);
    }

    protected function isCoachOrHigher(User $user): bool
    {
        return $user->type !== 'trainee';
    }

    // ─── 1. MEMBER DETAIL & 1-TAP RENEWAL ─────────────────────────────────────

    public function memberDetail(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Staff or coach access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $member = User::where('parent_id', $orgId)
            ->where('type', 'trainee')
            ->with(['traineeDetail.membership', 'traineeDetail.outlet'])
            ->find($id);

        if (! $member) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        $td = $member->traineeDetail;
        $expiry = $td?->membership_expiry_date;
        $daysLeft = $expiry ? (int) Carbon::today()->diffInDays(Carbon::parse($expiry)->startOfDay(), false) : null;

        $attendance = Attendance::where('parent_id', $orgId)
            ->where('user_id', $member->id)
            ->orderByDesc('date')
            ->limit(15)
            ->get(['id', 'date', 'checked_in_time', 'notes']);

        $invoices = Invoice::where('parent_id', $orgId)
            ->where('user_id', $member->id)
            ->with(['types', 'payments'])
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function ($inv) {
                $total = (float) $inv->getInvoiceSubTotalAmount();
                $due = max(0, (float) $inv->getInvoiceTotalDueAmount());

                return [
                    'id' => $inv->id,
                    'invoice_no' => invoicePrefix() . $inv->invoice_id,
                    'date' => $inv->invoice_date,
                    'status' => $inv->status,
                    'total' => $total,
                    'due' => $due,
                ];
            });

        $health = Health::where('parent_id', $orgId)
            ->where('user_id', $member->id)
            ->orderByDesc('measurement_date')
            ->limit(10)
            ->get()
            ->map(fn ($h) => [
                'id' => $h->id,
                'date' => $h->measurement_date,
                'metrics' => json_decode((string) $h->result, true) ?: [],
                'notes' => $h->notes,
            ]);

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone_number,
                'gender' => $td?->gender,
                'member_code' => $td?->trainee_id ? ('#' . $td->trainee_id) : null,
                'plan_id' => $td?->membership_plan,
                'plan_name' => $td?->membership?->title ?? 'No Plan',
                'trainer_assign' => $td?->trainer_assign,
                'outlet_id' => $td?->outlet_id,
                'is_active' => (bool) ($member->is_active ?? 1),
                'start_date' => $td?->membership_start_date,
                'expiry_date' => $expiry,
                'days_left' => $daysLeft,
                'outlet_name' => $td?->outlet?->name,
                'total_checkins' => Attendance::where('parent_id', $orgId)->where('user_id', $member->id)->count(),
            ],
            'attendance' => $attendance,
            'invoices' => $invoices,
            'health' => $health,
        ]);
    }

    public function renewMember(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $member = User::where('parent_id', $orgId)->where('type', 'trainee')->with('traineeDetail')->find($id);
        if (! $member || ! $member->traineeDetail) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        $data = $request->validate([
            'membership_plan' => ['required', 'integer'],
            'mark_paid' => ['nullable', 'boolean'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $plan = Membership::where('parent_id', $orgId)->find($data['membership_plan']);
        if (! $plan) {
            return response()->json(['success' => false, 'message' => 'Selected plan not found.'], 422);
        }

        $startDate = Carbon::today()->toDateString();
        $expiryDate = Membership::calculateExpiryDate($startDate, $plan->id);
        $markPaid = (bool) ($data['mark_paid'] ?? false);

        $invoiceNo = DB::transaction(function () use ($member, $plan, $startDate, $expiryDate, $markPaid, $data, $orgId) {
            $member->traineeDetail->update([
                'membership_plan' => $plan->id,
                'membership_start_date' => $startDate,
                'membership_expiry_date' => $expiryDate,
                'status' => 1,
            ]);

            $latestInv = Invoice::where('parent_id', $orgId)->latest('id')->first();
            $nextInvId = $latestInv ? ((int) $latestInv->invoice_id + 1) : 1;

            $invoice = Invoice::create([
                'invoice_id' => $nextInvId,
                'user_id' => $member->id,
                'invoice_date' => $startDate,
                'invoice_due_date' => $startDate,
                'status' => $markPaid ? 'paid' : 'unpaid',
                'notes' => 'Renewed via Bengrid Mobile App: ' . $plan->title,
                'parent_id' => $orgId,
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'type_id' => 0,
                'title' => $plan->title . ' (' . ucfirst(str_replace('_', ' ', (string) $plan->package)) . ')',
                'amount' => (float) $plan->amount,
                'description' => 'Membership Renewal',
            ]);

            if ($markPaid && (float) $plan->amount > 0) {
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'transaction_id' => md5(time() . $invoice->id),
                    'payment_type' => $data['payment_type'] ?? 'UPI',
                    'amount' => (float) $plan->amount,
                    'payment_date' => $startDate,
                    'notes' => 'Paid on renewal via Bengrid Mobile App',
                    'parent_id' => $orgId,
                ]);
            }

            return invoicePrefix() . $nextInvId;
        });

        app(AppNotificationService::class)->notifyUser(
            $member,
            $orgId,
            'Membership Renewed',
            "Your {$plan->title} plan is active until {$expiryDate} (Invoice {$invoiceNo}).",
            'renewal',
            ['screen' => 'Records', 'initialTab' => 'invoices']
        );

        return response()->json([
            'success' => true,
            'message' => "Renewed on {$plan->title}! Invoice {$invoiceNo} created.",
            'expiry_date' => $expiryDate,
        ]);
    }

    // ─── 2. LIVE ATTENDANCE FEED & MANUAL CHECK-IN ────────────────────────────

    public function todayAttendance(Request $request)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Staff or coach access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $today = Carbon::today()->toDateString();

        $records = Attendance::where('parent_id', $orgId)
            ->where('date', $today)
            ->with('users')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'user_id' => $a->user_id,
                'member_name' => $a->users?->name ?? 'Member',
                'member_phone' => $a->users?->phone_number,
                'date' => $a->date,
                'checked_in_time' => $a->checked_in_time,
                'checked_out_time' => $a->checked_out_time,
                'notes' => $a->notes,
            ]);

        return response()->json([
            'success' => true,
            'date' => $today,
            'count' => $records->count(),
            'records' => $records,
        ]);
    }

    public function manualCheckin(Request $request)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Staff or coach access required.'], 403);
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $orgId = $this->orgIdFor($user);
        $member = User::where('parent_id', $orgId)->where('type', 'trainee')->find($data['user_id']);
        if (! $member) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        $today = Carbon::today()->toDateString();
        $existing = Attendance::where('parent_id', $orgId)
            ->where('user_id', $member->id)
            ->where('date', $today)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'already_checked_in' => true,
                'message' => "{$member->name} is already checked in today at {$existing->checked_in_time}.",
            ]);
        }

        $att = Attendance::create([
            'user_id' => $member->id,
            'date' => $today,
            'checked_in_time' => now()->format('H:i:s'),
            'checked_out_time' => null,
            'parent_id' => $orgId,
            'notes' => $data['notes'] ?? ('Manual Check-In by ' . $user->name),
        ]);

        $coachId = $member->traineeDetail?->trainer_assign;
        if ($coachId && $coachId !== $user->id) {
            app(AppNotificationService::class)->notifyUser(
                User::find($coachId),
                $orgId,
                'Client Checked In',
                "{$member->name} just checked in.",
                'checkin',
                ['screen' => 'MemberDetail', 'memberId' => $member->id]
            );
        }

        return response()->json([
            'success' => true,
            'already_checked_in' => false,
            'message' => "{$member->name} checked in at {$att->checked_in_time}!",
        ], 201);
    }

    // ─── 3. EXPENSES & CASH REGISTER ──────────────────────────────────────────

    public function ownerExpenses(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::today()->startOfMonth()->toDateString();

        $expenses = Expense::where('parent_id', $orgId)
            ->with('types')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'expense_type' => (int) ($e->expense_type ?? 0),
                'category' => $e->types?->title ?? 'General',
                'amount' => (float) $e->amount,
                'date' => $e->date ?? optional($e->created_at)->toDateString(),
                'notes' => $e->notes,
            ]);

        $expenseTypes = Type::where('parent_id', $orgId)
            ->where('type', 'expense')
            ->get(['id', 'title']);

        $todayIncome = (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', $today)->sum('amount');
        $todayExpense = (float) Expense::where('parent_id', $orgId)->where('date', $today)->sum('amount');
        $monthIncome = (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', '>=', $monthStart)->sum('amount');
        $monthExpense = (float) Expense::where('parent_id', $orgId)->where('date', '>=', $monthStart)->sum('amount');

        return response()->json([
            'success' => true,
            'summary' => [
                'today_income' => $todayIncome,
                'today_expense' => $todayExpense,
                'today_net' => $todayIncome - $todayExpense,
                'month_income' => $monthIncome,
                'month_expense' => $monthExpense,
                'month_net' => $monthIncome - $monthExpense,
            ],
            'types' => $expenseTypes,
            'expenses' => $expenses,
        ]);
    }

    public function storeOwnerExpense(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_type' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $latest = Expense::where('parent_id', $orgId)->latest('id')->first();
        $nextId = $latest ? ((int) $latest->expense_id + 1) : 1;

        $expense = new Expense();
        $expense->expense_id = $nextId;
        $expense->title = trim($data['title']);
        $expense->expense_type = (int) ($data['expense_type'] ?? 0);
        $expense->amount = (float) $data['amount'];
        $expense->date = $data['date'] ?? Carbon::today()->toDateString();
        $expense->notes = $data['notes'] ?? '';
        $expense->parent_id = $orgId;
        $expense->save();

        return response()->json([
            'success' => true,
            'message' => 'Expense logged successfully!',
            'expense' => $expense,
        ], 201);
    }

    // ─── 4. CLASSES & EVENTS ──────────────────────────────────────────────────

    public function classesAndEvents(Request $request)
    {
        $orgId = $this->orgIdFor($request->user());

        $classes = Classes::where('parent_id', $orgId)
            ->orderByDesc('id')
            ->limit(40)
            ->get(['id', 'title', 'fees', 'notes']);

        $events = Event::where('parent_id', $orgId)
            ->with('eventType')
            ->orderByDesc('start_date')
            ->limit(30)
            ->get()
            ->map(fn ($ev) => [
                'id' => $ev->id,
                'title' => $ev->title,
                'type' => $ev->eventType?->title ?? 'Event',
                'start_date' => $ev->start_date,
                'end_date' => $ev->end_date,
                'status' => Event::status()[$ev->status] ?? 'Scheduled',
                'description' => $ev->description,
            ]);

        return response()->json([
            'success' => true,
            'classes' => $classes,
            'events' => $events,
        ]);
    }

    // ─── 5. HEALTH / BODY MEASUREMENTS TRACKER ────────────────────────────────

    public function healthRecords(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $query = Health::where('parent_id', $orgId)->with('users')->orderByDesc('measurement_date');

        if ($user->type === 'trainee') {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        $records = $query->limit(30)->get()->map(fn ($h) => [
            'id' => $h->id,
            'user_id' => $h->user_id,
            'member_name' => $h->users?->name ?? 'Member',
            'date' => $h->measurement_date,
            'metrics' => json_decode((string) $h->result, true) ?: [],
            'notes' => $h->notes,
        ]);

        return response()->json(['success' => true, 'records' => $records]);
    }

    public function storeHealthRecord(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $data = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'weight' => ['nullable', 'string', 'max:30'],
            'height' => ['nullable', 'string', 'max:30'],
            'waist' => ['nullable', 'string', 'max:30'],
            'chest' => ['nullable', 'string', 'max:30'],
            'fat' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $targetUserId = $user->type === 'trainee'
            ? $user->id
            : (int) ($data['user_id'] ?? $user->id);

        if ($user->type !== 'trainee' && $targetUserId !== $user->id) {
            $exists = User::where('parent_id', $orgId)->where('id', $targetUserId)->exists();
            if (! $exists) {
                return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
            }
        }

        $metrics = [];
        foreach (['Weight' => 'weight', 'Height' => 'height', 'Waist' => 'waist', 'Chest' => 'chest', 'Fat' => 'fat'] as $label => $key) {
            if (! empty($data[$key])) {
                $metrics[] = ['type' => $label, 'result' => trim((string) $data[$key])];
            }
        }

        if (count($metrics) === 0) {
            return response()->json(['success' => false, 'message' => 'Enter at least one measurement (e.g. Weight).'], 422);
        }

        Health::create([
            'user_id' => $targetUserId,
            'measurement_date' => Carbon::today()->toDateString(),
            'result' => json_encode($metrics),
            'notes' => $data['notes'] ?? '',
            'parent_id' => $orgId,
        ]);

        return response()->json(['success' => true, 'message' => 'Measurement saved!'], 201);
    }

    // ─── 6. NOTICE BOARD ──────────────────────────────────────────────────────

    public function notices(Request $request)
    {
        $orgId = $this->orgIdFor($request->user());
        $notices = NoticeBoard::where('parent_id', $orgId)
            ->orderByDesc('id')
            ->limit(30)
            ->get(['id', 'title', 'description', 'created_at']);

        return response()->json(['success' => true, 'notices' => $notices]);
    }

    public function storeNotice(Request $request, ExpoPushService $pushService)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
            'send_push' => ['nullable', 'boolean'],
        ]);

        $orgId = $this->orgIdFor($user);
        $notice = NoticeBoard::create([
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'parent_id' => $orgId,
        ]);

        if (! empty($data['send_push'])) {
            $members = User::where('parent_id', $orgId)->where('type', 'trainee')->get();
            app(AppNotificationService::class)->notifyUsers(
                $members,
                $orgId,
                $notice->title,
                $notice->description,
                'notice',
                ['screen' => 'NoticeBoard']
            );
        }

        return response()->json([
            'success' => true,
            'message' => ! empty($data['send_push']) ? 'Notice posted & push sent!' : 'Notice posted!',
            'notice' => $notice,
        ], 201);
    }

    // ─── 7. LOCKERS & PRODUCTS ────────────────────────────────────────────────

    public function lockers(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $lockers = Locker::where('parent_id', $orgId)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(function ($l) {
                $avail = (int) ($l->available ?? $l->avialable ?? 1);

                return [
                    'id' => $l->id,
                    'label' => 'Locker #' . ($l->locker_id ?? $l->id),
                    'status' => (int) $l->status === 1 ? 'Active' : 'Inactive',
                    'available' => $avail === 1,
                ];
            });

        return response()->json(['success' => true, 'lockers' => $lockers]);
    }

    public function products(Request $request)
    {
        $orgId = $this->orgIdFor($request->user());
        $products = Product::where('parent_id', $orgId)
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'title', 'description', 'price', 'discount']);

        return response()->json(['success' => true, 'products' => $products]);
    }

    // ─── 8. REVENUE & ATTENDANCE REPORTS (7-DAY TREND) ────────────────────────

    public function ownerReports(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $monthStart = Carbon::today()->startOfMonth()->toDateString();

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $key = $d->toDateString();
            $days[] = [
                'date' => $key,
                'label' => $d->format('D'),
                'income' => (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', $key)->sum('amount'),
                'expense' => (float) Expense::where('parent_id', $orgId)->where('date', $key)->sum('amount'),
                'checkins' => Attendance::where('parent_id', $orgId)->where('date', $key)->count(),
            ];
        }

        $monthIncome = (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', '>=', $monthStart)->sum('amount');
        $monthExpense = (float) Expense::where('parent_id', $orgId)->where('date', '>=', $monthStart)->sum('amount');
        $monthCheckins = Attendance::where('parent_id', $orgId)->where('date', '>=', $monthStart)->count();
        $newMembersMonth = User::where('parent_id', $orgId)->where('type', 'trainee')->where('created_at', '>=', $monthStart)->count();

        return response()->json([
            'success' => true,
            'monthly' => [
                'income' => $monthIncome,
                'expense' => $monthExpense,
                'net_profit' => $monthIncome - $monthExpense,
                'checkins' => $monthCheckins,
                'new_members' => $newMembersMonth,
            ],
            'last_7_days' => $days,
        ]);
    }

    // ─── 9. CRM PIPELINE STATUS & 1-TAP CONVERT LEAD -> MEMBER ────────────────

    public function updateEnquiryStatus(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $contact = Contact::where('parent_id', $orgId)->find($id);
        if (! $contact) {
            return response()->json(['success' => false, 'message' => 'Enquiry not found.'], 404);
        }

        $data = $request->validate([
            'status' => ['required', 'in:new,follow_up,converted,lost'],
        ]);

        $contact->status = $data['status'];
        $contact->save();

        return response()->json(['success' => true, 'message' => 'Lead status updated!', 'status' => $contact->status]);
    }

    public function convertEnquiry(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $contact = Contact::where('parent_id', $orgId)->find($id);
        if (! $contact) {
            return response()->json(['success' => false, 'message' => 'Enquiry not found.'], 404);
        }

        $email = ! empty($contact->email)
            ? strtolower(trim($contact->email))
            : ('member' . $contact->id . '.' . time() . '@bengrid.local');

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json(['success' => false, 'message' => 'A member with this email already exists.'], 422);
        }

        $member = DB::transaction(function () use ($contact, $email, $orgId) {
            $newUser = new User();
            $newUser->name = $contact->name ?: 'New Member';
            $newUser->email = $email;
            $newUser->phone_number = $contact->contact_number;
            $newUser->password = Hash::make('123456');
            $newUser->type = 'trainee';
            $newUser->lang = 'english';
            $newUser->profile = 'avatar.png';
            $newUser->parent_id = $orgId;
            $newUser->is_active = 1;
            $newUser->email_verified_at = now();
            $newUser->save();

            $role = Role::where('parent_id', $orgId)->where('name', 'trainee')->first();
            if ($role) {
                $newUser->assignRole($role);
            }

            $latest = TraineeDetail::where('parent_id', $orgId)->latest('id')->first();
            TraineeDetail::create([
                'user_id' => $newUser->id,
                'trainee_id' => $latest ? ((int) $latest->trainee_id + 1) : 1,
                'gender' => 'Male',
                'membership_plan' => 0,
                'status' => 1,
                'parent_id' => $orgId,
            ]);

            $contact->status = 'converted';
            $contact->save();

            return $newUser;
        });

        return response()->json([
            'success' => true,
            'message' => "{$member->name} converted to an active member (password: 123456)!",
            'member_id' => $member->id,
        ], 201);
    }
}
