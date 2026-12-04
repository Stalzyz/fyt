<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Membership;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\Type;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ContactController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage contact')) {
            $orgId = parentId();
            $contacts = Contact::where('parent_id', $orgId)->orderBy('id', 'desc')->get();
            $memberships = Membership::where('parent_id', $orgId)->orderBy('title')->get();
            return view('contact.index', compact('contacts', 'memberships'));
        }

        return redirect()->back()->with('error', __('Permission denied.'));
    }

    public function create()
    {
        $statuses = Contact::$statuses;
        return view('contact.create', compact('statuses'));
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create contact')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|max:255',
                'contact_number' => 'nullable|string|max:40',
                'subject' => 'nullable|string|max:255',
                'message' => 'nullable|string',
                'status' => 'nullable|in:' . implode(',', array_keys(Contact::$statuses)),
                'source' => 'nullable|string|max:80',
                'follow_up_date' => 'nullable|date',
                'trial_date' => 'nullable|date',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        Contact::create([
            'name' => $request->name,
            'email' => $request->email,
            'contact_number' => $request->contact_number,
            'subject' => $request->subject ?: __('Membership Enquiry'),
            'message' => $request->message ?: '',
            'status' => $request->input('status', 'new'),
            'source' => $request->source ?: 'Walk-in',
            'follow_up_date' => $request->follow_up_date ?: null,
            'trial_date' => $request->trial_date ?: null,
            'parent_id' => parentId(),
        ]);

        return redirect()->back()->with('success', __('Enquiry logged successfully.'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit contact')) {
            $resolvedId = is_numeric($id) ? (int) $id : (int) decrypt($id);
            $contact = Contact::where('parent_id', parentId())->findOrFail($resolvedId);
            $statuses = Contact::$statuses;
            return view('contact.edit', compact('contact', 'statuses'));
        }

        return redirect()->back()->with('error', __('Permission denied'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit contact')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $orgId = parentId();
        $contact = Contact::where('parent_id', $orgId)->findOrFail($id);

        $validator = \Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|max:255',
                'contact_number' => 'nullable|string|max:40',
                'status' => 'nullable|in:' . implode(',', array_keys(Contact::$statuses)),
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $contact->update([
            'name' => $request->name,
            'email' => $request->email,
            'contact_number' => $request->contact_number,
            'subject' => $request->subject ?: $contact->subject,
            'message' => $request->message ?? $contact->message,
            'status' => $request->input('status', $contact->status ?: 'new'),
            'source' => $request->input('source', $contact->source),
            'follow_up_date' => $request->follow_up_date ?: null,
            'trial_date' => $request->trial_date ?: null,
        ]);

        return redirect()->back()->with('success', __('Enquiry updated successfully.'));
    }

    public function convertToMember(Request $request, $id)
    {
        if (! (\Auth::user()->can('create trainee') || \Auth::user()->can('create user') || \Auth::user()->can('edit contact'))) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $orgId = parentId();
        $contact = Contact::where('parent_id', $orgId)->findOrFail($id);

        if ($contact->converted_user_id) {
            $existing = User::where('parent_id', $orgId)->find($contact->converted_user_id);
            if ($existing) {
                return redirect()
                    ->route('trainees.show', Crypt::encrypt($existing->id))
                    ->with('success', __('This enquiry is already linked to member :name.', ['name' => $existing->name]));
            }
        }

        $email = strtolower(trim((string) ($request->input('email') ?: $contact->email)));
        if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', __('A valid email address is required to convert this enquiry into a member account.'));
        }

        // Prevent duplicate user creation; link existing tenant member if email matches inside same gym
        $existingSameOrg = User::where('parent_id', $orgId)->where('email', $email)->first();
        if ($existingSameOrg) {
            $contact->update(['status' => 'converted', 'converted_user_id' => $existingSameOrg->id]);
            return redirect()
                ->route('trainees.show', Crypt::encrypt($existingSameOrg->id))
                ->with('success', __('Enquiry linked to existing member :name.', ['name' => $existingSameOrg->name]));
        }

        if (User::where('email', $email)->exists()) {
            return redirect()->back()->with('error', __('That email address is already registered in another account.'));
        }

        $authUser = User::find($orgId);
        $subscription = $authUser ? Subscription::find($authUser->subscription) : null;
        if ($authUser && $subscription && $subscription->trainee_limit != 0 && $authUser->totalTrainee() >= $subscription->trainee_limit) {
            return redirect()->back()->with('error', __('Your member limit is reached. Please upgrade your subscription.'));
        }

        $selectedPlan = ! empty($request->membership_plan)
            ? Membership::where('parent_id', $orgId)->where('id', $request->membership_plan)->first()
            : null;

        $member = DB::transaction(function () use ($orgId, $contact, $email, $selectedPlan, $request) {
            $userRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainee'], ['guard_name' => 'web']);

            $member = User::create([
                'name' => $contact->name,
                'email' => $email,
                'phone_number' => $contact->contact_number,
                'password' => Hash::make(Str::random(10)),
                'type' => 'trainee',
                'profile' => 'avatar.png',
                'email_verified_at' => now(),
                'lang' => 'english',
                'parent_id' => $orgId,
            ]);
            $member->assignRole($userRole);

            $latestTrainee = TraineeDetail::where('parent_id', $orgId)->orderByDesc('trainee_id')->first();
            $nextTraineeNo = $latestTrainee ? ((int) $latestTrainee->trainee_id + 1) : 1;

            $startDate = $selectedPlan ? ($request->membership_start_date ?: date('Y-m-d')) : null;
            $expiryDate = $selectedPlan ? Membership::calculateExpiryDate($startDate, $selectedPlan->id) : null;

            TraineeDetail::create([
                'user_id' => $member->id,
                'trainee_id' => $nextTraineeNo,
                'age' => 0,
                'category' => 0,
                'trainer_assign' => 0,
                'fitness_goal' => $contact->subject ?: '',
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
                    'description' => 'Converted from enquiry #' . $contact->id . ' — ' . $selectedPlan->title,
                    'amount' => $selectedPlan->amount ?? 0,
                ]);
            }

            $contact->update([
                'email' => $email,
                'status' => 'converted',
                'converted_user_id' => $member->id,
            ]);

            return $member;
        });

        return redirect()
            ->route('trainees.show', Crypt::encrypt($member->id))
            ->with('success', __('Enquiry converted to member :name!', ['name' => $member->name]))
            ->with('next_actions', [
                'title' => __(':name has been converted from an enquiry.', ['name' => $member->name]),
                'subtitle' => __('Enquiry history is preserved. Complete their onboarding:'),
                'links' => [
                    ['label' => $selectedPlan ? __('View / Record Invoice Payment') : __('Assign Membership Plan'), 'url' => $selectedPlan ? route('invoices.index') : '#', 'modal_url' => $selectedPlan ? null : route('membership.renew', $member->id), 'modal_title' => __('Assign Membership'), 'primary' => true],
                    ['label' => __('Book into a Class'), 'url' => route('classes.index')],
                ],
            ]);
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete contact') || \Auth::user()->can('edit contact')) {
            $resolvedId = is_numeric($id) ? (int) $id : (int) decrypt($id);
            $contact = Contact::where('parent_id', parentId())->findOrFail($resolvedId);
            $contact->delete();

            return redirect()->back()->with('success', __('Enquiry deleted.'));
        }

        return redirect()->back()->with('error', __('Permission denied.'));
    }
}
