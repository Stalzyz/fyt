<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Http\Request;

class OutletController extends Controller
{
    public function index()
    {
        $orgId = parentId();
        $outlets = Outlet::forOrganization($orgId)->orderBy('created_at')->get();
        $staff = User::where('parent_id', $orgId)->whereNotIn('type', ['trainee', 'super admin'])->pluck('name', 'id');

        return view('outlet.index', compact('outlets', 'staff'));
    }

    public function store(Request $request)
    {
        $orgId = parentId();
        $owner = User::find($orgId);
        if ($owner && $owner->isSubscriptionExpired()) {
            return redirect()->back()->withInput()->with('error', __('Your trial or subscription plan has ended. Please renew or upgrade your plan to add outlets.'));
        }
        $outletLimit = $owner ? $owner->effectivePackageLimit('outlet_limit') : 0;
        $currentCount = Outlet::forOrganization($orgId)->count();
        if ($outletLimit > 0 && $currentCount >= $outletLimit) {
            $msg = ($owner && ! $owner->hasPackageFeature('enabled_multi_gym'))
                ? __('Multiple gym / branch management is not included in your current package. Upgrade your plan to add more branches.')
                : __('Your branch limit (:limit) is reached. Please upgrade your subscription.', ['limit' => $outletLimit]);

            return redirect()->back()->withInput()->with('error', $msg);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
            'timezone' => 'nullable|string|max:80',
            'operating_hours' => 'nullable|string|max:180',
            'manager_id' => 'nullable|integer',
        ]);

        $exists = Outlet::forOrganization($orgId)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
            ->exists();
        if ($exists) {
            return redirect()->back()->with('error', __('An outlet with that name already exists in your organisation.'));
        }

        $managerId = ! empty($data['manager_id'])
            ? User::where('parent_id', $orgId)->where('id', $data['manager_id'])->value('id')
            : null;

        Outlet::create([
            'organization_id' => $orgId,
            'name' => trim($data['name']),
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'phone' => $data['phone'] ?? null,
            'timezone' => ($data['timezone'] ?? null) ?: 'Asia/Kolkata',
            'operating_hours' => $data['operating_hours'] ?? null,
            'manager_id' => $managerId,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', __('Outlet created successfully.'));
    }

    public function update(Request $request, string $id)
    {
        $orgId = parentId();
        $outlet = Outlet::forOrganization($orgId)->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
            'timezone' => 'nullable|string|max:80',
            'operating_hours' => 'nullable|string|max:180',
            'manager_id' => 'nullable|integer',
        ]);

        $outlet->update([
            'name' => trim($data['name']),
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'phone' => $data['phone'] ?? null,
            'timezone' => ($data['timezone'] ?? null) ?: ($outlet->timezone ?: 'Asia/Kolkata'),
            'operating_hours' => $data['operating_hours'] ?? null,
            'manager_id' => ! empty($data['manager_id'])
                ? User::where('parent_id', $orgId)->where('id', $data['manager_id'])->value('id')
                : null,
        ]);

        return redirect()->back()->with('success', __('Outlet updated successfully.'));
    }

    public function destroy(string $id)
    {
        $outlet = Outlet::forOrganization(parentId())->findOrFail($id);
        $outlet->delete();

        return redirect()->back()->with('success', __('Outlet deleted.'));
    }
}
