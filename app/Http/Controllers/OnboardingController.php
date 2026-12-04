<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Membership;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\Type;
use App\Models\User;
use App\Services\SetupChecklistService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class OnboardingController extends Controller
{
    public function __construct(protected SetupChecklistService $checklistService) {}

    public function index(Request $request)
    {
        $orgId = (int) parentId();
        $checklist = $this->checklistService->evaluate($orgId);
        $step = (int) $request->query('step', $checklist['resume_step'] ?? 1);
        $step = max(1, min(8, $step));

        $this->saveSetting($orgId, 'onboarding_current_step', (string) $step);

        $orgSettings = settingsById($orgId);
        $outlets = Outlet::forOrganization($orgId)->orderBy('created_at')->get();
        $plans = Membership::where('parent_id', $orgId)->orderByDesc('id')->get();
        $coaches = User::where('parent_id', $orgId)->where('type', 'trainer')->orderByDesc('id')->get();
        $staff = User::where('parent_id', $orgId)->whereNotIn('type', ['owner', 'super admin', 'trainer', 'trainee'])->orderByDesc('id')->get();
        $members = User::where('parent_id', $orgId)->where('type', 'trainee')->orderByDesc('id')->limit(10)->get();
        $classes = Classes::where('parent_id', $orgId)->orderByDesc('id')->get();
        $categories = Category::where('parent_id', $orgId)->orderBy('title')->get();
        $days = Classes::$days;

        return view('onboarding.index', compact(
            'step',
            'checklist',
            'orgSettings',
            'outlets',
            'plans',
            'coaches',
            'staff',
            'members',
            'classes',
            'categories',
            'days'
        ));
    }

    public function saveProfile(Request $request)
    {
        $orgId = (int) parentId();
        if (! $request->filled('company_name') && $request->filled('app_name')) {
            $request->merge(['company_name' => $request->input('app_name')]);
        }
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_phone' => 'nullable|string|max:50',
            'company_email' => 'nullable|email|max:255',
            'company_address' => 'nullable|string|max:255',
            'company_website' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:80',
            'timezone' => 'nullable|string|max:80',
            'CURRENCY' => 'nullable|string|max:12',
            'CURRENCY_SYMBOL' => 'nullable|string|max:8',
            'operating_hours' => 'nullable|string|max:180',
        ]);

        $pairs = [
            'company_name' => $data['company_name'],
            'app_name' => $data['company_name'],
            'company_phone' => $data['company_phone'] ?? '',
            'company_email' => $data['company_email'] ?? '',
            'company_address' => $data['company_address'] ?? '',
            'company_website' => $data['company_website'] ?? '',
            'business_type' => $data['business_type'] ?? 'Independent Gym',
            'timezone' => ($data['timezone'] ?? '') ?: 'UTC',
            'CURRENCY' => ($data['CURRENCY'] ?? '') ?: 'USD',
            'CURRENCY_SYMBOL' => ($data['CURRENCY_SYMBOL'] ?? '') ?: '$',
            'operating_hours' => $data['operating_hours'] ?? '',
        ];

        foreach ($pairs as $key => $val) {
            $this->saveSetting($orgId, $key, (string) $val);
        }

        if ($request->hasFile('logo')) {
            $logoName = $orgId . '_logo.png';
            $request->file('logo')->storeAs('upload/logo/', $logoName);
            $this->saveSetting($orgId, 'company_logo', $logoName);
        }

        $this->saveSetting($orgId, 'onboarding_current_step', '2');

        return redirect()->route('onboarding.index', ['step' => 2])
            ->with('success', __('Gym profile saved. Next: add your primary outlet.'));
    }

    public function saveOutlet(Request $request)
    {
        $orgId = (int) parentId();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
            'operating_hours' => 'nullable|string|max:180',
            'timezone' => 'nullable|string|max:80',
        ]);

        $existing = Outlet::forOrganization($orgId)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
            ->first();

        if ($existing) {
            $existing->update([
                'address' => $data['address'] ?? $existing->address,
                'city' => $data['city'] ?? $existing->city,
                'country' => $data['country'] ?? $existing->country,
                'phone' => $data['phone'] ?? $existing->phone,
                'operating_hours' => $data['operating_hours'] ?? $existing->operating_hours,
                'timezone' => ($data['timezone'] ?? '') ?: ($existing->timezone ?: 'UTC'),
            ]);
        } else {
            Outlet::create([
                'organization_id' => $orgId,
                'name' => trim($data['name']),
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'phone' => $data['phone'] ?? null,
                'operating_hours' => $data['operating_hours'] ?? null,
                'timezone' => ($data['timezone'] ?? '') ?: 'UTC',
                'is_active' => true,
            ]);
        }

        $this->saveSetting($orgId, 'onboarding_current_step', '3');

        return redirect()->route('onboarding.index', ['step' => 3])
            ->with('success', __('Outlet saved. Next: configure your membership plans.'));
    }

    public function savePlan(Request $request)
    {
        $orgId = (int) parentId();
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'package' => 'required|in:' . implode(',', array_keys(Membership::$package)),
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        Membership::updateOrCreate(
            ['parent_id' => $orgId, 'title' => trim($data['title'])],
            [
                'package' => $data['package'],
                'amount' => $data['amount'],
                'notes' => $data['notes'] ?? null,
            ]
        );

        $nextStep = $request->boolean('add_another') ? 3 : 4;
        $this->saveSetting($orgId, 'onboarding_current_step', (string) $nextStep);

        return redirect()->route('onboarding.index', ['step' => $nextStep])
            ->with('success', __('Membership plan saved.'));
    }

    public function saveTeamMember(Request $request)
    {
        $orgId = (int) parentId();
        $data = $request->validate([
            'role_kind' => 'required|in:trainer,manager,receptionist,sales,accountant',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:40',
            'qualification' => 'nullable|string|max:255',
            'availability' => 'nullable|string|max:255',
            'outlet_id' => 'nullable|string|max:36',
        ]);

        $owner = User::find($orgId);
        $subscription = $owner ? Subscription::find($owner->subscription) : null;

        if ($data['role_kind'] === 'trainer') {
            if ($owner && $subscription && $subscription->trainer_limit != 0 && $owner->totalTrainer() >= $subscription->trainer_limit) {
                return redirect()->back()->withInput()->with('error', __('Coach limit reached for your active plan.'));
            }
        } elseif ($owner && $subscription && $subscription->user_limit != 0 && $owner->totalUser() >= $subscription->user_limit) {
            return redirect()->back()->withInput()->with('error', __('Staff user limit reached for your active plan.'));
        }

        $outletId = ! empty($data['outlet_id'])
            ? Outlet::forOrganization($orgId)->where('id', $data['outlet_id'])->value('id')
            : null;

        DB::transaction(function () use ($orgId, $data, $outletId) {
            $roleName = $data['role_kind'];
            $role = Role::firstOrCreate(['parent_id' => $orgId, 'name' => $roleName], ['guard_name' => 'web']);

            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone_number' => $data['phone_number'] ?? null,
                'password' => Hash::make(Str::random(10)),
                'type' => $roleName,
                'profile' => 'avatar.png',
                'lang' => 'english',
                'email_verified_at' => now(),
                'parent_id' => $orgId,
            ]);
            $user->assignRole($role);

            if ($roleName === 'trainer') {
                $latest = TrainerDetail::where('parent_id', $orgId)->orderByDesc('trainer_id')->first();
                $nextNo = $latest ? ((int) $latest->trainer_id + 1) : 1;

                TrainerDetail::create([
                    'user_id' => $user->id,
                    'trainer_id' => $nextNo,
                    'qualification' => $data['qualification'] ?? '',
                    'availability' => $data['availability'] ?? null,
                    'outlet_id' => $outletId,
                    'status' => 1,
                    'parent_id' => $orgId,
                ]);
            }
        });

        $nextStep = $request->boolean('add_another') ? 4 : 5;
        $this->saveSetting($orgId, 'onboarding_current_step', (string) $nextStep);

        return redirect()->route('onboarding.index', ['step' => $nextStep])
            ->with('success', __('Team member added successfully.'));
    }

    public function saveMember(Request $request)
    {
        $orgId = (int) parentId();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:40',
            'gender' => 'nullable|string|max:30',
            'outlet_id' => 'nullable|string|max:36',
            'membership_plan' => 'nullable|integer',
            'membership_start_date' => 'nullable|date',
        ]);

        $owner = User::find($orgId);
        $subscription = $owner ? Subscription::find($owner->subscription) : null;
        if ($owner && $subscription && $subscription->trainee_limit != 0 && $owner->totalTrainee() >= $subscription->trainee_limit) {
            return redirect()->back()->withInput()->with('error', __('Member limit reached for your active plan.'));
        }

        $selectedPlan = ! empty($data['membership_plan'])
            ? Membership::where('parent_id', $orgId)->where('id', $data['membership_plan'])->first()
            : null;
        $outletId = ! empty($data['outlet_id'])
            ? Outlet::forOrganization($orgId)->where('id', $data['outlet_id'])->value('id')
            : null;

        DB::transaction(function () use ($orgId, $data, $selectedPlan, $outletId) {
            $role = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainee'], ['guard_name' => 'web']);

            $member = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone_number' => $data['phone_number'] ?? null,
                'password' => Hash::make(Str::random(10)),
                'type' => 'trainee',
                'profile' => 'avatar.png',
                'lang' => 'english',
                'email_verified_at' => now(),
                'parent_id' => $orgId,
            ]);
            $member->assignRole($role);

            $latest = TraineeDetail::where('parent_id', $orgId)->orderByDesc('trainee_id')->first();
            $nextNo = $latest ? ((int) $latest->trainee_id + 1) : 1;

            $startDate = $selectedPlan ? ($data['membership_start_date'] ?? date('Y-m-d')) : null;
            $expiryDate = $selectedPlan ? Membership::calculateExpiryDate($startDate, $selectedPlan->id) : null;

            TraineeDetail::create([
                'user_id' => $member->id,
                'trainee_id' => $nextNo,
                'gender' => $data['gender'] ?? null,
                'age' => 0,
                'category' => 0,
                'trainer_assign' => 0,
                'fitness_goal' => '',
                'outlet_id' => $outletId,
                'membership_plan' => $selectedPlan ? $selectedPlan->id : 0,
                'membership_start_date' => $startDate,
                'membership_expiry_date' => $expiryDate,
                'parent_id' => $orgId,
                'status' => 1,
            ]);

            if ($selectedPlan) {
                $feeType = Type::firstOrCreate(['parent_id' => $orgId, 'title' => 'Membership Fees'], ['type' => 'invoice']);
                $lastInvoiceId = Invoice::where('parent_id', $orgId)->orderByDesc('invoice_id')->value('invoice_id');
                $nextInvoiceId = $lastInvoiceId ? ((int) $lastInvoiceId + 1) : 1;

                $invoice = Invoice::create([
                    'invoice_id' => $nextInvoiceId,
                    'user_id' => $member->id,
                    'invoice_date' => Carbon::now()->format('Y-m-d'),
                    'invoice_due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
                    'status' => 'unpaid',
                    'parent_id' => $orgId,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'type_id' => $feeType->id,
                    'title' => $feeType->title,
                    'description' => 'Initial membership enrolment: ' . $selectedPlan->title,
                    'amount' => $selectedPlan->amount ?? 0,
                ]);
            }
        });

        $nextStep = $request->boolean('add_another') ? 5 : 6;
        $this->saveSetting($orgId, 'onboarding_current_step', (string) $nextStep);

        return redirect()->route('onboarding.index', ['step' => $nextStep])
            ->with('success', __('Member registered successfully.'));
    }

    public function saveClass(Request $request)
    {
        $orgId = (int) parentId();
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|integer',
            'trainer_id' => 'nullable|integer',
            'outlet_id' => 'nullable|string|max:36',
            'capacity' => 'nullable|integer|min:1|max:1000',
            'fees' => 'nullable|numeric|min:0',
            'days' => 'nullable|array',
            'start_time' => 'nullable|string|max:12',
            'end_time' => 'nullable|string|max:12',
            'status' => 'nullable|in:active,draft',
        ]);

        // Allow flexible HH:MM validation
        $st = $request->input('start_time');
        $et = $request->input('end_time');
        if ($st && $et && $et <= $st) {
            return redirect()->back()->withInput()->with('error', __('End time must be after start time.'));
        }

        DB::transaction(function () use ($orgId, $request, $data, $st, $et) {
            $class = Classes::create([
                'title' => trim($data['title']),
                'fees' => $data['fees'] ?? 0,
                'capacity' => $data['capacity'] ?? 20,
                'category_id' => ! empty($data['category_id'])
                    ? Category::where('parent_id', $orgId)->where('id', $data['category_id'])->value('id')
                    : null,
                'outlet_id' => ! empty($data['outlet_id'])
                    ? Outlet::forOrganization($orgId)->where('id', $data['outlet_id'])->value('id')
                    : null,
                'address' => $request->input('address'),
                'notes' => $request->input('notes'),
                'status' => $data['status'] ?? 'active',
                'parent_id' => $orgId,
            ]);

            if (! empty($data['trainer_id'])) {
                $validCoach = User::where('parent_id', $orgId)->where('type', 'trainer')->where('id', $data['trainer_id'])->first();
                if ($validCoach) {
                    ClassAssign::firstOrCreate([
                        'classes_id' => $class->id,
                        'assign_id' => $validCoach->id,
                        'assign_type' => 'trainer',
                    ]);
                }
            }

            $selectedDays = array_filter((array) ($data['days'] ?? []));
            if (! empty($selectedDays) && $st && $et) {
                foreach ($selectedDays as $day) {
                    ClassSchedule::create([
                        'classes_id' => $class->id,
                        'days' => $day,
                        'start_time' => $st,
                        'end_time' => $et,
                        'parent_id' => $orgId,
                    ]);
                }
            }
        });

        $this->saveSetting($orgId, 'onboarding_current_step', '7');

        return redirect()->route('onboarding.index', ['step' => 7])
            ->with('success', __('Class configured! Review your operational readiness below.'));
    }

    public function dismissRecommendation(Request $request)
    {
        $orgId = (int) parentId();
        $key = (string) $request->input('key', '');
        if ($key !== '') {
            $existing = DB::table('settings')->where('parent_id', $orgId)->where('name', 'dismissed_recommendations')->value('value');
            $list = is_string($existing) ? (json_decode($existing, true) ?: []) : [];
            if (! in_array($key, $list, true)) {
                $list[] = $key;
            }
            $this->saveSetting($orgId, 'dismissed_recommendations', json_encode($list));
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }
        return redirect()->back();
    }

    protected function saveSetting(int $orgId, string $name, string $value): void
    {
        DB::table('settings')->updateOrInsert(
            ['name' => $name, 'parent_id' => $orgId],
            ['value' => $value, 'type' => 'common']
        );
    }
}
