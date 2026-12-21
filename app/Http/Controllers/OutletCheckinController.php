<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Workout;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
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

    protected function markAttendance(Outlet $outlet, User $member, string $action = 'auto', ?string $sessionSummary = null): array
    {
        $today = now()->toDateString();
        $todayWorkout = $this->todayWorkoutFor((int) $outlet->organization_id, $member);
        $existing = Attendance::where('parent_id', $outlet->organization_id)
            ->where('user_id', $member->id)
            ->where('date', $today)
            ->first();

        if (! $existing) {
            $attendance = Attendance::create([
                'user_id' => $member->id,
                'date' => $today,
                'checked_in_time' => now()->format('H:i:s'),
                'checked_out_time' => null,
                'parent_id' => $outlet->organization_id,
                'notes' => 'Outlet QR Check-In: ' . $outlet->name,
            ]);

            return [
                'status' => 'checked_in',
                'already' => false,
                'attendance' => $attendance,
                'checked_in_iso' => Carbon::parse($today . ' ' . $attendance->checked_in_time)->toIso8601String(),
                'duration_label' => null,
                'today_workout' => $todayWorkout,
                'message' => __('Checked in at :outlet! Your live workout timer has started.', ['outlet' => $outlet->name]),
                'streak' => $this->streakStatsFor((int) $outlet->organization_id, $member),
            ];
        }

        // Already checked in today, not yet clocked out
        if (empty($existing->checked_out_time)) {
            $checkedInAt = Carbon::parse($today . ' ' . $existing->checked_in_time);
            $elapsedMinutes = $checkedInAt->diffInMinutes(now());

            // Clock out if explicitly clicked "Clock Out Now" OR scanned again after 2+ minutes
            if ($action === 'checkout' || $elapsedMinutes >= 2) {
                $nowTime = now()->format('H:i:s');
                $existing->checked_out_time = $nowTime;
                $cleanSummary = trim((string) $sessionSummary);
                if ($cleanSummary !== '') {
                    $existing->notes = trim(($existing->notes ? $existing->notes . ' · ' : '') . mb_substr($cleanSummary, 0, 160));
                }
                $existing->save();

                $durationMins = max(1, $checkedInAt->diffInMinutes(now()));
                $hours = intdiv($durationMins, 60);
                $mins = $durationMins % 60;
                $durationLabel = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";

                return [
                    'status' => 'checked_out',
                    'already' => false,
                    'attendance' => $existing,
                    'checked_in_iso' => $checkedInAt->toIso8601String(),
                    'duration_label' => $durationLabel,
                    'today_workout' => $todayWorkout,
                    'session_summary' => $cleanSummary !== '' ? $cleanSummary : null,
                    'message' => __('Clocked out! Great workout session (:duration).', ['duration' => $durationLabel]),
                    'streak' => $this->streakStatsFor((int) $outlet->organization_id, $member),
                ];
            }

            return [
                'status' => 'active_session',
                'already' => true,
                'attendance' => $existing,
                'checked_in_iso' => $checkedInAt->toIso8601String(),
                'duration_label' => null,
                'today_workout' => $todayWorkout,
                'message' => __('You are currently clocked in since :time.', ['time' => $existing->checked_in_time]),
                'streak' => $this->streakStatsFor((int) $outlet->organization_id, $member),
            ];
        }

        // Already both checked in and clocked out today
        $checkedInAt = Carbon::parse($today . ' ' . $existing->checked_in_time);
        $checkedOutAt = Carbon::parse($today . ' ' . $existing->checked_out_time);
        $durationMins = max(1, $checkedInAt->diffInMinutes($checkedOutAt));
        $hours = intdiv($durationMins, 60);
        $mins = $durationMins % 60;
        $durationLabel = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";

        return [
            'status' => 'completed_today',
            'already' => true,
            'attendance' => $existing,
            'checked_in_iso' => $checkedInAt->toIso8601String(),
            'duration_label' => $durationLabel,
            'today_workout' => $todayWorkout,
            'message' => __('Today’s session is complete (:duration). See you tomorrow!', ['duration' => $durationLabel]),
            'streak' => $this->streakStatsFor((int) $outlet->organization_id, $member),
        ];
    }

    protected function todayWorkoutFor(int $orgId, User $member): array
    {
        $today = now()->toDateString();
        $todayDay = strtolower(now()->format('l'));

        $workout = Workout::where('parent_id', $orgId)
            ->where('assign_to', 'trainee')
            ->where('assign_id', $member->id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('id')
            ->first();

        if (! $workout || empty($workout->workout_history)) {
            return [];
        }

        $decoded = json_decode($workout->workout_history, true);
        if (! is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $rowDay = strtolower(trim((string) ($row['days'] ?? '')));
            if ($rowDay !== '' && $rowDay !== 'all' && $rowDay !== $todayDay) {
                continue;
            }
            $actName = ! empty($row['activity']) ? Workout::activities($row['activity']) : ($row['name'] ?? '');
            if ($actName === '') {
                continue;
            }
            $items[] = [
                'name' => $actName,
                'sets' => (string) ($row['sets'] ?? ''),
                'reps' => (string) ($row['reps'] ?? ''),
                'weight' => (string) ($row['weight'] ?? ''),
                'rest' => (string) ($row['rest'] ?? ''),
            ];
        }

        return array_slice($items, 0, 12);
    }

    public function streakStatsFor(int $orgId, User $member): array
    {
        $dates = Attendance::where('parent_id', $orgId)
            ->where('user_id', $member->id)
            ->select('date')
            ->distinct()
            ->orderByDesc('date')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        $totalCheckins = $dates->count();
        $monthPrefix = now()->format('Y-m');
        $monthCheckins = $dates->filter(fn ($d) => str_starts_with($d, $monthPrefix))->count();

        // Current consecutive daily streak ending today (or yesterday)
        $currentStreak = 0;
        if ($dates->isNotEmpty()) {
            $cursor = Carbon::parse($dates->first());
            $today = Carbon::today();
            if ($cursor->equalTo($today) || $cursor->equalTo($today->copy()->subDay())) {
                $dateSet = $dates->flip();
                while ($dateSet->has($cursor->toDateString())) {
                    $currentStreak++;
                    $cursor->subDay();
                }
            }
        }

        // Longest streak ever achieved
        $longestStreak = 0;
        $run = 0;
        $prev = null;
        foreach ($dates->sort()->values() as $dStr) {
            $d = Carbon::parse($dStr);
            if ($prev && $prev->copy()->addDay()->equalTo($d)) {
                $run++;
            } else {
                $run = 1;
            }
            if ($run > $longestStreak) {
                $longestStreak = $run;
            }
            $prev = $d;
        }

        $milestones = [3, 7, 14, 21, 30, 50, 75, 100];
        $nextGoal = null;
        $prevGoal = 0;
        foreach ($milestones as $m) {
            if ($currentStreak < $m) {
                $nextGoal = $m;
                break;
            }
            $prevGoal = $m;
        }
        if ($nextGoal === null) {
            $prevGoal = (int) (floor($currentStreak / 25) * 25);
            $nextGoal = $prevGoal + 25;
        }

        $daysRemaining = max(1, $nextGoal - $currentStreak);
        $span = max(1, $nextGoal - $prevGoal);
        $progressPct = (int) min(100, max(5, round((($currentStreak - $prevGoal) / $span) * 100)));
        $isMilestoneHit = in_array($currentStreak, $milestones, true);

        [$title, $subtitle, $badge] = match (true) {
            $currentStreak >= 50 => [
                __(':days-Day Elite Legend!', ['days' => $currentStreak]),
                __('Unbelievable discipline — you are setting the standard for the entire gym!'),
                'ELITE STREAK',
            ],
            $currentStreak >= 30 => [
                __('30-Day Champion Unlocked!'),
                __('A full month of unstoppable consistency. Hats off to your dedication!'),
                '30-DAY LEGEND',
            ],
            $currentStreak >= 21 => [
                __('21-Day Habit Master!'),
                __('You have officially built a lasting fitness habit. Keep pushing!'),
                'HABIT UNLOCKED',
            ],
            $currentStreak >= 14 => [
                __('2 Weeks Strong!'),
                __('14+ days of showing up — your strength and consistency are paying off!'),
                '2-WEEK POWER',
            ],
            $currentStreak >= 7 => [
                __('1-Week Streak Achieved!'),
                __('A full week of pure commitment — awesome job staying locked in!'),
                'WEEK WARRIOR',
            ],
            $currentStreak >= 3 => [
                __(':days-Day Streak Going Strong!', ['days' => $currentStreak]),
                __('Momentum is building! Keep showing up to unlock your 7-Day Warrior badge.'),
                'ON FIRE',
            ],
            $currentStreak === 2 => [
                __('2 Days in a Row!'),
                __('Great consistency — come back tomorrow to hit your first 3-Day Streak!'),
                'BUILDING',
            ],
            default => [
                __('Awesome Start! Day 1 Locked In'),
                __('Every great transformation starts with showing up. See you tomorrow for Day 2!'),
                'DAY 1 COMPLETE',
            ],
        };

        return [
            'current' => $currentStreak,
            'longest' => max($longestStreak, $currentStreak),
            'month_checkins' => $monthCheckins,
            'total_checkins' => $totalCheckins,
            'milestones' => [3, 7, 14, 21, 30],
            'is_milestone_hit' => $isMilestoneHit,
            'next_goal' => $nextGoal,
            'days_remaining' => $daysRemaining,
            'progress_pct' => $progressPct,
            'appreciation_title' => $title,
            'appreciation_subtitle' => $subtitle,
            'appreciation_badge' => $badge,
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
        $action = $request->input('action') === 'checkout' ? 'checkout' : 'auto';
        $sessionSummary = $request->input('session_summary');
        $result = $this->markAttendance($outlet, $member, $action, is_string($sessionSummary) ? $sessionSummary : null);
        $checkedInMember = $member;
        $identifierValue = $raw;

        return view('outlet.checkin', compact('outlet', 'sig', 'brand', 'paused', 'result', 'checkedInMember', 'identifierValue'));
    }
}
