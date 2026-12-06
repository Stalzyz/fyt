<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OutletCheckinController;
use App\Models\Attendance;
use App\Models\ClassAssign;
use App\Models\Expense;
use App\Models\Health;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Membership;
use App\Models\NutritionSchedule;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\User;
use App\Models\Workout;
use App\Services\AppNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class MobileSprint1ApiController extends Controller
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

    // ─── 1. MEMBERSHIP PLANS (CREATE / UPDATE / DELETE) ───────────────────────

    public function storePlan(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'package' => ['required', 'in:monthly,quarterly,half_yearly,yearly,lifetime'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan = Membership::create([
            'title' => trim($data['title']),
            'package' => $data['package'],
            'amount' => (float) $data['amount'],
            'notes' => $data['notes'] ?? '',
            'parent_id' => $this->orgIdFor($user),
        ]);

        return response()->json(['success' => true, 'message' => 'Membership plan created!', 'plan' => $plan], 201);
    }

    public function updatePlan(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $plan = Membership::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $plan) {
            return response()->json(['success' => false, 'message' => 'Plan not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'package' => ['required', 'in:monthly,quarterly,half_yearly,yearly,lifetime'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan->update([
            'title' => trim($data['title']),
            'package' => $data['package'],
            'amount' => (float) $data['amount'],
            'notes' => $data['notes'] ?? '',
        ]);

        return response()->json(['success' => true, 'message' => 'Plan updated!', 'plan' => $plan]);
    }

    public function deletePlan(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $plan = Membership::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $plan) {
            return response()->json(['success' => false, 'message' => 'Plan not found.'], 404);
        }

        $plan->delete();

        return response()->json(['success' => true, 'message' => 'Plan deleted.']);
    }

    // ─── 2. COACHES / TRAINERS (LIST / CREATE / UPDATE / DELETE) ──────────────

    public function listCoaches(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $coaches = User::where('parent_id', $orgId)
            ->where('type', 'trainer')
            ->with('trainerDetail')
            ->orderByDesc('id')
            ->get()
            ->map(function ($c) use ($orgId) {
                $assigned = TraineeDetail::where('parent_id', $orgId)->where('trainer_assign', $c->id)->count();

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'email' => $c->email,
                    'phone' => $c->phone_number,
                    'gender' => $c->trainerDetail?->gender ?? 'Male',
                    'qualification' => $c->trainerDetail?->qualification ?? '',
                    'assigned_members' => $assigned,
                    'is_active' => (bool) ($c->is_active ?? 1),
                ];
            });

        return response()->json(['success' => true, 'coaches' => $coaches]);
    }

    public function storeCoach(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $owner = User::find($orgId);
        if ($owner && $owner->isSubscriptionExpired()) {
            return response()->json(['success' => false, 'message' => 'Subscription expired. Please renew to add coaches.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6', 'max:64'],
        ]);

        $coach = DB::transaction(function () use ($data, $orgId) {
            $u = new User();
            $u->name = trim($data['name']);
            $u->email = strtolower(trim($data['email']));
            $u->phone_number = $data['phone_number'] ?? null;
            $u->password = Hash::make($data['password'] ?? '123456');
            $u->type = 'trainer';
            $u->lang = 'english';
            $u->profile = 'avatar.png';
            $u->parent_id = $orgId;
            $u->is_active = 1;
            $u->email_verified_at = now();
            $u->save();

            $role = Role::where('parent_id', $orgId)->where('name', 'trainer')->first();
            if ($role) {
                $u->assignRole($role);
            }

            $latest = TrainerDetail::where('parent_id', $orgId)->latest('id')->first();
            TrainerDetail::create([
                'user_id' => $u->id,
                'trainer_id' => $latest ? ((int) $latest->trainer_id + 1) : 1,
                'gender' => $data['gender'] ?? 'Male',
                'qualification' => $data['qualification'] ?? '',
                'status' => 1,
                'parent_id' => $orgId,
            ]);

            return $u;
        });

        return response()->json(['success' => true, 'message' => 'Coach added (default password: 123456)!', 'coach' => $coach], 201);
    }

    public function updateCoach(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $coach = User::where('parent_id', $orgId)->where('type', 'trainer')->with('trainerDetail')->find($id);
        if (! $coach) {
            return response()->json(['success' => false, 'message' => 'Coach not found.'], 404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $coach->name = trim($data['name']);
        $coach->phone_number = $data['phone_number'] ?? $coach->phone_number;
        if (isset($data['is_active'])) {
            $coach->is_active = $data['is_active'] ? 1 : 0;
        }
        $coach->save();

        if ($coach->trainerDetail && array_key_exists('qualification', $data)) {
            $coach->trainerDetail->update(['qualification' => $data['qualification'] ?? '']);
        }

        return response()->json(['success' => true, 'message' => 'Coach updated!']);
    }

    public function deleteCoach(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $coach = User::where('parent_id', $orgId)->where('type', 'trainer')->find($id);
        if (! $coach) {
            return response()->json(['success' => false, 'message' => 'Coach not found.'], 404);
        }

        TrainerDetail::where('user_id', $coach->id)->delete();
        $coach->delete();

        return response()->json(['success' => true, 'message' => 'Coach removed.']);
    }

    // ─── 3. MEMBER FULL EDIT & DELETE ─────────────────────────────────────────

    public function updateMember(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $member = User::where('parent_id', $orgId)->where('type', 'trainee')->with('traineeDetail')->find($id);
        if (! $member) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:20'],
            'trainer_assign' => ['nullable', 'integer'],
            'outlet_id' => ['nullable', 'string', 'max:64'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $member->name = trim($data['name']);
        $member->phone_number = $data['phone_number'] ?? $member->phone_number;
        if (isset($data['is_active'])) {
            $member->is_active = $data['is_active'] ? 1 : 0;
        }
        $member->save();

        if ($member->traineeDetail) {
            $updates = [];
            if (isset($data['gender'])) {
                $updates['gender'] = $data['gender'];
            }
            if (array_key_exists('trainer_assign', $data)) {
                $updates['trainer_assign'] = $data['trainer_assign'] ?: null;
            }
            if (array_key_exists('outlet_id', $data)) {
                $updates['outlet_id'] = $data['outlet_id'] ?: null;
            }
            if (isset($data['is_active'])) {
                $updates['status'] = $data['is_active'] ? 1 : 0;
            }
            if (! empty($updates)) {
                $prevCoach = $member->traineeDetail->trainer_assign;
                $member->traineeDetail->update($updates);
                if (! empty($updates['trainer_assign']) && (int) $updates['trainer_assign'] !== (int) $prevCoach) {
                    app(AppNotificationService::class)->notifyUser(
                        User::find((int) $updates['trainer_assign']),
                        $orgId,
                        'New Member Assigned',
                        "{$member->name} has been assigned to you. Tap to build their workout plan.",
                        'general',
                        ['screen' => 'MemberDetail', 'memberId' => $member->id]
                    );
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Member updated!']);
    }

    public function deleteMember(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $member = User::where('parent_id', $orgId)->where('type', 'trainee')->find($id);
        if (! $member) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        DB::transaction(function () use ($member, $orgId) {
            TraineeDetail::where('user_id', $member->id)->delete();
            Attendance::where('parent_id', $orgId)->where('user_id', $member->id)->delete();
            Health::where('parent_id', $orgId)->where('user_id', $member->id)->delete();
            Workout::where('parent_id', $orgId)->where('assign_to', 'trainee')->where('assign_id', $member->id)->delete();
            NutritionSchedule::where('parent_id', $orgId)->where('user_id', $member->id)->delete();
            ClassAssign::where('assign_type', 'trainee')->where('assign_id', $member->id)->delete();
            $member->tokens()->delete();
            $member->delete();
        });

        return response()->json(['success' => true, 'message' => 'Member deleted.']);
    }

    // ─── 4. CUSTOM INVOICE BUILDER & DELETE ───────────────────────────────────

    public function storeInvoice(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'item_title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'mark_paid' => ['nullable', 'boolean'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $member = User::where('parent_id', $orgId)->where('type', 'trainee')->find($data['user_id']);
        if (! $member) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        $today = Carbon::today()->toDateString();
        $markPaid = (bool) ($data['mark_paid'] ?? false);

        $invoiceNo = DB::transaction(function () use ($member, $data, $today, $markPaid, $orgId) {
            $latest = Invoice::where('parent_id', $orgId)->latest('id')->first();
            $nextInvId = $latest ? ((int) $latest->invoice_id + 1) : 1;

            $inv = Invoice::create([
                'invoice_id' => $nextInvId,
                'user_id' => $member->id,
                'invoice_date' => $today,
                'invoice_due_date' => $data['due_date'] ?? $today,
                'status' => $markPaid ? 'paid' : 'unpaid',
                'notes' => $data['notes'] ?? '',
                'parent_id' => $orgId,
            ]);

            InvoiceItem::create([
                'invoice_id' => $inv->id,
                'type_id' => 0,
                'title' => trim($data['item_title']),
                'amount' => (float) $data['amount'],
                'description' => $data['notes'] ?? '',
            ]);

            if ($markPaid) {
                InvoicePayment::create([
                    'invoice_id' => $inv->id,
                    'transaction_id' => md5(time() . $inv->id),
                    'payment_type' => $data['payment_type'] ?? 'UPI',
                    'amount' => (float) $data['amount'],
                    'payment_date' => $today,
                    'notes' => 'Paid on creation via Bengrid Mobile App',
                    'parent_id' => $orgId,
                ]);
            }

            return invoicePrefix() . $nextInvId;
        });

        app(AppNotificationService::class)->notifyUser(
            $member,
            $orgId,
            $markPaid ? 'Payment Receipt' : 'New Invoice Issued',
            $markPaid
                ? "Paid {$data['amount']} for {$data['item_title']} ({$invoiceNo}). Thank you!"
                : "New invoice {$invoiceNo} for {$data['item_title']} ({$data['amount']}).",
            'payment',
            ['screen' => 'Records', 'initialTab' => 'invoices']
        );

        return response()->json([
            'success' => true,
            'message' => "Invoice {$invoiceNo} created!",
            'invoice_no' => $invoiceNo,
        ], 201);
    }

    public function deleteInvoice(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $inv = Invoice::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $inv) {
            return response()->json(['success' => false, 'message' => 'Invoice not found.'], 404);
        }

        InvoiceItem::where('invoice_id', $inv->id)->delete();
        InvoicePayment::where('invoice_id', $inv->id)->delete();
        $inv->delete();

        return response()->json(['success' => true, 'message' => 'Invoice deleted.']);
    }

    // ─── 5. EXPENSES EDIT & DELETE ────────────────────────────────────────────

    public function updateExpense(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $expense = Expense::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $expense) {
            return response()->json(['success' => false, 'message' => 'Expense not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_type' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $expense->title = trim($data['title']);
        $expense->amount = (float) $data['amount'];
        if (array_key_exists('expense_type', $data)) {
            $expense->expense_type = (int) ($data['expense_type'] ?? 0);
        }
        $expense->notes = $data['notes'] ?? '';
        $expense->save();

        return response()->json(['success' => true, 'message' => 'Expense updated!']);
    }

    public function deleteExpense(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $expense = Expense::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $expense) {
            return response()->json(['success' => false, 'message' => 'Expense not found.'], 404);
        }

        $expense->delete();

        return response()->json(['success' => true, 'message' => 'Expense deleted.']);
    }

    // ─── 6. OUTLETS FULL CRUD + QR CHECK-IN LINK ──────────────────────────────

    public function listOutlets(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $outlets = Outlet::forOrganization($orgId)
            ->orderBy('created_at')
            ->get()
            ->map(function ($o) {
                $sig = OutletCheckinController::signatureFor($o);

                return [
                    'id' => $o->id,
                    'name' => $o->name,
                    'city' => $o->city,
                    'address' => $o->address,
                    'phone' => $o->phone,
                    'is_active' => (bool) ($o->is_active ?? true),
                    'checkin_url' => url("/checkin/{$o->id}/{$sig}"),
                ];
            });

        return response()->json(['success' => true, 'outlets' => $outlets]);
    }

    public function storeOutlet(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $owner = User::find($orgId);
        $subscription = $owner ? Subscription::find($owner->subscription) : null;
        if ($subscription && (int) ($subscription->outlet_limit ?? 0) > 0) {
            $currentCount = Outlet::forOrganization($orgId)->count();
            if ($currentCount >= (int) $subscription->outlet_limit) {
                return response()->json(['success' => false, 'message' => 'Outlet limit reached for your plan. Please upgrade.'], 403);
            }
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $outlet = Outlet::create([
            'organization_id' => $orgId,
            'name' => trim($data['name']),
            'city' => $data['city'] ?? '',
            'address' => $data['address'] ?? '',
            'phone' => $data['phone'] ?? '',
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'message' => 'Outlet created!', 'outlet' => $outlet], 201);
    }

    public function updateOutlet(Request $request, string $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $outlet = Outlet::forOrganization($this->orgIdFor($user))->find($id);
        if (! $outlet) {
            return response()->json(['success' => false, 'message' => 'Outlet not found.'], 404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $outlet->update([
            'name' => trim($data['name']),
            'city' => $data['city'] ?? $outlet->city,
            'address' => $data['address'] ?? $outlet->address,
            'phone' => $data['phone'] ?? $outlet->phone,
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : $outlet->is_active,
        ]);

        return response()->json(['success' => true, 'message' => 'Outlet updated!']);
    }

    public function deleteOutlet(Request $request, string $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        if (Outlet::forOrganization($orgId)->count() <= 1) {
            return response()->json(['success' => false, 'message' => 'You must keep at least one active outlet.'], 422);
        }

        $outlet = Outlet::forOrganization($orgId)->find($id);
        if (! $outlet) {
            return response()->json(['success' => false, 'message' => 'Outlet not found.'], 404);
        }

        $outlet->delete();

        return response()->json(['success' => true, 'message' => 'Outlet deleted.']);
    }
}
