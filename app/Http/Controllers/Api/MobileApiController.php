<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OutletCheckinController;
use App\Models\Attendance;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\NutritionSchedule;
use App\Models\Outlet;
use App\Models\TraineeDetail;
use App\Models\User;
use App\Models\Workout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

        $token = $user->createToken($data['device_name'] ?? 'bengrid-mobile')->plainTextToken;
        $orgId = $this->orgIdFor($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => $this->userPayload($user),
            'branding' => $this->orgBranding($orgId),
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
        ]);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);
        $role = $this->normalizedRole($user);
        $branding = $this->orgBranding($orgId);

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

            return response()->json([
                'success' => true,
                'role' => 'member',
                'branding' => $branding,
                'membership' => [
                    'plan_name' => $detail?->membership?->title ?? 'No Plan Assigned',
                    'start_date' => $detail?->membership_start_date,
                    'expiry_date' => $expiry,
                    'days_left' => $daysLeft,
                    'outlet_name' => $detail?->outlet?->name,
                    'coach_name' => $coach?->name ?? 'Unassigned',
                ],
                'stats' => [
                    'total_checkins' => Attendance::where('parent_id', $orgId)->where('user_id', $user->id)->count(),
                    'classes_count' => $classes->count(),
                    'open_invoices' => Invoice::where('parent_id', $orgId)->where('user_id', $user->id)->whereIn('status', ['unpaid', 'partial_paid'])->count(),
                    'checked_in_today' => (bool) $todayCheckedIn,
                    'checked_in_time' => $todayCheckedIn?->checked_in_time,
                ],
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

        return response()->json([
            'success' => true,
            'role' => $role,
            'branding' => $branding,
            'subscription' => $subStatus,
            'stats' => [
                'total_members' => User::where('parent_id', $orgId)->where('type', 'trainee')->count(),
                'total_coaches' => User::where('parent_id', $orgId)->where('type', 'trainer')->count(),
                'today_checkins' => Attendance::where('parent_id', $orgId)->where('date', $today)->count(),
                'today_income' => (float) InvoicePayment::where('parent_id', $orgId)->where('payment_date', $today)->sum('amount'),
                'today_expense' => (float) Expense::where('parent_id', $orgId)->where('date', $today)->sum('amount'),
                'open_enquiries' => Contact::where('parent_id', $orgId)->whereIn('status', ['new', 'follow_up'])->count(),
            ],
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

        // Extract /checkin/{outletId}/{sig} from scanned URL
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
            ->get(['id', 'start_date', 'end_date', 'notes']);

        $nutrition = NutritionSchedule::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id', 'start_date', 'end_date', 'notes']);

        $invoices = Invoice::where('parent_id', $orgId)
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_no' => invoicePrefix() . $inv->invoice_id,
                'date' => $inv->invoice_date,
                'due_date' => $inv->invoice_due_date,
                'status' => $inv->status,
                'total' => (float) $inv->getInvoiceSubTotalAmount(),
                'due' => (float) $inv->getInvoiceTotalDueAmount(),
            ]);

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

        $members = $query->limit(50)->get()->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'phone' => $m->phone_number,
            'plan' => $m->traineeDetail?->membership?->title ?? 'No Plan',
            'expiry' => $m->traineeDetail?->membership_expiry_date,
        ]);

        return response()->json(['success' => true, 'members' => $members]);
    }

    public function ownerEnquiries(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $enquiries = Contact::where('parent_id', $orgId)
            ->orderByDesc('id')
            ->limit(40)
            ->get(['id', 'name', 'email', 'contact_number', 'subject', 'status', 'source', 'created_at']);

        return response()->json(['success' => true, 'enquiries' => $enquiries]);
    }
}
