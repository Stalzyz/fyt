<?php

namespace App\Http\Controllers;

use App\Models\LoggedHistory;
use App\Models\Notification;
use App\Models\PackageTransaction;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage user')) {
            if (\Auth::user()->type == 'super admin') {
                $users = User::where('parent_id', parentId())->where('type', 'owner')->orderBy('id', 'desc')->get();
                return view('user.index', compact('users'));
            } else {
                $users = User::where('parent_id', '=', parentId())->whereNotIn('type', ['trainer', 'trainee'])->get();
                return view('user.index', compact('users'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        $userRoles = Role::where('parent_id', parentId())->whereNotIn('name', ['trainer', 'trainee'])->get()->pluck('name', 'id');
        return view('user.create', compact('userRoles'));
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create user')) {
            if (\Auth::user()->type == 'super admin') {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users',
                        'password' => 'required|min:6',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $user = new User();
                $user->name = $request->name;
                $user->email = $request->email;
                $user->password = \Hash::make($request->password);
                $user->phone_number = $request->phone_number;
                $user->type = 'owner';
                $user->lang = 'english';
                $user->subscription_expire_date = Carbon::now()->addMonths(1)->isoFormat('YYYY-MM-DD');
                $user->subscription = 1;
                $user->parent_id = parentId();
                $user->email_verified_at = now();
                $user->save();
                $userRole = Role::findByName('owner');
                $user->assignRole($userRole);
                defaultTemplate($user->id);
                defaultTrainerCreate($user->id);
                defaultTraineeCreate($user->id);

                $module = 'user_create';
                $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
                $setting = settings();
                $errorMessage = '';
                if (!empty($notification) && $notification->enabled_email == 1) {
                    $notification_responce = MessageReplace($notification, $user->id);
                    $data['subject'] = $notification_responce['subject'];
                    $data['message'] = $notification_responce['message'];
                    $data['module'] = $module;
                    $data['password'] = $request->password;
                    $data['logo'] = $setting['company_logo'];
                    $to = $user->email;

                    $response = commonEmailSend($to, $data);
                    if ($response['status'] == 'error') {
                        $errorMessage = '<br><span class="text-danger">' . $response['message'] . '</span>';
                    }
                }
                return redirect()->route('users.index')->with('success', __('User successfully created.') . $errorMessage);
            } else {

                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users',
                        'password' => 'required|min:6',
                        'role' => 'required',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
                if ($pricing_feature_settings == 'on') {
                    $ids = parentId();
                    $authUser = User::find($ids);
                    $totalUser = $authUser->totalUser();
                    $subscription = Subscription::find($authUser->subscription);
                    if ($totalUser >= $subscription->user_limit && $subscription->user_limit != 0) {
                        return redirect()->back()->with('error', __('Your user limit is over, please upgrade your subscription.'));
                    }
                }
                $userRole = Role::findById($request->role);
                $user = new User();
                $user->name = $request->name;
                $user->email = $request->email;
                $user->phone_number = $request->phone_number;
                $user->password = \Hash::make($request->password);
                $user->type = $userRole->name;
                $user->email_verified_at = now();
                $user->profile = 'avatar.png';
                $user->lang = 'english';
                $user->parent_id = parentId();
                $user->save();
                $user->assignRole($userRole);

                $module = 'user_create';
                $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
                $notification->password = $request->password;
                $setting = settings();
                $errorMessage = '';
                if (!empty($notification) && $notification->enabled_email == 1) {
                    $notification_responce = MessageReplace($notification, $user->id);
                    $data['subject'] = $notification_responce['subject'];
                    $data['message'] = $notification_responce['message'];
                    $data['module'] = $module;
                    $data['password'] = $request->password;
                    $data['logo'] = $setting['company_logo'];
                    $to = $user->email;

                    $response = commonEmailSend($to, $data);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }

                return redirect()->route('users.index')->with('success', __('User successfully created.') . '</br>' . $errorMessage);
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($id)
    {
        if (!\Auth::user()->can('show user')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        } else {
            $user = User::find(decrypt($id));
            $settings = settings();
            $transactions = PackageTransaction::where('user_id', $user->id)->orderBy('created_at', 'DESC')->get();
            $subscriptions = Subscription::get();
            return view('user.show', compact('user', 'transactions', 'settings', 'subscriptions'));
        }
    }


    public function edit($id)
    {
        $user = User::findOrFail(decrypt($id));
        $userRoles = Role::where('parent_id', '=', parentId())->whereNotIn('name', ['trainer', 'trainee'])->get()->pluck('name', 'id');

        return view('user.edit', compact('user', 'userRoles'));
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit user')) {
            if (\Auth::user()->type == 'super admin') {
                $user = User::findOrFail(decrypt($id));

                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users,email,' . $id,
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $userData = $request->all();
                $user->fill($userData)->save();

                return redirect()->route('users.index')->with('success', 'User successfully updated.');
            } else {


                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users,email,' . $id,
                        'role' => 'required',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $userRole = Role::findById($request->role);
                $user = User::findOrFail($id);
                $user->name = $request->name;
                $user->email = $request->email;
                $user->phone_number = $request->phone_number;
                $user->type = $userRole->name;
                $user->save();
                $user->roles()->sync($userRole);
                return redirect()->route('users.index')->with('success', 'User successfully updated.');
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {

        if (\Auth::user()->can('delete user')) {
            $user = User::find(decrypt($id));
            $user->delete();

            return redirect()->route('users.index')->with('success', __('User successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function loggedHistory()
    {
        $ids = parentId();
        $authUser = User::find($ids);
        $subscription = Subscription::find($authUser->subscription);

        if (\Auth::user()->can('manage logged history') && $subscription->enabled_logged_history == 1) {
            $histories = LoggedHistory::where('parent_id', parentId())->get();
            return view('logged_history.index', compact('histories'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function loggedHistoryShow($id)
    {
        if (\Auth::user()->can('manage logged history')) {
            $histories = LoggedHistory::find($id);
            return view('logged_history.show', compact('histories'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function loggedHistoryDestroy($id)
    {
        if (\Auth::user()->can('delete logged history')) {
            $histories = LoggedHistory::find(decrypt($id));
            $histories->delete();
            return redirect()->back()->with('success', 'Logged history succefully deleted.');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function toggleSuspend(string $id)
    {
        if (Auth::user()->type !== 'super admin') {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $owner = User::where('type', 'owner')->findOrFail(decrypt($id));
        $owner->is_active = (int) ($owner->is_active ?? 1) === 1 ? 0 : 1;
        $owner->save();

        if ((int) $owner->is_active === 0) {
            $orgUserIds = User::where('id', $owner->id)
                ->orWhere('parent_id', $owner->id)
                ->pluck('id');
            \DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $orgUserIds)
                ->delete();

            return redirect()->back()->with('success', __(':name has been suspended and all active mobile sessions revoked.', ['name' => $owner->name]));
        }

        return redirect()->back()->with('success', __(':name has been reactivated.', ['name' => $owner->name]));
    }

    public function extendSubscription(Request $request, string $id)
    {
        if (Auth::user()->type !== 'super admin') {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $days = max(1, min(3650, (int) $request->input('days', 30)));
        $owner = User::where('type', 'owner')->findOrFail(decrypt($id));

        $base = (! empty($owner->subscription_expire_date) && Carbon::parse($owner->subscription_expire_date)->isFuture())
            ? Carbon::parse($owner->subscription_expire_date)
            : Carbon::today();

        $owner->subscription_expire_date = $base->copy()->addDays($days)->toDateString();
        $owner->is_active = 1;
        $owner->save();

        return redirect()->back()->with('success', __('Extended :name by :days days (new expiry: :date).', [
            'name' => $owner->name,
            'days' => $days,
            'date' => $owner->subscription_expire_date,
        ]));
    }

    public function resetPassword(Request $request, string $id)
    {
        $actor = Auth::user();
        if (! $actor || ! in_array($actor->type, ['super admin', 'owner'], true)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'password' => 'required|string|min:6|confirmed',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $targetId = decrypt($id);
        $target = User::findOrFail($targetId);

        // Super admin can reset any tenant/user; gym owner can only reset users inside their own workspace
        if ($actor->type !== 'super admin' && (int) $target->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $target->password = \Hash::make($request->password);
        $target->save();

        // Revoke active Sanctum API tokens so old credentials cannot persist
        \DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $target->id)
            ->delete();

        return redirect()->back()->with('success', __('Password updated for :name. Active mobile sessions have been signed out.', [
            'name' => $target->name,
        ]));
    }

    public function updateFeatureOverrides(Request $request, User $user)
    {
        if (Auth::user()?->type !== 'super admin') {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $featureOverrides = [];
        $submittedFeatures = $request->input('features', []);
        foreach (array_keys(\App\Models\Subscription::featureCatalog()) as $key) {
            $mode = $submittedFeatures[$key] ?? 'inherit';
            if ($mode === 'allow') {
                $featureOverrides[$key] = true;
            } elseif ($mode === 'deny') {
                $featureOverrides[$key] = false;
            }
        }

        $limitOverrides = [];
        $submittedLimits = $request->input('limits', []);
        foreach (array_keys(\App\Models\Subscription::limitCatalog()) as $limitKey) {
            $raw = $submittedLimits[$limitKey] ?? '';
            if ($raw !== '' && $raw !== null && is_numeric($raw)) {
                $limitOverrides[$limitKey] = max(0, (int) $raw);
            }
        }

        $user->feature_overrides = (empty($featureOverrides) && empty($limitOverrides))
            ? null
            : ['features' => $featureOverrides, 'limits' => $limitOverrides];
        $user->save();

        return redirect()->back()->with('success', __('Package feature & limit overrides updated for :name.', ['name' => $user->name]));
    }
}
