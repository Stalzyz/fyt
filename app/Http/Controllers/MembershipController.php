<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\Membership;
use App\Models\TraineeDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class MembershipController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage membership')) {
            $memberships = Membership::where('parent_id', parentId())->orderBy('id', 'desc')->get();
            return view('membership.index', compact('memberships'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        $package = Membership::$package;
        $classes = Classes::where('parent_id', parentId())->pluck('title', 'id');

        return view('membership.create', compact('package', 'classes'));
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create membership')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make(
            $request->all(),
            [
                'title' => 'required|string|max:255',
                'package' => 'required|string|in:' . implode(',', array_keys(Membership::$package)),
                'amount' => 'required|numeric|min:0',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $orgId = parentId();
        $validClassIds = ! empty($request->classes_id) && is_array($request->classes_id)
            ? Classes::where('parent_id', $orgId)->whereIn('id', $request->classes_id)->pluck('id')->toArray()
            : [];

        $membership = Membership::create([
            'title' => $request->title,
            'package' => $request->package,
            'amount' => $request->amount,
            'classes_id' => ! empty($validClassIds) ? implode(',', $validClassIds) : null,
            'notes' => $request->notes,
            'parent_id' => $orgId,
        ]);

        return redirect()
            ->route('membership.index')
            ->with('success', __('Membership plan successfully created.'))
            ->with('next_actions', [
                'title' => __('Plan ":plan" is active.', ['plan' => $membership->title]),
                'subtitle' => __('You can now enrol existing or new members into this plan:'),
                'links' => [
                    ['label' => __('Register & Enrol a Member'), 'url' => route('trainees.create'), 'primary' => true],
                    ['label' => __('View Members List'), 'url' => route('trainees.index')],
                ],
            ]);
    }

    public function show($ids)
    {
        $id = Crypt::decrypt($ids);
        $orgId = parentId();
        $membership = Membership::where('parent_id', $orgId)->findOrFail($id);
        $trainees = TraineeDetail::where('parent_id', $orgId)->where('membership_plan', $id)->get();

        return view('membership.show', compact('membership', 'trainees'));
    }

    public function edit($id)
    {
        $orgId = parentId();
        $membership = Membership::where('parent_id', $orgId)->findOrFail(decrypt($id));
        $classes = Classes::where('parent_id', $orgId)->pluck('title', 'id');
        $package = Membership::$package;

        return view('membership.edit', compact('package', 'membership', 'classes'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit membership')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $membership = Membership::where('parent_id', $orgId)->findOrFail($id);

        $validator = \Validator::make(
            $request->all(),
            [
                'title' => 'required|string|max:255',
                'package' => 'required|string|in:' . implode(',', array_keys(Membership::$package)),
                'amount' => 'required|numeric|min:0',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $validClassIds = ! empty($request->classes_id) && is_array($request->classes_id)
            ? Classes::where('parent_id', $orgId)->whereIn('id', $request->classes_id)->pluck('id')->toArray()
            : [];

        $membership->update([
            'title' => $request->title,
            'package' => $request->package,
            'amount' => $request->amount,
            'classes_id' => ! empty($validClassIds) ? implode(',', $validClassIds) : null,
            'notes' => $request->notes,
        ]);

        return redirect()->route('membership.index')->with('success', __('Membership plan updated successfully.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete membership')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $membership = Membership::where('parent_id', parentId())->findOrFail(decrypt($id));
        $membership->delete();

        return redirect()->route('membership.index')->with('success', __('Membership plan deleted.'));
    }
}
