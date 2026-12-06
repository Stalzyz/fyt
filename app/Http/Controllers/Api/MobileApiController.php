<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OutletCheckinController;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Membership;
use App\Models\NutritionSchedule;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\User;
use App\Models\Workout;
use App\Services\AppNotificationService;
use App\Services\ExpoPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class MobileApiController extends Controller
{
    protected function orgIdFor(User $user): int
    {
        return in_array($user->type, ['owner', 'super admin'], true)
            ? (int) $user->id
            : (int) ($user->parent_id ?: $user->id);
    }

    protected function normalizedRole(User $user): string
    {
        return match ($user->type) {
            'trainee' => 'member',
            'trainer' => 'coach',
            'super admin' => 'super_admin',
            default => 'owner',
        };
    }

    protected function ensureOwnerOrStaff(User $user): bool
    {
        return in_array($this->normalizedRole($user), ['owner', 'super_admin'], true);
    }

    protected function orgBranding(int $orgId): array
    {
        $rows = DB::table('settings')->where('parent_id', $orgId)->pluck('value', 'name')->toArray();
        $name = $rows['whitelabel_brand_name'] ?? $rows['company_name'] ?? $rows['app_name'] ?? 'Bengrid';
        $primary = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_primary_color'] ?? '')) ? $rows['theme_primary_color'] : '#F7AC2B';
        $bg = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_bg_color'] ?? '')) ? $rows['theme_bg_color'] : '#141517';
        $surface = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_secondary_color'] ?? '')) ? $rows['theme_secondary_color'] : '#202226';

        $logoUrl = null;
        foreach ([$rows['light_logo'] ?? null, $rows['company_logo'] ?? null] as $file) {
            if (! empty($file) && ! in_array(strtolower($file), ['logo.png', 'light_logo.png', 'bengrid-logo.png'], true)) {
                $url = gymMediaUrl('upload/logo', $file);
                if ($url) {
                    $logoUrl = $url;
                    break;
                }
            }
        }
        if (! $logoUrl) {
            $logoUrl = asset('assets/images/brand/bengrid-logo.png');
        }

        return [
            'name' => $name,
            'primary' => $primary,
            'bg' => $bg,
            'surface' => $surface,
            'logo_url' => $logoUrl,
            'currency_symbol' => $rows['CURRENCY_SYMBOL'] ?? '₹',
        ];
    }

    protected function userPayload(User $user): array
    {
        $orgId = $this->orgIdFor($user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone_number,
            'type' => $user->type,
            'role' => $this->normalizedRole($user),
            'organization_id' => $orgId,
        ];
    }

    protected function computeStreakAndStrip(int $orgId, int $userId): array
    {
        $dates = Attendance::where('parent_id', $orgId)
            ->where('user_id', $userId)
            ->where('date', '>=', Carbon::today()->subDays(90)->toDateString())
            ->orderByDesc('date')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $dateSet = array_flip($dates);

        // Consecutive streak ending today (or yesterday if not checked in yet today)
        $streak = 0;
        $cursor = Carbon::today();
        if (! isset($dateSet[$cursor->toDateString()])) {
            $cursor = Carbon::yesterday();
        }
        while (isset($dateSet[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }

        // Last 14 days visual strip (oldest to newest)
        $strip = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $key = $day->toDateString();
            $strip[] = [
                'date' => $key,
                'day_label' => substr($day->format('D'), 0, 1),
                'day_num' => $day->format('j'),
                'checked_in' => isset($dateSet[$key]),
                'is_today' => $i === 0,
            ];
        }

        return ['streak_days' => $streak, 'strip' => $strip];
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower(trim($data['email']))])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid email or password.'], 401);
        }

        if ((int) ($user->is_active ?? 1) === 0) {
            return response()->json(['success' => false, 'message' => 'Your account is inactive. Please contact your gym administrator.'], 403);
        }

        $access = $user->subscriptionAccessState();
        if ($access['is_locked']) {
            return response()->json([
                'success' => false,
                'subscription_locked' => true,
                'access_state' => $access['state'],
                'message' => $access['message'],
            ], 403);
        }

        $token = $user->createToken($data['device_name'] ?? 'bengrid-mobile')->plainTextToken;
        $orgId = $this->orgIdFor($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => $this->userPayload($user),
            'branding' => $this->orgBranding($orgId),
            'subscription_access' => $user->subscriptionAccessState(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'message' => 'Signed out successfully.']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        return response()->json([
            'success' => true,
            'user' => $this->userPayload($user),
            'branding' => $this->orgBranding($orgId),
            'subscription_access' => $user->subscriptionAccessState(),
        ]);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);
        $role = $this->normalizedRole($user);
        $branding = $this->orgBranding($orgId);
        $unreadNotifications = 0;
        try {
            $unreadNotifications = AppNotification::where('user_id', $user->id)->whereNull('read_at')->count();
        } catch (\Throwable $e) {
            // ignore before migration
        }

        if ($role === 'member') {
            $detail = $user->traineeDetail()->with(['membership', 'outlet'])->first();
            $coach = ($detail && $detail->trainer_assign)
                ? User::where('parent_id', $orgId)->find($detail->trainer_assign)
                : null;
            $expiry = $detail?->membership_expiry_date;
            $daysLeft = $expiry ? (int) Carbon::today()->diffInDays(Carbon::parse($expiry)->startOfDay(), false) : null;
            $enrolledClassIds = ClassAssign::where('assign_type', 'trainee')->where('assign_id', $user->id)->pluck('classes_id');
            $classes = Classes::where('parent_id', $orgId)->whereIn('id', $enrolledClassIds)->limit(8)->get(['id', 'title', 'fees', 'notes']);
            $todayCheckedIn = Attendance::where('parent_id', $orgId)
                ->where('user_id', $user->id)
                ->where('date', Carbon::today()->toDateString())
                ->first();
            $streakInfo = $this->computeStreakAndStrip($orgId, $user->id);

            return response()->json([
                'success' => true,
                'role' => 'member',
                'branding' => $branding,
                'unread_notifications' => $unreadNotifications,
                'membership' => [
                    'plan_name' => $detail?->membership?->title ?? 'No Plan Assigned',
                    'start_date' => $detail?->membership_start_date,
                    'expiry_date' => $expiry,
                    'days_left' => $daysLeft,
                    'outlet_name' => $detail?->outlet?->name,
                    'coach_name' => $coach?->name ?? 'Unassigned',
                    'member_code' => $detail?->trainee_id ? ('#' . $detail->trainee_id) : null,
                ],
                'stats' => [
                    'total_checkins' => Attendance::where('parent_id', $orgId)->where('user_id', $user->id)->count(),
                    'streak_days' => $streakInfo['streak_days'],
                    'classes_count' => $classes->count(),
                    'open_invoices' => Invoice::where('parent_id', $orgId)->where('user_id', $user->id)->whereIn('status', ['unpaid', 'partial_paid'])->count(),
                    'checked_in_today' => (bool) $todayCheckedIn,
                    'checked_in_time' => $todayCheckedIn?->checked_in_time,
                ],
                'attendance_strip' => $streakInfo['strip'],
                'classes' => $classes,
            ]);
        }

        if ($role === 'coach') {
            $assignedClassIds = ClassAssign::where('assign_type', 'trainer')->where('assign_id', $user->id)->pluck('classes_id');
            $classes = Classes::where('parent_id', $orgId)->whereIn('id', $assignedClassIds)->get(['id', 'title', 'fees', 'notes']);
            $memberIds = TraineeDetail::where('parent_id', $orgId)->where('trainer_assign', $user->id)->pluck('user_id');
            $members = User::whereIn('id', $memberIds)->limit(20)->get(['id', 'name', 'email', 'phone_number']);

            return response()->json([
                'success' => true,
                'role' => 'coach',
                'branding' => $branding,
                'unread_notifications' => $unreadNotifications,
                'stats' => [
                    'assigned_members' => $memberIds->count(),
                    'assigned_classes' => $classes->count(),
                    'today_checkins' => Attendance::where('parent_id', $orgId)->where('date', Carbon::today()->toDateString())->count(),
                ],
                'classes' => $classes,
                'members' => $members,
            ]);
        }

        // Owner / Staff / Super Admin overview
        $owner = User::find($orgId);
        $subStatus = $owner ? $owner->subscriptionStatus() : null;
        $today = Carbon::today()->toDateString();
        $windowStart = Carbon::today()->subDays(7)->toDateString();
        $windowEnd = Carbon::today()->addDays(7)->toDateString();

        $expiringSoon = TraineeDetail::where('parent_id', $orgId)
            ->whereNotNull('membership_expiry_date')
            ->whereBetween('membership_expiry_date', [$windowStart, $windowEnd])
            ->with(['userDetail', 'membership'])
            ->orderBy('membership_expiry_date', 'asc')
            ->limit(15)
            ->get()
            ->filter(fn ($td) => $td->userDetail !== null)
            ->values()
            ->map(function ($td) {
                $daysLeft = (int) Carbon::today()->diffInDays(Carbon::parse($td->membership_expiry_date)->startOfDay(), false);

                return [
                    'id' => $td->userDetail->id,
                    'name' => $td->userDetail->name,
                    'phone' => $td->userDetail->phone_number,
                    'email' => $td->userDetail->email,
                    'plan' => $td->membership?->title ?? 'Membership',
                    'expiry_date' => $td->membership_expiry_date,
                    'days_left' => $daysLeft,
                ];
            });

        $unpaidInvoices = Invoice::where('parent_id', $orgId)
            ->whereIn('status', ['unpaid', 'partial_paid'])
            ->with(['types', 'payments'])
            ->get();
        $unpaidTotal = (float) $unpaidInvoices->sum(fn ($inv) => max(0, (float) $inv->getInvoiceTotalDueAmount()));

        return response()->json([
            'success' => true,
            'role' => $role,
            'branding' => $branding,
            'unread_notifications' => $unreadNotifications,
            'subscription' => $subStatus,
            'stats' => [
                'total_members' => User::where('parent_id', $orgId)->where('type', 'trainee')->count(),
                'total_coaches' => User::where('parent_id', $orgId)->where('type', 'trainer')->count(),
                'today_checkins' => Attendance::where('parent_id', $orgId)->where('date', $today)->count(),
                'today_income' => (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', $today)->sum('amount'),
                'today_expense' => (float) Expense::where('parent_id', $orgId)->where('date', $today)->sum('amount'),
                'open_enquiries' => Contact::where('parent_id', $orgId)->whereIn('status', ['new', 'follow_up'])->count(),
                'unpaid_invoices_count' => $unpaidInvoices->count(),
                'unpaid_invoices_total' => $unpaidTotal,
            ],
            'expiring_soon' => $expiringSoon,
            'outlets' => Outlet::forOrganization($orgId)->get(['id', 'name', 'city', 'is_active']),
        ]);
    }

    public function checkinQr(Request $request)
    {
        $data = $request->validate([
            'qr_data' => ['required', 'string', 'max:2048'],
        ]);

        $user = $request->user();
        $orgId = $this->orgIdFor($user);
        $raw = trim($data['qr_data']);

        if (! preg_match('#/checkin/([^/?#]+)/([^/?#]+)#', $raw, $m)) {
            return response()->json(['success' => false, 'message' => 'Not a valid Bengrid outlet check-in QR code.'], 422);
        }

        $outlet = Outlet::find($m[1]);
        $sig = $m[2];

        if (! $outlet || ! hash_equals(OutletCheckinController::signatureFor($outlet), $sig)) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired outlet QR code.'], 422);
        }

        if ((int) $outlet->organization_id !== $orgId) {
            return response()->json(['success' => false, 'message' => 'This QR code belongs to a different gym organisation.'], 403);
        }

        if (! ($outlet->is_active ?? true)) {
            return response()->json(['success' => false, 'message' => 'QR check-in is currently paused for this outlet.'], 422);
        }

        $today = Carbon::today()->toDateString();
        $existing = Attendance::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'already_checked_in' => true,
                'outlet' => $outlet->name,
                'checked_in_time' => $existing->checked_in_time,
                'message' => 'Already checked in today at ' . $existing->checked_in_time . '.',
            ]);
        }

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => $today,
            'checked_in_time' => now()->format('H:i:s'),
            'checked_out_time' => null,
            'parent_id' => $orgId,
            'notes' => 'Mobile App QR Check-In: ' . $outlet->name,
        ]);

        // Notify assigned coach on member QR check-in
        $coachId = $user->traineeDetail?->trainer_assign;
        if ($coachId) {
            app(AppNotificationService::class)->notifyUser(
                User::find($coachId),
                $orgId,
                'Client Checked In',
                "{$user->name} just checked in at {$outlet->name}.",
                'checkin',
                ['screen' => 'MemberDetail', 'memberId' => $user->id]
            );
        }

        return response()->json([
            'success' => true,
            'already_checked_in' => false,
            'outlet' => $outlet->name,
            'checked_in_time' => $attendance->checked_in_time,
            'message' => 'Attendance marked at ' . $outlet->name . '!',
        ]);
    }

    public function memberRecords(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $attendance = Attendance::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(30)
            ->get(['id', 'date', 'checked_in_time', 'notes']);

        $workouts = Workout::where('parent_id', $orgId)
            ->where('assign_id', $user->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function ($w) {
                $decoded = json_decode((string) $w->workout_history, true);
                $exercises = [];
                if (is_array($decoded)) {
                    foreach ($decoded as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $activityName = ! empty($row['activity'])
                            ? (Workout::activities($row['activity']) ?: (string) $row['activity'])
                            : 'Exercise';
                        $exercises[] = [
                            'day' => (string) ($row['days'] ?? 'Any Day'),
                            'activity' => $activityName,
                            'weight' => (string) ($row['weight'] ?? ''),
                            'sets' => (string) ($row['sets'] ?? ''),
                            'reps' => (string) ($row['reps'] ?? ''),
                            'rest' => (string) ($row['rest'] ?? ''),
                        ];
                    }
                }

                return [
                    'id' => $w->id,
                    'start_date' => $w->start_date,
                    'end_date' => $w->end_date,
                    'notes' => $w->notes,
                    'exercises' => $exercises,
                ];
            });

        $nutrition = NutritionSchedule::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function ($n) {
                $decoded = json_decode((string) $n->schedules, true);
                $selectedDays = is_array($decoded['selected_days'] ?? null) ? $decoded['selected_days'] : [];
                $mealKeys = is_array($decoded['daily_nutrition_plan']['meals'] ?? null) ? $decoded['daily_nutrition_plan']['meals'] : [];
                $mealDescs = is_array($decoded['daily_nutrition_plan']['meal_descriptions'] ?? null) ? $decoded['daily_nutrition_plan']['meal_descriptions'] : [];

                $meals = [];
                foreach ($mealKeys as $key) {
                    $meals[] = [
                        'meal' => ucwords(str_replace('_', ' ', (string) $key)),
                        'description' => (string) ($mealDescs[$key] ?? ''),
                    ];
                }

                return [
                    'id' => $n->id,
                    'start_date' => $n->start_date,
                    'end_date' => $n->end_date,
                    'days' => $selectedDays,
                    'meals' => $meals,
                ];
            });

        $invoices = Invoice::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->with(['types.invoicetypes', 'payments'])
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(function ($inv) {
                $total = (float) $inv->getInvoiceSubTotalAmount();
                $due = max(0, (float) $inv->getInvoiceTotalDueAmount());

                return [
                    'id' => $inv->id,
                    'invoice_no' => invoicePrefix() . $inv->invoice_id,
                    'date' => $inv->invoice_date,
                    'due_date' => $inv->invoice_due_date,
                    'status' => $inv->status,
                    'notes' => $inv->notes,
                    'total' => $total,
                    'paid' => max(0, $total - $due),
                    'due' => $due,
                    'items' => $inv->types->map(fn ($item) => [
                        'title' => $item->title ?: ($item->invoicetypes?->title ?? 'Item'),
                        'amount' => (float) $item->amount,
                        'description' => $item->description,
                    ])->values(),
                ];
            });

        return response()->json([
            'success' => true,
            'attendance' => $attendance,
            'workouts' => $workouts,
            'nutrition' => $nutrition,
            'invoices' => $invoices,
        ]);
    }

    public function ownerMembers(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $search = trim((string) $request->query('q', ''));

        $query = User::where('parent_id', $orgId)
            ->where('type', 'trainee')
            ->with('traineeDetail.membership')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone_number', 'like', '%' . $search . '%');
            });
        }

        $members = $query->limit(50)->get()->map(function ($m) {
            $expiry = $m->traineeDetail?->membership_expiry_date;
            $daysLeft = $expiry ? (int) Carbon::today()->diffInDays(Carbon::parse($expiry)->startOfDay(), false) : null;

            return [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'phone' => $m->phone_number,
                'plan' => $m->traineeDetail?->membership?->title ?? 'No Plan',
                'expiry' => $expiry,
                'days_left' => $daysLeft,
            ];
        });

        return response()->json(['success' => true, 'members' => $members]);
    }

    public function ownerPlans(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $plans = Membership::where('parent_id', $orgId)
            ->orderBy('title')
            ->get(['id', 'title', 'package', 'amount']);

        return response()->json(['success' => true, 'plans' => $plans]);
    }

    public function storeOwnerMember(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $owner = User::find($orgId);

        if ($owner && $owner->isSubscriptionExpired()) {
            return response()->json(['success' => false, 'message' => 'Your trial or subscription has ended. Please upgrade to add members.'], 403);
        }

        $subscription = $owner ? Subscription::find($owner->subscription) : null;
        if ($owner && $subscription && (int) $subscription->trainee_limit > 0 && $owner->totalTrainee() >= (int) $subscription->trainee_limit) {
            return response()->json(['success' => false, 'message' => 'Your member limit is reached. Please upgrade your subscription.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:20'],
            'membership_plan' => ['nullable', 'integer'],
            'password' => ['nullable', 'string', 'min:6', 'max:64'],
        ]);

        $planId = ! empty($data['membership_plan']) ? (int) $data['membership_plan'] : 0;
        if ($planId > 0 && ! Membership::where('parent_id', $orgId)->where('id', $planId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Selected membership plan was not found.'], 422);
        }

        $startDate = $planId > 0 ? Carbon::today()->toDateString() : null;
        $expiryDate = $planId > 0 ? Membership::calculateExpiryDate($startDate, $planId) : null;

        $member = DB::transaction(function () use ($data, $orgId, $planId, $startDate, $expiryDate) {
            $newUser = new User();
            $newUser->name = trim($data['name']);
            $newUser->email = strtolower(trim($data['email']));
            $newUser->phone_number = $data['phone_number'] ?? null;
            $newUser->password = Hash::make($data['password'] ?? '123456');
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
            $nextNumber = $latest ? ((int) $latest->trainee_id + 1) : 1;

            TraineeDetail::create([
                'user_id' => $newUser->id,
                'trainee_id' => $nextNumber,
                'gender' => $data['gender'] ?? 'Male',
                'membership_plan' => $planId,
                'membership_start_date' => $startDate,
                'membership_expiry_date' => $expiryDate,
                'status' => 1,
                'parent_id' => $orgId,
            ]);

            return $newUser;
        });

        return response()->json([
            'success' => true,
            'message' => 'Member added successfully!',
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone_number,
                'expiry' => $expiryDate,
            ],
        ], 201);
    }

    public function ownerEnquiries(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);

        $enquiries = Contact::where('parent_id', $orgId)
            ->orderByDesc('id')
            ->limit(40)
            ->get(['id', 'name', 'email', 'contact_number', 'subject', 'message', 'status', 'source', 'created_at']);

        return response()->json(['success' => true, 'enquiries' => $enquiries]);
    }

    public function storeOwnerEnquiry(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $contact = Contact::create([
            'name' => trim($data['name']),
            'email' => $data['email'] ?? '',
            'contact_number' => trim($data['contact_number']),
            'subject' => trim($data['subject'] ?? 'Walk-in / Mobile App Enquiry'),
            'message' => $data['message'] ?? '',
            'status' => 'new',
            'source' => 'Mobile App',
            'parent_id' => $orgId,
        ]);

        app(AppNotificationService::class)->notifyOrgOwner(
            $orgId,
            'New Lead Logged',
            "{$contact->name} ({$contact->contact_number}) — {$contact->subject}",
            'lead',
            ['screen' => 'CrmPipeline']
        );

        return response()->json([
            'success' => true,
            'message' => 'Enquiry logged successfully!',
            'enquiry' => $contact,
        ], 201);
    }

    public function ownerInvoices(Request $request)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $invoices = Invoice::where('parent_id', $orgId)
            ->with(['users', 'types.invoicetypes', 'payments'])
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(function ($inv) {
                $total = (float) $inv->getInvoiceSubTotalAmount();
                $due = max(0, (float) $inv->getInvoiceTotalDueAmount());

                return [
                    'id' => $inv->id,
                    'invoice_no' => invoicePrefix() . $inv->invoice_id,
                    'member_name' => $inv->users?->name ?? 'Member',
                    'member_phone' => $inv->users?->phone_number,
                    'date' => $inv->invoice_date,
                    'due_date' => $inv->invoice_due_date,
                    'status' => $inv->status,
                    'total' => $total,
                    'paid' => max(0, $total - $due),
                    'due' => $due,
                    'items' => $inv->types->map(fn ($item) => [
                        'title' => $item->title ?: ($item->invoicetypes?->title ?? 'Item'),
                        'amount' => (float) $item->amount,
                        'description' => $item->description,
                    ])->values(),
                ];
            });

        return response()->json(['success' => true, 'invoices' => $invoices]);
    }

    public function payOwnerInvoice(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $invoice = Invoice::where('parent_id', $orgId)->with(['types', 'payments'])->find($id);
        if (! $invoice) {
            return response()->json(['success' => false, 'message' => 'Invoice not found.'], 404);
        }

        $currentDue = max(0, (float) $invoice->getInvoiceTotalDueAmount());
        if ($currentDue <= 0) {
            return response()->json(['success' => false, 'message' => 'This invoice is already fully paid.'], 422);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_type' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payAmount = min((float) $data['amount'], $currentDue);

        DB::transaction(function () use ($invoice, $payAmount, $data, $orgId) {
            InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'transaction_id' => md5(time() . $invoice->id),
                'payment_type' => $data['payment_type'] ?? 'Cash',
                'amount' => $payAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'notes' => $data['notes'] ?? 'Recorded via Bengrid Mobile App',
                'parent_id' => $orgId,
            ]);

            $invoice->refresh();
            $remaining = (float) $invoice->getInvoiceTotalDueAmount();
            $invoice->status = $remaining <= 0.01 ? 'paid' : 'partial_paid';
            $invoice->save();
        });

        $invoice->refresh();

        if ($invoice->user_id) {
            app(AppNotificationService::class)->notifyUser(
                User::find($invoice->user_id),
                $orgId,
                'Payment Confirmed',
                "Payment of {$payAmount} received for " . invoicePrefix() . $invoice->invoice_id . " via " . ($data['payment_type'] ?? 'Cash') . ".",
                'payment',
                ['screen' => 'Records', 'initialTab' => 'invoices']
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully!',
            'status' => $invoice->status,
            'due' => max(0, (float) $invoice->getInvoiceTotalDueAmount()),
        ]);
    }

    public function registerDeviceToken(Request $request)
    {
        $data = $request->validate([
            'expo_push_token' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $user->expo_push_token = ! empty($data['expo_push_token']) ? trim($data['expo_push_token']) : null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $user->expo_push_token ? 'Push notifications enabled.' : 'Push token cleared.',
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
        ]);

        $user->name = trim($data['name']);
        $user->phone_number = isset($data['phone_number']) ? trim((string) $data['phone_number']) : $user->phone_number;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user' => $this->userPayload($user),
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Current password is incorrect.'], 422);
        }

        $user->password = Hash::make($data['new_password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function ownerBroadcast(Request $request, ExpoPushService $pushService)
    {
        $user = $request->user();
        if (! $this->ensureOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'audience' => ['nullable', 'in:all,active,expiring'],
        ]);

        $orgId = $this->orgIdFor($user);
        $audience = $data['audience'] ?? 'all';
        $today = Carbon::today()->toDateString();

        $userIdsQuery = TraineeDetail::where('parent_id', $orgId);
        if ($audience === 'active') {
            $userIdsQuery->where('status', 1)
                ->where(function ($q) use ($today) {
                    $q->whereNull('membership_expiry_date')
                        ->orWhere('membership_expiry_date', '>=', $today);
                });
        } elseif ($audience === 'expiring') {
            $userIdsQuery->whereNotNull('membership_expiry_date')
                ->whereBetween('membership_expiry_date', [
                    Carbon::today()->subDays(7)->toDateString(),
                    Carbon::today()->addDays(7)->toDateString(),
                ]);
        }

        $memberIds = $userIdsQuery->pluck('user_id');
        $recipients = User::where('parent_id', $orgId)
            ->where('type', 'trainee')
            ->when($audience !== 'all', fn ($q) => $q->whereIn('id', $memberIds))
            ->get();

        $result = app(AppNotificationService::class)->notifyUsers(
            $recipients,
            $orgId,
            trim($data['title']),
            trim($data['message']),
            'notice',
            ['screen' => 'NoticeBoard']
        );

        return response()->json([
            'success' => true,
            'message' => $result['targeted'] === 0
                ? "Announcement delivered to {$recipients->count()} member inbox(es)."
                : "Sent to {$recipients->count()} inbox(es) & {$result['sent']} push device(s).",
            'stats' => $result,
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $items = AppNotification::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'title', 'body', 'category', 'data', 'read_at', 'created_at']);

        $unread = AppNotification::where('user_id', $user->id)->whereNull('read_at')->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unread,
            'notifications' => $items,
        ]);
    }

    public function markNotificationRead(Request $request, int $id)
    {
        $n = AppNotification::where('user_id', $request->user()->id)->find($id);
        if ($n && ! $n->read_at) {
            $n->read_at = now();
            $n->save();
        }

        return response()->json(['success' => true]);
    }

    public function markAllNotificationsRead(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }
}
