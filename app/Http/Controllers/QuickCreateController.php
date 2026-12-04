<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Membership;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TrainerDetail;
use App\Models\Type;
use App\Models\User;
use App\Models\WorkoutActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class QuickCreateController extends Controller
{
    public function store(Request $request, string $entity): JsonResponse
    {
        $orgId = (int) parentId();
        $user = \Auth::user();

        return match ($entity) {
            'coach' => $this->createCoach($request, $orgId, $user),
            'category' => $this->createCategory($request, $orgId, $user),
            'outlet' => $this->createOutlet($request, $orgId, $user),
            'membership_plan' => $this->createMembershipPlan($request, $orgId, $user),
            'finance_type' => $this->createFinanceType($request, $orgId, $user),
            'exercise' => $this->createExercise($request, $orgId, $user),
            default => response()->json(['ok' => false, 'message' => __('Unsupported quick-create type.')], 422),
        };
    }

    protected function createCoach(Request $request, int $orgId, $user): JsonResponse
    {
        if (! ($user->can('create trainer') || $user->can('create user') || $user->type === 'owner')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:30',
            'qualification' => 'nullable|string|max:255',
            'availability' => 'nullable|string|max:255',
        ]);

        $owner = User::find($orgId);
        $subscription = $owner ? Subscription::find($owner->subscription) : null;
        if ($owner && $subscription && $subscription->trainer_limit != 0 && $owner->totalTrainer() >= $subscription->trainer_limit) {
            return response()->json(['ok' => false, 'message' => __('Your coach limit is reached for your active plan.')], 422);
        }

        $coach = DB::transaction(function () use ($orgId, $data) {
            $role = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainer'], ['guard_name' => 'web']);

            $coach = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone_number' => $data['phone_number'] ?? null,
                'password' => Hash::make(Str::random(10)),
                'type' => 'trainer',
                'profile' => 'avatar.png',
                'lang' => 'english',
                'email_verified_at' => now(),
                'parent_id' => $orgId,
            ]);
            $coach->assignRole($role);

            $latest = TrainerDetail::where('parent_id', $orgId)->orderByDesc('trainer_id')->first();
            $nextNo = $latest ? ((int) $latest->trainer_id + 1) : 1;

            TrainerDetail::create([
                'user_id' => $coach->id,
                'trainer_id' => $nextNo,
                'qualification' => $data['qualification'] ?? '',
                'availability' => $data['availability'] ?? null,
                'status' => 1,
                'parent_id' => $orgId,
            ]);

            return $coach;
        });

        return response()->json([
            'ok' => true,
            'entity' => 'coach',
            'id' => $coach->id,
            'label' => $coach->name,
        ]);
    }

    protected function createCategory(Request $request, int $orgId, $user): JsonResponse
    {
        if (! ($user->can('create category') || $user->can('manage category') || $user->type === 'owner')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate(['title' => 'required|string|max:120']);
        $category = Category::firstOrCreate(
            ['parent_id' => $orgId, 'title' => trim($data['title'])]
        );

        return response()->json([
            'ok' => true,
            'entity' => 'category',
            'id' => $category->id,
            'label' => $category->title,
        ]);
    }

    protected function createOutlet(Request $request, int $orgId, $user): JsonResponse
    {
        if ($user->type !== 'owner' && ! $user->can('manage company settings')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
        ]);

        $existing = Outlet::forOrganization($orgId)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
            ->first();

        $outlet = $existing ?: Outlet::create([
            'organization_id' => $orgId,
            'name' => trim($data['name']),
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'phone' => $data['phone'] ?? null,
            'timezone' => 'UTC',
            'is_active' => true,
        ]);

        return response()->json([
            'ok' => true,
            'entity' => 'outlet',
            'id' => $outlet->id,
            'label' => $outlet->name,
        ]);
    }

    protected function createMembershipPlan(Request $request, int $orgId, $user): JsonResponse
    {
        if (! ($user->can('create membership') || $user->type === 'owner')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'package' => 'required|in:' . implode(',', array_keys(Membership::$package)),
            'amount' => 'required|numeric|min:0',
        ]);

        $plan = Membership::create([
            'title' => trim($data['title']),
            'package' => $data['package'],
            'amount' => $data['amount'],
            'notes' => $request->input('notes'),
            'parent_id' => $orgId,
        ]);

        return response()->json([
            'ok' => true,
            'entity' => 'membership_plan',
            'id' => $plan->id,
            'label' => $plan->title,
        ]);
    }

    protected function createFinanceType(Request $request, int $orgId, $user): JsonResponse
    {
        if (! ($user->can('create finance type') || $user->can('manage finance type') || $user->type === 'owner')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'type' => 'required|in:invoice,expense',
        ]);

        $type = Type::firstOrCreate([
            'parent_id' => $orgId,
            'title' => trim($data['title']),
            'type' => $data['type'],
        ]);

        return response()->json([
            'ok' => true,
            'entity' => 'finance_type',
            'id' => $type->id,
            'label' => $type->title,
        ]);
    }

    protected function createExercise(Request $request, int $orgId, $user): JsonResponse
    {
        if (! ($user->can('create workout activity') || $user->can('manage workout activity') || $user->type === 'owner')) {
            return response()->json(['ok' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate(['title' => 'required|string|max:150']);
        $exercise = WorkoutActivity::firstOrCreate([
            'parent_id' => $orgId,
            'title' => trim($data['title']),
        ]);

        return response()->json([
            'ok' => true,
            'entity' => 'exercise',
            'id' => $exercise->id,
            'label' => $exercise->title,
        ]);
    }
}
