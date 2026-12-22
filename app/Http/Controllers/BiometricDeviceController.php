<?php

namespace App\Http\Controllers;

use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Outlet;
use App\Models\TraineeDetail;
use App\Models\User;
use App\Services\Biometric\EsslAdmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BiometricDeviceController extends Controller
{
    public function __construct(private readonly EsslAdmsService $adms)
    {
    }

    public function index()
    {
        if (! Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();

        $devices = BiometricDevice::with('outlet')
            ->withCount([
                'commands as pending_commands_count' => fn ($q) => $q->where('status', 'pending'),
                'logs as today_punches_count' => fn ($q) => $q->whereDate('punched_at', today()),
            ])
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->get();

        $outlets = Outlet::where('organization_id', $parentId)->orderBy('name')->get();

        $recentLogs = BiometricLog::with(['device', 'user'])
            ->where('parent_id', $parentId)
            ->orderByDesc('punched_at')
            ->limit(30)
            ->get();

        $recentCommands = BiometricCommand::with(['device', 'user'])
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $serverHost = parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost();

        return view('biometric.index', compact('devices', 'outlets', 'recentLogs', 'recentCommands', 'serverHost'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $owner = Auth::user()->resolveTenantOwner();
        $deviceLimit = $owner ? $owner->effectivePackageLimit('biometric_device_limit') : 0;
        if ($deviceLimit > 0 && BiometricDevice::where('parent_id', parentId())->count() >= $deviceLimit) {
            return redirect()->back()->withInput()->with(
                'error',
                __('Your biometric door limit (:limit) is reached. Upgrade your plan to connect more eSSL devices.', ['limit' => $deviceLimit])
            );
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:80'],
            'serial_number' => ['required', 'string', 'max:120', 'unique:biometric_devices,serial_number'],
            'outlet_id' => ['nullable', 'string', 'max:64'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'block_mode' => ['required', 'in:disable_group,delete_user'],
            'active_group' => ['nullable', 'integer', 'min:1', 'max:99'],
            'blocked_group' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);

        $device = BiometricDevice::create([
            'parent_id' => parentId(),
            'outlet_id' => $validated['outlet_id'] ?: null,
            'name' => trim($validated['name']),
            'model' => trim((string) ($validated['model'] ?: 'eSSL F22 / ADMS')),
            'serial_number' => strtoupper(trim($validated['serial_number'])),
            'grace_days' => (int) ($validated['grace_days'] ?? 0),
            'block_mode' => $validated['block_mode'],
            'active_group' => (int) ($validated['active_group'] ?? 1),
            'blocked_group' => (int) ($validated['blocked_group'] ?? 0),
            'staff_group' => (int) ($request->input('staff_group', 1)),
            'auto_sync_enabled' => $request->boolean('auto_sync_enabled', true),
            'notify_on_expired_scan' => $request->boolean('notify_on_expired_scan', true),
            'sync_staff_enabled' => $request->boolean('sync_staff_enabled', true),
            'is_active' => true,
        ]);

        $queued = $this->adms->syncAllMembersForDevice($device, true);
        if ($device->sync_staff_enabled) {
            $queued += $this->adms->syncAllStaffForDevice($device);
        }

        return redirect()->route('biometric.index')->with(
            'success',
            __('eSSL device ":name" added and :count member access commands queued.', ['name' => $device->name, 'count' => $queued])
        );
    }

    public function update(Request $request, BiometricDevice $device): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') || (int) $device->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:80'],
            'outlet_id' => ['nullable', 'string', 'max:64'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'block_mode' => ['required', 'in:disable_group,delete_user'],
            'active_group' => ['nullable', 'integer', 'min:1', 'max:99'],
            'blocked_group' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);

        $device->update([
            'name' => trim($validated['name']),
            'model' => trim((string) ($validated['model'] ?: $device->model)),
            'outlet_id' => $validated['outlet_id'] ?: null,
            'grace_days' => (int) ($validated['grace_days'] ?? 0),
            'block_mode' => $validated['block_mode'],
            'active_group' => (int) ($validated['active_group'] ?? 1),
            'blocked_group' => (int) ($validated['blocked_group'] ?? 0),
            'staff_group' => (int) ($request->input('staff_group', $device->staff_group ?: 1)),
            'auto_sync_enabled' => $request->boolean('auto_sync_enabled'),
            'notify_on_expired_scan' => $request->boolean('notify_on_expired_scan'),
            'sync_staff_enabled' => $request->boolean('sync_staff_enabled'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('biometric.index')->with('success', __('Biometric device settings updated.'));
    }

    public function destroy(BiometricDevice $device): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') || (int) $device->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        BiometricCommand::where('device_id', $device->id)->delete();
        BiometricLog::where('device_id', $device->id)->delete();
        $device->delete();

        return redirect()->route('biometric.index')->with('success', __('Biometric device removed.'));
    }

    public function syncAll(BiometricDevice $device): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') || (int) $device->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $queued = $this->adms->syncAllMembersForDevice($device, true);

        return redirect()->route('biometric.index')->with(
            'success',
            __('Queued :count member access commands for :name.', ['count' => $queued, 'name' => $device->name])
        );
    }

    public function syncExpiry(): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $queued = $this->adms->syncExpiredMembers(parentId());

        return redirect()->route('biometric.index')->with(
            'success',
            __('Expiry sync complete: :count access updates queued.', ['count' => $queued])
        );
    }

    public function syncStaff(BiometricDevice $device): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') || (int) $device->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $queued = $this->adms->syncAllStaffForDevice($device);

        return redirect()->route('biometric.index')->with(
            'success',
            __('Queued :count coach/staff access commands for :name.', ['count' => $queued, 'name' => $device->name])
        );
    }

    public function updateMemberAccess(Request $request, User $user): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') && ! Auth::user()->can('edit trainee')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $detail = TraineeDetail::where('user_id', $user->id)
            ->where('parent_id', parentId())
            ->firstOrFail();

        $validated = $request->validate([
            'biometric_override' => ['required', 'in:auto,force_allow,force_block'],
            'biometric_pin' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]*$/'],
        ]);

        $detail->biometric_override = $validated['biometric_override'];
        $detail->biometric_pin = trim((string) ($validated['biometric_pin'] ?? '')) ?: null;
        $detail->save();

        $queued = $this->adms->syncMemberAcrossTenantDevices($detail, true);

        return redirect()->back()->with(
            'success',
            __('Door access updated for :name (:queued device command(s) queued).', ['name' => $user->name, 'queued' => $queued])
        );
    }

    public function unlockDoor(BiometricDevice $device): RedirectResponse
    {
        if (! Auth::user()->can('manage attendance') || (int) $device->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->adms->queueDoorUnlock($device, Auth::id());

        return redirect()->route('biometric.index')->with(
            'success',
            __('Remote unlock command sent to :name. Door will trigger on next poll (~5–10s).', ['name' => $device->name])
        );
    }
}
