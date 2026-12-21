<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\Health;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Membership;
use App\Models\Notification;
use App\Models\NutritionSchedule;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\Type;
use App\Models\User;
use App\Models\Workout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class TraineeController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage trainee')) {
            if (\Auth::user()->type == 'trainer') {
                $assignTrainee = TraineeDetail::where('parent_id', parentId())
                    ->where('trainer_assign', \Auth::user()->id)
                    ->pluck('user_id')
                    ->toArray();
                $trainees = User::where('parent_id', parentId())
                    ->whereIn('id', $assignTrainee)
                    ->orderBy('id', 'desc')
                    ->get();
            } else {
                $trainees = User::where('parent_id', parentId())
                    ->where('type', 'trainee')
                    ->orderBy('id', 'desc')
                    ->get();
            }
            $memberships = Membership::where('parent_id', parentId())->orderBy('title')->get();
            $outlets = Outlet::forOrganization(parentId())->orderBy('name')->get();
            return view('trainee.index', compact('trainees', 'memberships', 'outlets'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        $orgId = parentId();
        $gender = User::$gender;
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->pluck('name', 'id');
        $trainer->prepend(__('No coach assigned yet'), '');

        $category = Category::where('parent_id', $orgId)->pluck('title', 'id');
        $category->prepend(__('Optional — Select Category'), '');

        $classes = Classes::where('parent_id', $orgId)->pluck('title', 'id');
        $classes->prepend(__('Optional — Select Class'), '');

        $membership = Membership::where('parent_id', $orgId)->pluck('title', 'id');
        $membership->prepend(__('Skip for now (Enrol later)'), '');

        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / Primary Location'), '');

        $biometricDevices = \Illuminate\Support\Facades\Schema::hasTable('biometric_devices')
            ? \App\Models\BiometricDevice::where('parent_id', $orgId)->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('trainee.create', compact('gender', 'trainer', 'category', 'classes', 'membership', 'outlets', 'biometricDevices'));
    }

    public function store(Request $request)
    {
        if (! (\Auth::user()->can('create trainee') || \Auth::user()->can('create user'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'phone_number' => 'nullable|string|max:30',
                'dob' => 'nullable|date',
                'gender' => 'nullable|string|max:30',
                'age' => 'nullable|integer|min:0|max:120',
                'category' => 'nullable|integer',
                'membership_plan' => 'nullable|integer',
                'membership_start_date' => 'nullable|date|required_with:membership_plan',
                'fitness_goal' => 'nullable|string|max:255',
                'outlet_id' => 'nullable|string|max:36',
                'profile' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
                'document' => 'nullable|file|max:5120',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $authUser = User::find($orgId);
        if ($authUser && $authUser->isSubscriptionExpired()) {
            return redirect()->back()->withInput()->with('error', __('Your trial or subscription plan has ended. Please renew or upgrade your plan to add members.'));
        }
        $subscription = $authUser ? Subscription::find($authUser->subscription) : null;
        if ($authUser && $subscription && (int) $subscription->trainee_limit > 0 && $authUser->totalTrainee() >= (int) $subscription->trainee_limit) {
            return redirect()->back()->withInput()->with('error', __('Your member limit is reached. Please upgrade your subscription.'));
        }

        // Verify optional foreign IDs belong to this tenant
        $planId = ! empty($request->membership_plan) ? (int) $request->membership_plan : 0;
        $selectedPlan = null;
        if ($planId > 0) {
            $selectedPlan = Membership::where('parent_id', $orgId)->where('id', $planId)->first();
            if (! $selectedPlan) {
                return redirect()->back()->withInput()->with('error', __('Selected membership plan is invalid for this gym.'));
            }
        }

        $categoryId = ! empty($request->category)
            ? (int) Category::where('parent_id', $orgId)->where('id', $request->category)->value('id')
            : 0;

        $trainerId = ! empty($request->trainer_assign)
            ? (int) User::where('parent_id', $orgId)->where('type', 'trainer')->where('id', $request->trainer_assign)->value('id')
            : 0;

        $outletId = ! empty($request->outlet_id)
            ? Outlet::forOrganization($orgId)->where('id', $request->outlet_id)->value('id')
            : null;

        $plainPassword = ! empty($request->password) ? $request->password : Str::random(10);

        $profileFileName = 'avatar.png';
        if ($request->hasFile('profile')) {
            $file = $request->file('profile');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            \App\Services\MediaUploadService::storeImage($file, 'upload/profile', $fileNameToStore, 480, 80);
            $profileFileName = $fileNameToStore;
        }

        $document = '';
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/document/', $fileNameToStore);
            $document = $fileNameToStore;
        }

        $trainee = DB::transaction(function () use ($request, $orgId, $plainPassword, $profileFileName, $document, $planId, $selectedPlan, $categoryId, $trainerId, $outletId) {
            $userRole = Role::firstOrCreate(
                ['parent_id' => $orgId, 'name' => 'trainee'],
                ['guard_name' => 'web']
            );

            $trainee = new User();
            $trainee->name = $request->name;
            $trainee->email = $request->email;
            $trainee->phone_number = $request->phone_number;
            $trainee->password = Hash::make($plainPassword);
            $trainee->type = 'trainee';
            $trainee->profile = $profileFileName;
            $trainee->email_verified_at = now();
            $trainee->is_active = 1;
            $trainee->lang = 'english';
            $trainee->parent_id = $orgId;
            $trainee->save();

            $trainee->assignRole($userRole);

            $startDate = $selectedPlan ? ($request->membership_start_date ?: date('Y-m-d')) : null;
            $expiryDate = $selectedPlan ? Membership::calculateExpiryDate($startDate, $selectedPlan->id) : null;

            $age = (int) ($request->age ?? 0);
            if ($age === 0 && ! empty($request->dob)) {
                $age = max(0, Carbon::parse($request->dob)->age);
            }

            $traineeDetail = new TraineeDetail();
            $traineeDetail->user_id = $trainee->id;
            $traineeDetail->trainee_id = $this->traineeNumber();
            $traineeDetail->dob = $request->dob ?: null;
            $traineeDetail->gender = $request->gender ?: null;
            $traineeDetail->age = $age;
            $traineeDetail->category = $categoryId;
            $traineeDetail->trainer_assign = $trainerId;
            $traineeDetail->fitness_goal = $request->fitness_goal ?? '';
            $traineeDetail->country = $request->country ?? '';
            $traineeDetail->state = $request->state ?? '';
            $traineeDetail->city = $request->city ?? '';
            $traineeDetail->zip_code = $request->zip_code ?? '';
            $traineeDetail->address = $request->address ?? '';
            $traineeDetail->emergency_contact = $request->emergency_contact ?? null;
            $traineeDetail->outlet_id = $outletId;
            $traineeDetail->membership_plan = $planId;
            $traineeDetail->membership_start_date = $startDate;
            $traineeDetail->membership_expiry_date = $expiryDate;
            $traineeDetail->document = $document;
            $traineeDetail->biometric_pin = trim((string) ($request->biometric_pin ?? '')) ?: null;
            $traineeDetail->biometric_override = in_array($request->biometric_override, ['auto', 'force_allow', 'force_block'], true)
                ? $request->biometric_override
                : 'auto';
            $traineeDetail->parent_id = $orgId;
            $traineeDetail->status = 1;
            $traineeDetail->save();

            // Save initial body measurements (Height, Weight, Chest, Waist, Arms, Thigh, Body Fat) if provided
            $measurementMap = [
                'Height' => ['input' => 'height_cm', 'unit' => 'cm'],
                'Weight' => ['input' => 'weight_kg', 'unit' => 'kg'],
                'Chest' => ['input' => 'chest_in', 'unit' => 'in'],
                'Waist' => ['input' => 'waist_in', 'unit' => 'in'],
                'Arms' => ['input' => 'arms_in', 'unit' => 'in'],
                'Thigh' => ['input' => 'thigh_in', 'unit' => 'in'],
                'Fat' => ['input' => 'body_fat_pct', 'unit' => '%'],
            ];
            $healthHistory = [];
            foreach ($measurementMap as $typeLabel => $meta) {
                $val = trim((string) $request->input($meta['input'], ''));
                if ($val !== '') {
                    $healthHistory[] = [
                        'type' => $typeLabel,
                        'result' => $val . ' ' . $meta['unit'],
                    ];
                }
            }
            if (! empty($healthHistory)) {
                \App\Models\Health::create([
                    'user_id' => $trainee->id,
                    'measurement_date' => date('Y-m-d'),
                    'result' => json_encode($healthHistory),
                    'notes' => trim((string) $request->input('measurement_notes', '')) ?: __('Initial registration measurements'),
                    'parent_id' => $orgId,
                ]);
            }

            // Queue eSSL remote Finger / Face enrolment if requested
            $enrollMode = (string) $request->input('biometric_enroll_mode', 'none');
            if (in_array($enrollMode, ['fingerprint', 'face', 'both'], true)) {
                try {
                    $deviceId = $request->filled('biometric_device_id') ? (int) $request->input('biometric_device_id') : null;
                    app(\App\Services\Biometric\EsslAdmsService::class)->queueBiometricEnrolment($traineeDetail, $enrollMode, $deviceId);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Biometric enrolment queue skipped: ' . $e->getMessage());
                }
            }

            if ($selectedPlan) {
                $this->createMembershipInvoice($orgId, $trainee->id, $selectedPlan, $startDate, $expiryDate);
            }

            if (! empty($request->assign_class)) {
                $validClass = Classes::where('parent_id', $orgId)->where('id', $request->assign_class)->first();
                if ($validClass) {
                    ClassAssign::firstOrCreate([
                        'classes_id' => $validClass->id,
                        'assign_id' => $trainee->id,
                        'assign_type' => 'trainee',
                    ]);
                }
            }

            return $trainee;
        });

        // Null-safe optional notifications
        $errorMessage = '';
        $notification = Notification::where('parent_id', $orgId)->where('module', 'trainee_create')->first();
        if ($notification && $notification->enabled_email == 1) {
            $notification->password = $plainPassword;
            $setting = settings();
            $notificationResponse = MessageReplace($notification, $trainee->id);
            $response = commonEmailSend($trainee->email, [
                'subject' => $notificationResponse['subject'],
                'message' => $notificationResponse['message'],
                'module' => 'trainee_create',
                'logo' => $setting['company_logo'] ?? 'logo.png',
            ]);
            if (($response['status'] ?? '') === 'error') {
                $errorMessage = $response['message'] ?? '';
            }
        }

        if ($trainerId > 0) {
            $trainerNotify = Notification::where('parent_id', $orgId)->where('module', 'trainer_assign')->first();
            $trainerEmail = User::where('parent_id', $orgId)->where('id', $trainerId)->value('email');
            if ($trainerNotify && $trainerNotify->enabled_email == 1 && $trainerEmail) {
                $trainerNotify->password = $plainPassword;
                $setting = settings();
                $notificationResponse = MessageReplace($trainerNotify, $trainee->id);
                commonEmailSend($trainerEmail, [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module' => 'trainer_assign',
                    'password' => $plainPassword,
                    'logo' => $setting['company_logo'] ?? 'logo.png',
                ]);
            }
        }

        $encryptedId = Crypt::encrypt($trainee->id);

        return redirect()
            ->route('trainees.show', $encryptedId)
            ->with('success', __('Member registered successfully.') . ($errorMessage ? ' ' . $errorMessage : ''))
            ->with('next_actions', [
                'title' => __(':name is now registered in your gym.', ['name' => $trainee->name]),
                'subtitle' => $planId > 0
                    ? __('Membership plan assigned. Choose your next operational step:')
                    : __('No membership plan assigned yet. You can enrol them now or later:'),
                'links' => [
                    ['label' => $planId > 0 ? __('Change / Renew Plan') : __('Assign Membership Plan'), 'url' => '#', 'modal_url' => route('membership.renew', $trainee->id), 'modal_title' => __('Assign / Enrol Membership'), 'primary' => $planId === 0],
                    ['label' => __('Book into a Class'), 'url' => route('classes.index'), 'primary' => $planId > 0],
                    ['label' => __('Assign Workout Plan'), 'url' => route('workouts.index')],
                    ['label' => __('Add Another Member'), 'url' => route('trainees.create')],
                ],
            ]);
    }

    public function importCsv(Request $request)
    {
        if (! (\Auth::user()->can('create trainee') || \Auth::user()->can('create user'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
            'outlet_id' => 'nullable|string|max:36',
            'membership_plan' => 'nullable|integer',
        ]);

        $orgId = parentId();
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (! $handle) {
            return redirect()->back()->with('error', __('Unable to read the uploaded CSV file.'));
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);
            return redirect()->back()->with('error', __('The uploaded CSV file is empty.'));
        }

        $normalizedHeaders = array_map(fn ($h) => strtolower(trim((string) preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h))), $headers);
        $nameIdx = array_search('name', $normalizedHeaders);
        if ($nameIdx === false) {
            $nameIdx = array_search('full_name', $normalizedHeaders);
        }
        $emailIdx = array_search('email', $normalizedHeaders);
        $phoneIdx = array_search('phone', $normalizedHeaders);
        if ($phoneIdx === false) {
            $phoneIdx = array_search('phone_number', $normalizedHeaders);
        }
        $genderIdx = array_search('gender', $normalizedHeaders);

        if ($nameIdx === false || $emailIdx === false) {
            fclose($handle);
            return redirect()->back()->with('error', __('CSV must include at least "name" and "email" columns.'));
        }

        $selectedPlan = ! empty($request->membership_plan)
            ? Membership::where('parent_id', $orgId)->where('id', $request->membership_plan)->first()
            : null;
        $outletId = ! empty($request->outlet_id)
            ? Outlet::forOrganization($orgId)->where('id', $request->outlet_id)->value('id')
            : null;

        $userRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainee'], ['guard_name' => 'web']);

        $imported = 0;
        $failedRows = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            $name = trim((string) ($row[$nameIdx] ?? ''));
            $email = strtolower(trim((string) ($row[$emailIdx] ?? '')));
            $phone = $phoneIdx !== false ? trim((string) ($row[$phoneIdx] ?? '')) : null;
            $gender = $genderIdx !== false ? trim((string) ($row[$genderIdx] ?? '')) : null;

            if ($name === '' && $email === '') {
                continue;
            }
            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failedRows[] = "Row {$rowNum}: Invalid name or email ({$email})";
                continue;
            }
            if (User::where('email', $email)->exists()) {
                $failedRows[] = "Row {$rowNum}: Duplicate email skipped ({$email})";
                continue;
            }

            DB::transaction(function () use ($orgId, $userRole, $name, $email, $phone, $gender, $selectedPlan, $outletId) {
                $member = User::create([
                    'name' => $name,
                    'email' => $email,
                    'phone_number' => $phone,
                    'password' => Hash::make(Str::random(10)),
                    'type' => 'trainee',
                    'profile' => 'avatar.png',
                    'email_verified_at' => now(),
                    'lang' => 'english',
                    'parent_id' => $orgId,
                ]);
                $member->assignRole($userRole);

                $startDate = $selectedPlan ? date('Y-m-d') : null;
                $expiryDate = $selectedPlan ? Membership::calculateExpiryDate($startDate, $selectedPlan->id) : null;

                TraineeDetail::create([
                    'user_id' => $member->id,
                    'trainee_id' => $this->traineeNumber(),
                    'gender' => $gender ?: null,
                    'age' => 0,
                    'category' => 0,
                    'trainer_assign' => 0,
                    'fitness_goal' => '',
                    'membership_plan' => $selectedPlan ? $selectedPlan->id : 0,
                    'membership_start_date' => $startDate,
                    'membership_expiry_date' => $expiryDate,
                    'outlet_id' => $outletId,
                    'parent_id' => $orgId,
                    'status' => 1,
                ]);

                if ($selectedPlan) {
                    $this->createMembershipInvoice($orgId, $member->id, $selectedPlan, $startDate, $expiryDate);
                }
            });

            $imported++;
        }
        fclose($handle);

        $summary = __(':count member(s) imported successfully.', ['count' => $imported]);
        if (! empty($failedRows)) {
            $summary .= ' ' . __(':failed row(s) skipped.', ['failed' => count($failedRows)]);
        }

        return redirect()->back()
            ->with('success', $summary)
            ->with('import_failures', array_slice($failedRows, 0, 20));
    }

    public function show($ids)
    {
        $id = Crypt::decrypt($ids);
        $orgId = parentId();
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail($id);
        $traineeDetail = TraineeDetail::where('parent_id', $orgId)->where('user_id', $id)->firstOrFail();
        $invoices = Invoice::where('parent_id', $orgId)->where('user_id', $id)->orderBy('id', 'desc')->get();
        $healthUpdates = Health::where('parent_id', $orgId)->where('user_id', $id)->orderBy('id', 'desc')->get();
        $workouts = Workout::where('parent_id', $orgId)->where('assign_id', $id)->orderBy('id', 'desc')->get();
        $nutritionSchedules = NutritionSchedule::where('parent_id', $orgId)->where('user_id', $id)->orderBy('id', 'desc')->get();
        $assignedClasses = ClassAssign::where('assign_type', 'trainee')->where('assign_id', $id)->with('classDetail')->get();

        return view('trainee.show', compact('trainee', 'traineeDetail', 'invoices', 'healthUpdates', 'workouts', 'nutritionSchedules', 'assignedClasses'));
    }

    public function edit($id)
    {
        $orgId = parentId();
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail(decrypt($id));

        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->pluck('name', 'id');
        $trainer->prepend(__('No coach assigned'), '');

        $gender = User::$gender;
        $category = Category::where('parent_id', $orgId)->pluck('title', 'id');
        $category->prepend(__('Optional — Select Category'), '');

        $membership = Membership::where('parent_id', $orgId)->pluck('title', 'id');
        $membership->prepend(__('No Active Plan'), '');

        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / Primary Location'), '');

        $status = TraineeDetail::$status;

        return view('trainee.edit', compact('trainee', 'gender', 'trainer', 'category', 'membership', 'outlets', 'status'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit trainee')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail($id);

        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $trainee->id,
                'dob' => 'nullable|date',
                'gender' => 'nullable|string|max:30',
                'age' => 'nullable|integer|min:0|max:120',
                'category' => 'nullable|integer',
                'membership_plan' => 'nullable|integer',
                'membership_start_date' => 'nullable|date',
                'fitness_goal' => 'nullable|string|max:255',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $userRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainee'], ['guard_name' => 'web']);
        $profileFileName = $trainee->profile ?? 'avatar.png';

        if ($request->hasFile('profile')) {
            $file = $request->file('profile');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            if ($trainee->profile && $trainee->profile !== 'avatar.png' && Storage::exists('upload/profile/' . $trainee->profile)) {
                Storage::delete('upload/profile/' . $trainee->profile);
            }
            $file->storeAs('upload/profile/', $fileNameToStore);
            $profileFileName = $fileNameToStore;
        }

        $trainee->name = $request->name;
        $trainee->email = $request->email;
        $trainee->phone_number = $request->phone_number;
        $trainee->type = 'trainee';
        $trainee->profile = $profileFileName;
        if (! empty($request->password)) {
            $trainee->password = Hash::make($request->password);
        }
        if (empty($trainee->email_verified_at)) {
            $trainee->email_verified_at = now();
        }
        $trainee->save();
        $trainee->roles()->sync($userRole);

        $traineeDetail = TraineeDetail::where('parent_id', $orgId)->where('user_id', $trainee->id)->firstOrFail();

        $planId = ! empty($request->membership_plan) ? (int) $request->membership_plan : 0;
        $startDate = $planId > 0 ? ($request->membership_start_date ?: ($traineeDetail->membership_start_date ?: date('Y-m-d'))) : null;
        $expiryDate = $planId > 0 ? Membership::calculateExpiryDate($startDate, $planId) : null;

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/document/', $fileNameToStore);
            $traineeDetail->document = $fileNameToStore;
        }

        $traineeDetail->dob = $request->dob ?: $traineeDetail->dob;
        $traineeDetail->gender = $request->gender ?: $traineeDetail->gender;
        $traineeDetail->age = $request->age !== null && $request->age !== '' ? (int) $request->age : $traineeDetail->age;
        $traineeDetail->trainer_assign = ! empty($request->trainer_assign) ? (int) $request->trainer_assign : 0;
        $traineeDetail->fitness_goal = $request->fitness_goal ?? $traineeDetail->fitness_goal ?? '';
        $traineeDetail->country = $request->country ?? $traineeDetail->country ?? '';
        $traineeDetail->state = $request->state ?? $traineeDetail->state ?? '';
        $traineeDetail->city = $request->city ?? $traineeDetail->city ?? '';
        $traineeDetail->zip_code = $request->zip_code ?? $traineeDetail->zip_code ?? '';
        $traineeDetail->address = $request->address ?? $traineeDetail->address ?? '';
        $traineeDetail->category = ! empty($request->category) ? (int) $request->category : 0;
        $traineeDetail->membership_plan = $planId;
        $traineeDetail->membership_start_date = $startDate;
        $traineeDetail->membership_expiry_date = $expiryDate;
        if ($request->has('outlet_id')) {
            $traineeDetail->outlet_id = $request->outlet_id ?: null;
        }
        if ($request->has('status')) {
            $traineeDetail->status = (int) $request->status;
        }
        $traineeDetail->save();

        return redirect()->route('trainees.index')->with('success', __('Member updated successfully.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete trainee')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $decryptedId = decrypt($id);
        $orgId = parentId();
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail($decryptedId);

        DB::transaction(function () use ($trainee, $orgId, $decryptedId) {
            TraineeDetail::where('parent_id', $orgId)->where('user_id', $decryptedId)->delete();
            ClassAssign::where('assign_id', $decryptedId)->where('assign_type', 'trainee')->delete();
            $trainee->delete();
        });

        return redirect()->route('trainees.index')->with('success', __('Member successfully deleted.'));
    }

    public function traineeNumber(): int
    {
        $latest = TraineeDetail::where('parent_id', parentId())->orderByDesc('trainee_id')->first();
        return $latest ? ((int) $latest->trainee_id + 1) : 1;
    }

    public function membershipRenewal($id)
    {
        $orgId = parentId();
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail($id);
        $membershipPlans = Membership::where('parent_id', $orgId)->orderBy('title')->get();
        $membership = $membershipPlans->pluck('title', 'id');
        $membership->prepend(__('Select Membership Plan'), '');

        return view('membership.renew', compact('membership', 'membershipPlans', 'trainee', 'id'));
    }

    public function membershipRenewalStore(Request $request)
    {
        $orgId = parentId();
        $request->validate([
            'trainee_id' => 'required|integer',
            'membership_plan' => 'required|integer',
            'membership_start_date' => 'required|date',
            'payment_status' => 'nullable|in:unpaid,paid',
        ]);

        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->findOrFail($request->trainee_id);
        $membershipPlan = Membership::where('parent_id', $orgId)->findOrFail($request->membership_plan);
        $traineeDetail = TraineeDetail::where('parent_id', $orgId)->where('user_id', $trainee->id)->firstOrFail();

        $newStartDate = $request->membership_start_date;
        $newExpiryDate = Membership::calculateExpiryDate($newStartDate, $membershipPlan->id);

        $invoice = DB::transaction(function () use ($orgId, $trainee, $traineeDetail, $membershipPlan, $newStartDate, $newExpiryDate, $request) {
            $invoice = $this->createMembershipInvoice(
                $orgId,
                $trainee->id,
                $membershipPlan,
                $newStartDate,
                $newExpiryDate,
                $traineeDetail->membership_start_date,
                $traineeDetail->membership_expiry_date
            );

            if ($request->input('payment_status') === 'paid' && ($membershipPlan->amount ?? 0) > 0) {
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'transaction_id' => 'MEM-' . strtoupper(Str::random(8)),
                    'payment_type' => __('Manually'),
                    'amount' => $membershipPlan->amount,
                    'payment_date' => date('Y-m-d'),
                    'receipt' => '',
                    'notes' => __('Recorded during membership enrolment'),
                    'parent_id' => $orgId,
                ]);
                Invoice::statusChange($invoice->id, 'paid');
            }

            $traineeDetail->membership_plan = $membershipPlan->id;
            $traineeDetail->membership_start_date = $newStartDate;
            $traineeDetail->membership_expiry_date = $newExpiryDate;
            $traineeDetail->status = 1;
            $traineeDetail->save();

            return $invoice;
        });

        return redirect()
            ->route('trainees.show', Crypt::encrypt($trainee->id))
            ->with('success', __('Membership enrolled successfully (:plan). Invoice #:inv generated.', [
                'plan' => $membershipPlan->title,
                'inv' => $invoice->invoice_id,
            ]));
    }

    protected function createMembershipInvoice(
        int $orgId,
        int $userId,
        Membership $plan,
        ?string $startDate,
        ?string $expiryDate,
        $prevStart = null,
        $prevExpiry = null
    ): Invoice {
        $membershipFeeType = Type::firstOrCreate(
            ['parent_id' => $orgId, 'title' => 'Membership Fees'],
            ['type' => 'invoice']
        );

        $lastInvoiceId = Invoice::where('parent_id', $orgId)->orderByDesc('invoice_id')->value('invoice_id');
        $nextInvoiceId = $lastInvoiceId ? ((int) $lastInvoiceId + 1) : 1;

        $invoice = Invoice::create([
            'invoice_id' => $nextInvoiceId,
            'user_id' => $userId,
            'invoice_date' => Carbon::now()->format('Y-m-d'),
            'invoice_due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
            'status' => 'unpaid',
            'parent_id' => $orgId,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'type_id' => $membershipFeeType->id,
            'title' => $membershipFeeType->title,
            'description' => sprintf(
                'Membership plan: %s | Start: %s | Expiry: %s',
                $plan->title,
                $startDate ?: 'N/A',
                $expiryDate ?: 'Lifetime'
            ),
            'amount' => $plan->amount ?? 0,
        ]);

        return $invoice;
    }
}
