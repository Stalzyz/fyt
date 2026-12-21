<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\QrAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;

class QrAttendanceController extends Controller
{
    public function __construct(protected QrAttendanceService $qrAttendance) {}

    protected function organizationId(): int
    {
        return (int) (function_exists('parentId') ? parentId() : \Auth::id());
    }

    public function index(Request $request)
    {
        if (\Auth::user()?->type === 'trainee') {
            return redirect()->route('dashboard')->with('error', __('Access restricted to gym staff.'));
        }
        Gate::authorize('manage attendance');

        $organizationId = $this->organizationId();
        $role = $request->input('role', 'all');
        if (! in_array($role, ['all', 'member', 'coach', 'staff'], true)) $role = 'all';

        $query = User::query()
            ->where(function ($query) use ($organizationId) {
                $query->where('id', $organizationId)->orWhere('parent_id', $organizationId);
            })
            ->where(function ($query) {
                $query->whereNull('is_active')->orWhere('is_active', 1);
            })
            ->orderBy('name');

        if ($role === 'member') {
            $query->where('type', 'trainee');
        } elseif ($role === 'coach') {
            $query->where('type', 'trainer');
        } elseif ($role === 'staff') {
            $query->whereNotIn('type', ['trainee', 'trainer']);
        }

        $users = $query->get();

        return view('qr-attendance.index', [
            'users' => $users,
            'role' => $role,
            'organization_id' => $organizationId,
            'roleFor' => fn (User $user) => $this->qrAttendance->roleFor($user),
            'tokenFor' => fn (User $user) => $this->qrAttendance->tokenFor($user),
            'qrSvg' => fn (User $user) => $this->qrAttendance->qrSvg($user),
        ]);
    }

    public function download(User $user)
    {
        if (\Auth::user()?->type === 'trainee' && (int) \Auth::id() !== (int) $user->id) {
            abort(403);
        }
        Gate::authorize('manage attendance');

        $organizationId = $this->organizationId();
        $subjectOrganizationId = $this->qrAttendance->organizationIdFor($user);
        if (\Auth::user()?->type !== 'super admin' && $subjectOrganizationId !== $organizationId) {
            abort(403);
        }

        $role = $this->qrAttendance->roleFor($user);
        $svg = $this->qrAttendance->qrSvg($user, 512, 2);
        $filename = 'mygym-'.$role.'-'.$user->id.'-admission-qr.svg';

        return Response::make($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function scan()
    {
        return redirect()->route('outlets.index')->with(
            'error',
            __('Admin QR scanning is disabled. Attendance is marked directly by members scanning your gym reception QR poster.')
        );
    }

    public function store(Request $request)
    {
        $message = __('Admin QR scanning is disabled. Members must scan the gym reception QR poster to mark attendance.');
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return redirect()->route('outlets.index')->with('error', $message);
    }
}
