<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Health;
use App\Models\NutritionSchedule;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutActivity;
use App\Services\AppNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MobileSprint3ApiController extends Controller
{
    protected function orgIdFor(User $user): int
    {
        return in_array($user->type, ['owner', 'super admin'], true)
            ? (int) $user->id
            : (int) ($user->parent_id ?: $user->id);
    }

    protected function isCoachOrHigher(User $user): bool
    {
        return $user->type !== 'trainee';
    }

    // ─── 1. SHARED MEMBERS LIST FOR COACHES & OWNERS ──────────────────────────

    public function selectableMembers(Request $request)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Coach or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $search = trim((string) $request->query('q', ''));
        $query = User::where('parent_id', $orgId)
            ->where('type', 'trainee')
            ->with('traineeDetail.membership')
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone_number', 'like', '%' . $search . '%');
            });
        }

        $members = $query->limit(100)->get()->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'phone' => $m->phone_number,
            'phone_number' => $m->phone_number,
            'plan' => $m->traineeDetail?->membership?->title ?? 'No Plan',
        ]);

        return response()->json(['success' => true, 'members' => $members]);
    }

    // ─── 2. WORKOUTS (LIST / CREATE / DELETE) ─────────────────────────────────

    public function listWorkouts(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $query = Workout::where('parent_id', $orgId)->orderByDesc('id');
        if ($user->type === 'trainee') {
            $query->where('assign_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('assign_id', (int) $request->query('user_id'));
        }

        $memberNames = User::where('parent_id', $orgId)->pluck('name', 'id');

        $workouts = $query->limit(30)->get()->map(function ($w) use ($memberNames) {
            $decoded = json_decode((string) $w->workout_history, true);
            $exercises = [];
            if (is_array($decoded)) {
                foreach ($decoded as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $activityVal = $row['activity'] ?? '';
                    $activityName = is_numeric($activityVal)
                        ? (Workout::activities($activityVal) ?: (string) $activityVal)
                        : ((string) $activityVal ?: 'Exercise');
                    $exercises[] = [
                        'day' => (string) ($row['days'] ?? 'Monday'),
                        'activity' => $activityName,
                        'weight' => (string) ($row['weight'] ?? ''),
                        'sets' => (string) ($row['sets'] ?? ''),
                        'reps' => (string) ($row['reps'] ?? ''),
                        'rest' => (string) ($row['rest'] ?? ''),
                    ];
                }
            }

            return [
                'id' => $w->id,
                'assign_id' => $w->assign_id,
                'member_name' => $memberNames[$w->assign_id] ?? 'Member',
                'start_date' => $w->start_date,
                'end_date' => $w->end_date,
                'notes' => $w->notes,
                'exercises' => $exercises,
            ];
        });

        $activities = WorkoutActivity::where('parent_id', $orgId)->orderBy('title')->get(['id', 'title']);

        return response()->json([
            'success' => true,
            'workouts' => $workouts,
            'activities' => $activities,
        ]);
    }

    public function storeWorkout(Request $request)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Coach or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $data = $request->validate([
            'assign_id' => ['required', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'exercises' => ['required', 'array', 'min:1'],
            'exercises.*.day' => ['required', 'string', 'max:30'],
            'exercises.*.activity' => ['required', 'string', 'max:120'],
            'exercises.*.sets' => ['nullable', 'string', 'max:20'],
            'exercises.*.reps' => ['nullable', 'string', 'max:20'],
            'exercises.*.weight' => ['nullable', 'string', 'max:30'],
            'exercises.*.rest' => ['nullable', 'string', 'max:30'],
        ]);

        if (! User::where('parent_id', $orgId)->where('id', $data['assign_id'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Selected member not found.'], 404);
        }

        $history = [];
        foreach ($data['exercises'] as $ex) {
            // Find or create matching WorkoutActivity so web view renders the name too
            $actName = trim($ex['activity']);
            $activityRecord = WorkoutActivity::firstOrCreate(
                ['parent_id' => $orgId, 'title' => $actName],
                ['parent_id' => $orgId, 'title' => $actName]
            );
            $history[] = [
                'days' => trim($ex['day']),
                'activity' => (string) $activityRecord->id,
                'weight' => trim((string) ($ex['weight'] ?? '')),
                'sets' => trim((string) ($ex['sets'] ?? '')),
                'reps' => trim((string) ($ex['reps'] ?? '')),
                'rest' => trim((string) ($ex['rest'] ?? '')),
            ];
        }

        $start = $data['start_date'] ?? Carbon::today()->toDateString();
        $end = $data['end_date'] ?? Carbon::today()->addDays(30)->toDateString();

        $workout = Workout::create([
            'assign_to' => 'trainee',
            'assign_id' => (int) $data['assign_id'],
            'start_date' => $start,
            'end_date' => $end,
            'workout_history' => json_encode($history),
            'notes' => $data['notes'] ?? '',
            'parent_id' => $orgId,
        ]);

        app(AppNotificationService::class)->notifyUser(
            User::find((int) $data['assign_id']),
            $orgId,
            'New Workout Plan Assigned',
            "Your coach assigned a new workout routine (" . count($history) . " exercises). Tap to view!",
            'workout',
            ['screen' => 'Records', 'initialTab' => 'workouts']
        );

        return response()->json(['success' => true, 'message' => 'Workout plan assigned!', 'workout' => $workout], 201);
    }

    public function deleteWorkout(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Coach or staff access required.'], 403);
        }

        $workout = Workout::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $workout) {
            return response()->json(['success' => false, 'message' => 'Workout plan not found.'], 404);
        }

        $workout->delete();

        return response()->json(['success' => true, 'message' => 'Workout plan deleted.']);
    }

    // ─── 3. DIET / NUTRITION PLANS (LIST / CREATE / DELETE) ───────────────────

    public function listNutrition(Request $request)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $query = NutritionSchedule::where('parent_id', $orgId)->with('user')->orderByDesc('id');
        if ($user->type === 'trainee') {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        $plans = $query->limit(30)->get()->map(function ($n) {
            $decoded = json_decode((string) $n->schedules, true);
            $days = is_array($decoded['selected_days'] ?? null) ? $decoded['selected_days'] : [];
            $mealKeys = is_array($decoded['daily_nutrition_plan']['meals'] ?? null) ? $decoded['daily_nutrition_plan']['meals'] : [];
            $mealDescs = is_array($decoded['daily_nutrition_plan']['meal_descriptions'] ?? null) ? $decoded['daily_nutrition_plan']['meal_descriptions'] : [];

            $meals = [];
            foreach ($mealKeys as $key) {
                $meals[] = [
                    'meal' => ucwords(str_replace('_', ' ', (string) $key)),
                    'description' => (string) ($mealDescs[$key] ?? ''),
                ];
            }

            return [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'member_name' => $n->user?->name ?? 'Member',
                'start_date' => $n->start_date,
                'end_date' => $n->end_date,
                'days' => $days,
                'meals' => $meals,
            ];
        });

        return response()->json(['success' => true, 'plans' => $plans]);
    }

    public function storeNutrition(Request $request)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Coach or staff access required.'], 403);
        }

        $orgId = $this->orgIdFor($user);
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'days' => ['nullable', 'array'],
            'meals' => ['required', 'array', 'min:1'],
        ]);

        if (! User::where('parent_id', $orgId)->where('id', $data['user_id'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Selected member not found.'], 404);
        }

        $mealKeys = [];
        $mealDescs = [];
        foreach ($data['meals'] as $key => $desc) {
            $cleanDesc = trim((string) $desc);
            if ($cleanDesc !== '') {
                $mealKeys[] = (string) $key;
                $mealDescs[(string) $key] = $cleanDesc;
            }
        }

        if (count($mealKeys) === 0) {
            return response()->json(['success' => false, 'message' => 'Fill at least one meal description.'], 422);
        }

        $schedulePayload = [
            'selected_days' => ! empty($data['days']) ? $data['days'] : ['All'],
            'daily_nutrition_plan' => [
                'meals' => $mealKeys,
                'meal_descriptions' => $mealDescs,
            ],
        ];

        $plan = NutritionSchedule::create([
            'parent_id' => $orgId,
            'user_id' => (int) $data['user_id'],
            'start_date' => $data['start_date'] ?? Carbon::today()->toDateString(),
            'end_date' => $data['end_date'] ?? Carbon::today()->addDays(30)->toDateString(),
            'schedules' => json_encode($schedulePayload),
        ]);

        app(AppNotificationService::class)->notifyUser(
            User::find((int) $data['user_id']),
            $orgId,
            'New Diet Plan Assigned',
            "Your coach updated your nutrition schedule (" . count($mealKeys) . " meals). Tap to view!",
            'diet',
            ['screen' => 'Records', 'initialTab' => 'diet']
        );

        return response()->json(['success' => true, 'message' => 'Diet plan assigned!', 'plan' => $plan], 201);
    }

    public function deleteNutrition(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Coach or staff access required.'], 403);
        }

        $plan = NutritionSchedule::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $plan) {
            return response()->json(['success' => false, 'message' => 'Diet plan not found.'], 404);
        }

        $plan->delete();

        return response()->json(['success' => true, 'message' => 'Diet plan deleted.']);
    }

    // ─── 4. DELETE HEALTH MEASUREMENT ─────────────────────────────────────────

    public function deleteHealth(Request $request, int $id)
    {
        $user = $request->user();
        $orgId = $this->orgIdFor($user);

        $query = Health::where('parent_id', $orgId);
        if ($user->type === 'trainee') {
            $query->where('user_id', $user->id);
        }

        $record = $query->find($id);
        if (! $record) {
            return response()->json(['success' => false, 'message' => 'Measurement not found.'], 404);
        }

        $record->delete();

        return response()->json(['success' => true, 'message' => 'Measurement deleted.']);
    }
}
