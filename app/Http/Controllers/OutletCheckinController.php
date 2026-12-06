<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Outlet;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;

class OutletCheckinController extends Controller
{
    public static function saltFor(Outlet $outlet): string
    {
        $salt = DB::table('settings')
            ->where('parent_id', $outlet->organization_id)
            ->where('name', 'outlet_qr_salt_' . $outlet->id)
            ->value('value');

        return (string) ($salt ?: 'v1');
    }

    public static function signatureFor(Outlet $outlet): string
    {
        $key = (string) config('app.key', 'bengrid-secret');
        $payload = $outlet->id . '|' . $outlet->organization_id . '|' . self::saltFor($outlet);

        return substr(hash_hmac('sha256', $payload, $key), 0, 24);
    }

    public static function qrUrlFor(Outlet $outlet): string
    {
        return route('outlet.checkin.show', [
            'outlet' => $outlet->id,
            'sig' => self::signatureFor($outlet),
        ]);
    }

    public static function qrSvgFor(Outlet $outlet, int $size = 320, int $margin = 2): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd()
        ));

        return $writer->writeString(self::qrUrlFor($outlet));
    }

    protected function orgBranding(int $orgId): array
    {
        $rows = DB::table('settings')->where('parent_id', $orgId)->pluck('value', 'name')->toArray();
        $appName = $rows['company_name'] ?? $rows['app_name'] ?? 'Bengrid';
        $primary = $rows['theme_primary_color'] ?? '#F7AC2B';
        $bg = $rows['theme_bg_color'] ?? '#141517';
        $surface = $rows['theme_secondary_color'] ?? '#202226';

        $logoUrl = null;
        foreach ([$rows['light_logo'] ?? null, $rows['company_logo'] ?? null] as $file) {
            if (!empty($file) && !in_array(strtolower($file), ['logo.png', 'light_logo.png', 'bengrid-logo.png'], true)) {
                $url = gymMediaUrl('upload/logo', $file);
                if ($url) {
                    $logoUrl = $url;
                    break;
                }
            }
        }
        if (!$logoUrl && is_file(public_path('assets/images/brand/bengrid-logo.png'))) {
            $logoUrl = asset('assets/images/brand/bengrid-logo.png') . '?v=' . (@filemtime(public_path('assets/images/brand/bengrid-logo.png')) ?: 1);
        }

        return [
            'name' => $appName,
            'primary' => preg_match('/^#[A-Fa-f0-9]{6}$/', (string) $primary) ? $primary : '#F7AC2B',
            'bg' => preg_match('/^#[A-Fa-f0-9]{6}$/', (string) $bg) ? $bg : '#141517',
            'surface' => preg_match('/^#[A-Fa-f0-9]{6}$/', (string) $surface) ? $surface : '#202226',
            'logoUrl' => $logoUrl,
        ];
    }

    protected function markAttendance(Outlet $outlet, User $member): array
    {
        $today = now()->toDateString();
        $existing = Attendance::where('parent_id', $outlet->organization_id)
            ->where('user_id', $member->id)
            ->where('date', $today)
            ->first();

        if ($existing) {
            return [
                'already' => true,
                'attendance' => $existing,
                'message' => __('Already checked in today at :time.', ['time' => $existing->checked_in_time]),
            ];
        }

        $attendance = Attendance::create([
            'user_id' => $member->id,
            'date' => $today,
            'checked_in_time' => now()->format('H:i:s'),
            'checked_out_time' => null,
            'parent_id' => $outlet->organization_id,
            'notes' => 'Outlet QR Check-In: ' . $outlet->name,
        ]);

        return [
            'already' => false,
            'attendance' => $attendance,
            'message' => __('Attendance marked successfully at :outlet!', ['outlet' => $outlet->name]),
        ];
    }

    // Authenticated owner/staff: View printable QR poster for a specific outlet
    public function poster(string $outletId)
    {
        $orgId = parentId();
        $outlet = Outlet::forOrganization($orgId)->findOrFail($outletId);
        $qrSvg = self::qrSvgFor($outlet, 300, 2);
        $qrUrl = self::qrUrlFor($outlet);
        $brand = $this->orgBranding($orgId);

        return view('outlet.qr-poster', compact('outlet', 'qrSvg', 'qrUrl', 'brand'));
    }

    // Authenticated owner/staff: Download high-res SVG QR code
    public function downloadSvg(string $outletId)
    {
        $outlet = Outlet::forOrganization(parentId())->findOrFail($outletId);
        $svg = self::qrSvgFor($outlet, 600, 2);
        $filename = 'outlet-' . Str::slug($outlet->name) . '-checkin-qr.svg';

        return Response::make($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    // Authenticated owner/staff: Enable or pause QR check-in for an outlet
    public function toggleActive(string $outletId)
    {
        $outlet = Outlet::forOrganization(parentId())->findOrFail($outletId);
        $outlet->is_active = ! ($outlet->is_active ?? true);
        $outlet->save();

        return redirect()->back()->with(
            'success',
            $outlet->is_active
                ? __('Outlet QR check-in enabled for :name.', ['name' => $outlet->name])
                : __('Outlet QR check-in paused for :name.', ['name' => $outlet->name])
        );
    }

    // Authenticated owner/staff: Rotate outlet QR signature (invalidates old printed QR)
    public function regenerate(string $outletId)
    {
        $orgId = parentId();
        $outlet = Outlet::forOrganization($orgId)->findOrFail($outletId);
        DB::table('settings')->updateOrInsert(
            ['parent_id' => $orgId, 'name' => 'outlet_qr_salt_' . $outlet->id],
            ['value' => Str::random(16)]
        );

        return redirect()->back()->with('success', __('New QR code generated for :name. Previous QR codes are now invalid.', ['name' => $outlet->name]));
    }

    // Public mobile scan page: Member scans outlet QR code
    public function show(Request $request, string $outletId, string $sig)
    {
        $outlet = Outlet::find($outletId);
        if (!$outlet || !hash_equals(self::signatureFor($outlet), $sig)) {
            abort(404, __('Invalid or expired outlet check-in QR code.'));
        }

        $brand = $this->orgBranding((int) $outlet->organization_id);
        $orgOwner = User::find($outlet->organization_id);
        $orgBlocked = $orgOwner && $orgOwner->subscriptionAccessState()['state'] !== 'active';
        $paused = ! ($outlet->is_active ?? true) || $orgBlocked;
        $result = null;
        $checkedInMember = null;

        if (!$paused && \Auth::check()) {
            $user = \Auth::user();
            $userOrgId = in_array($user->type, ['owner', 'super admin'], true) ? (int) $user->id : (int) ($user->parent_id ?: $user->id);
            if ($userOrgId === (int) $outlet->organization_id) {
                $result = $this->markAttendance($outlet, $user);
                $checkedInMember = $user;
            }
        }

        return view('outlet.checkin', compact('outlet', 'sig', 'brand', 'paused', 'result', 'checkedInMember'));
    }

    // Public mobile scan submit: Verify member by email or phone and mark attendance
    public function submit(Request $request, string $outletId, string $sig)
    {
        $outlet = Outlet::find($outletId);
        if (!$outlet || !hash_equals(self::signatureFor($outlet), $sig)) {
            abort(404, __('Invalid or expired outlet check-in QR code.'));
        }

        if (! ($outlet->is_active ?? true)) {
            return redirect()->back()->with('error', __('Check-in is currently paused for this outlet.'));
        }

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:180'],
        ]);

        $raw = trim($data['identifier']);
        $digits = preg_replace('/\D+/', '', $raw);
        $orgId = (int) $outlet->organization_id;

        $member = User::where(function ($q) use ($orgId) {
                $q->where('parent_id', $orgId)->orWhere('id', $orgId);
            })
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', 1);
            })
            ->where(function ($q) use ($raw, $digits) {
                $q->whereRaw('LOWER(email) = ?', [strtolower($raw)])
                    ->orWhere('phone_number', $raw);
                if (strlen($digits) >= 7) {
                    $q->orWhere('phone_number', 'like', '%' . substr($digits, -10));
                }
            })
            ->first();

        if (!$member) {
            return redirect()->back()->withInput()->with('error', __('No active member found with that email or phone number at this gym.'));
        }

        $brand = $this->orgBranding($orgId);
        $paused = false;
        $result = $this->markAttendance($outlet, $member);
        $checkedInMember = $member;

        return view('outlet.checkin', compact('outlet', 'sig', 'brand', 'paused', 'result', 'checkedInMember'));
    }
}
