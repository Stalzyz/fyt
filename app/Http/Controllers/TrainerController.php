<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\Notification;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class TrainerController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage trainer')) {
            $trainers = User::where('parent_id', parentId())->where('type', 'trainer')->orderBy('id', 'desc')->get();
            return view('trainer.index', compact('trainers'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        $orgId = parentId();
        $gender = User::$gender;
        $classes = Classes::where('parent_id', $orgId)->pluck('title', 'id');
        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / All Locations'), '');

        return view('trainer.create', compact('gender', 'classes', 'outlets'));
    }

    public function store(Request $request)
    {
        if (! (\Auth::user()->can('create trainer') || \Auth::user()->can('create user'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'nullable|min:6',
                'dob' => 'nullable|date',
                'gender' => 'nullable|string|max:30',
                'qualification' => 'nullable|string|max:255',
                'availability' => 'nullable|string|max:255',
                'outlet_id' => 'nullable|string|max:36',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $authUser = User::find($orgId);
        $subscription = $authUser ? Subscription::find($authUser->subscription) : null;
        if ($authUser && $subscription && $subscription->trainer_limit != 0 && $authUser->totalTrainer() >= $subscription->trainer_limit) {
            return redirect()->back()->withInput()->with('error', __('Your coach limit is reached. Please upgrade your subscription.'));
        }

        $plainPassword = ! empty($request->password) ? $request->password : Str::random(10);
        $outletId = ! empty($request->outlet_id)
            ? Outlet::forOrganization($orgId)->where('id', $request->outlet_id)->value('id')
            : null;

        $profileFileName = 'avatar.png';
        if ($request->hasFile('profile')) {
            $file = $request->file('profile');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/profile/', $fileNameToStore);
            $profileFileName = $fileNameToStore;
        }

        $document = '';
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/trainer_document/', $fileNameToStore);
            $document = $fileNameToStore;
        }

        $trainer = DB::transaction(function () use ($request, $orgId, $plainPassword, $profileFileName, $document, $outletId) {
            $userRole = Role::firstOrCreate(
                ['parent_id' => $orgId, 'name' => 'trainer'],
                ['guard_name' => 'web']
            );

            $trainer = new User();
            $trainer->name = $request->name;
            $trainer->email = $request->email;
            $trainer->phone_number = $request->phone_number;
            $trainer->password = Hash::make($plainPassword);
            $trainer->type = 'trainer';
            $trainer->profile = $profileFileName;
            $trainer->lang = 'english';
            $trainer->email_verified_at = now();
            $trainer->parent_id = $orgId;
            $trainer->save();

            $trainer->assignRole($userRole);

            $trainerDetail = new TrainerDetail();
            $trainerDetail->user_id = $trainer->id;
            $trainerDetail->trainer_id = $this->trainerNumber();
            $trainerDetail->dob = $request->dob ?: null;
            $trainerDetail->gender = $request->gender ?: null;
            $trainerDetail->qualification = $request->qualification ?? '';
            $trainerDetail->availability = $request->availability ?? null;
            $trainerDetail->outlet_id = $outletId;
            $trainerDetail->country = $request->country ?? '';
            $trainerDetail->state = $request->state ?? '';
            $trainerDetail->city = $request->city ?? '';
            $trainerDetail->zip_code = $request->zip_code ?? '';
            $trainerDetail->address = $request->address ?? '';
            $trainerDetail->parent_id = $orgId;
            $trainerDetail->document = $document;
            $trainerDetail->status = 1;
            $trainerDetail->save();

            if (! empty($request->assign_class) && is_array($request->assign_class)) {
                $validClassIds = Classes::where('parent_id', $orgId)->whereIn('id', $request->assign_class)->pluck('id');
                foreach ($validClassIds as $classId) {
                    ClassAssign::firstOrCreate([
                        'classes_id' => $classId,
                        'assign_id' => $trainer->id,
                        'assign_type' => 'trainer',
                    ]);
                }
            }

            return $trainer;
        });

        $errorMessage = '';
        $notification = Notification::where('parent_id', $orgId)->where('module', 'trainer_create')->first();
        if ($notification && $notification->enabled_email == 1) {
            $notification->password = $plainPassword;
            $setting = settings();
            $notificationResponse = MessageReplace($notification, $trainer->id);
            $response = commonEmailSend($trainer->email, [
                'subject' => $notificationResponse['subject'],
                'message' => $notificationResponse['message'],
                'module' => 'trainer_create',
                'password' => $plainPassword,
                'logo' => $setting['company_logo'] ?? 'logo.png',
            ]);
            if (($response['status'] ?? '') === 'error') {
                $errorMessage = $response['message'] ?? '';
            }
        }

        return redirect()
            ->route('trainers.index')
            ->with('success', __('Coach successfully added.') . ($errorMessage ? ' ' . $errorMessage : ''))
            ->with('next_actions', [
                'title' => __('Coach :name is ready for scheduling.', ['name' => $trainer->name]),
                'subtitle' => __('Connect this coach to your gym operations:'),
                'links' => [
                    ['label' => __('Assign to / Create a Class'), 'url' => route('classes.index'), 'primary' => true],
                    ['label' => __('View Coach Profile'), 'url' => route('trainers.show', Crypt::encrypt($trainer->id))],
                ],
            ]);
    }

    public function show($ids)
    {
        $id = Crypt::decrypt($ids);
        $orgId = parentId();
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->findOrFail($id);
        $trainerDetail = TrainerDetail::where('parent_id', $orgId)->where('user_id', $id)->firstOrFail();
        $trainees = TraineeDetail::where('parent_id', $orgId)->where('trainer_assign', $id)->get();
        $assignedClassIds = ClassAssign::where('assign_type', 'trainer')->where('assign_id', $id)->pluck('classes_id');
        $assignedClasses = Classes::where('parent_id', $orgId)->whereIn('id', $assignedClassIds)->get();

        return view('trainer.show', compact('trainer', 'trainerDetail', 'trainees', 'assignedClasses'));
    }

    public function edit($id)
    {
        $orgId = parentId();
        $gender = User::$gender;
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->findOrFail(decrypt($id));
        $category = Category::where('parent_id', $orgId)->pluck('title', 'id');
        $category->prepend(__('Select Category'), '');
        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / All Locations'), '');
        $status = TrainerDetail::$status;

        return view('trainer.edit', compact('trainer', 'gender', 'category', 'outlets', 'status'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit trainer')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->findOrFail($id);

        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $trainer->id,
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $userRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainer'], ['guard_name' => 'web']);
        $profileFileName = $trainer->profile ?? 'avatar.png';

        if ($request->hasFile('profile')) {
            $file = $request->file('profile');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            if ($trainer->profile && $trainer->profile !== 'avatar.png' && Storage::exists('upload/profile/' . $trainer->profile)) {
                Storage::delete('upload/profile/' . $trainer->profile);
            }
            $file->storeAs('upload/profile/', $fileNameToStore);
            $profileFileName = $fileNameToStore;
        }

        $trainer->name = $request->name;
        $trainer->email = $request->email;
        $trainer->phone_number = $request->phone_number;
        $trainer->type = 'trainer';
        $trainer->profile = $profileFileName;
        $trainer->save();
        $trainer->roles()->sync($userRole);

        $trainerDetail = TrainerDetail::where('parent_id', $orgId)->where('user_id', $trainer->id)->firstOrFail();
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $fileNameToStore = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/trainer_document/', $fileNameToStore);
            $trainerDetail->document = $fileNameToStore;
        }

        $trainerDetail->dob = $request->dob ?: $trainerDetail->dob;
        $trainerDetail->gender = $request->gender ?: $trainerDetail->gender;
        $trainerDetail->qualification = $request->qualification ?? $trainerDetail->qualification ?? '';
        if ($request->has('availability')) {
            $trainerDetail->availability = $request->availability ?: null;
        }
        if ($request->has('outlet_id')) {
            $trainerDetail->outlet_id = $request->outlet_id ?: null;
        }
        $trainerDetail->country = $request->country ?? $trainerDetail->country ?? '';
        $trainerDetail->state = $request->state ?? $trainerDetail->state ?? '';
        $trainerDetail->city = $request->city ?? $trainerDetail->city ?? '';
        $trainerDetail->zip_code = $request->zip_code ?? $trainerDetail->zip_code ?? '';
        $trainerDetail->address = $request->address ?? $trainerDetail->address ?? '';
        if ($request->has('status')) {
            $trainerDetail->status = (int) $request->status;
        }
        $trainerDetail->save();

        return redirect()->route('trainers.index')->with('success', __('Coach updated successfully.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete trainer')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $decryptedId = decrypt($id);
        $orgId = parentId();
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->findOrFail($decryptedId);

        DB::transaction(function () use ($trainer, $orgId, $decryptedId) {
            TrainerDetail::where('parent_id', $orgId)->where('user_id', $decryptedId)->delete();
            ClassAssign::where('assign_id', $decryptedId)->where('assign_type', 'trainer')->delete();
            $trainer->delete();
        });

        return redirect()->route('trainers.index')->with('success', __('Coach successfully deleted.'));
    }

    public function trainerNumber(): int
    {
        $latest = TrainerDetail::where('parent_id', parentId())->orderByDesc('trainer_id')->first();
        return $latest ? ((int) $latest->trainer_id + 1) : 1;
    }
}
