<?php

namespace Tests\Feature;

use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\User;
use Database\Seeders\DefaultDataUsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GymitDesignSystemQaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction('find_in_set', function ($needle, $haystack) {
                if ($haystack === null || $haystack === '') {
                    return 0;
                }
                $items = array_map('trim', explode(',', (string) $haystack));
                $pos = array_search((string) $needle, $items, true);
                return $pos === false ? 0 : $pos + 1;
            }, 2);
        }
        $this->seed(DefaultDataUsersTableSeeder::class);
    }

    public function test_authentication_pages_use_unified_gymit_dark_shell(): void
    {
        DB::table('settings')->updateOrInsert(
            ['name' => 'register_page', 'parent_id' => 1],
            ['value' => 'on', 'type' => 'common']
        );

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('gymit-auth')
            ->assertSee('gymit-tokens.css')
            ->assertSee('gymit-system.css')
            ->assertSee('data-gm-toggle-pw="password"', false)
            ->assertSee('btn btn-primary');

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('gymit-auth')
            ->assertSee('Create your Bengrid account');

        $this->get(route('password.request'))
            ->assertStatus(200)
            ->assertSee('gymit-auth')
            ->assertSee('Send Reset Link');

        $owner = User::where('type', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('otp.show'))
            ->assertStatus(200)
            ->assertSee('gymit-auth')
            ->assertSee('Two-factor verification');

        $this->get(route('password.confirm'))
            ->assertStatus(200)
            ->assertSee('gymit-auth')
            ->assertSee('Confirm your password');
    }

    public function test_super_admin_dashboard_and_navigation_use_shared_design_system(): void
    {
        $superAdmin = User::where('type', 'super admin')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Super Admin Control')
            ->assertSee('Tenants')
            ->assertSee('Subscription Plans')
            ->assertSee('Platform Settings')
            ->assertDontSee('Front Desk')
            ->assertDontSee('Training Studio')
            ->assertDontSee('Automation Studio')
            ->assertSee('gm-stat-card')
            ->assertSee('gm-sidebar-footer');

        $this->get(route('users.index'))->assertStatus(200);
        $this->get(route('subscriptions.index'))->assertStatus(200);
    }

    public function test_owner_and_staff_dashboards_render_unified_shell_and_six_group_sidebar(): void
    {
        $owner = User::where('type', 'owner')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Front Desk')
            ->assertSee('Coaching &amp; Training', false)
            ->assertSee('Revenue &amp; Billing', false)
            ->assertSee('Gym Setup')
            ->assertSee('gm-sidebar-footer');

        // Verify Membership create modal includes Create Plan submit button
        $this->get(route('membership.create'))
            ->assertStatus(200)
            ->assertSee('modal-footer')
            ->assertSee('Create Plan');

        // Core module pages render cleanly under unified shell
        foreach (['trainees.index', 'trainers.index', 'classes.index', 'membership.index', 'invoices.index', 'contact.index', 'outlets.index', 'onboarding.index', 'setting.index'] as $routeName) {
            $this->get(route($routeName))->assertStatus(200);
        }

        // Staff / Manager role renders dashboard cleanly
        $manager = User::where('type', 'manager')->firstOrFail();
        $this->flushSession();
        $this->actingAs($manager);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('gm-sidebar-footer');
    }

    public function test_coach_and_member_portal_dashboards_render_safely_with_gymit_components(): void
    {
        $owner = User::where('type', 'owner')->firstOrFail();

        $trainerRole = Role::firstOrCreate(['parent_id' => $owner->id, 'name' => 'trainer'], ['guard_name' => 'web']);
        $coach = User::create([
            'name' => 'QA Coach Priya',
            'email' => 'qa.coach@gymit.test',
            'password' => Hash::make('Password123!'),
            'type' => 'trainer',
            'lang' => 'english',
            'email_verified_at' => now(),
            'profile' => 'avatar.png',
            'parent_id' => $owner->id,
        ]);
        $coach->assignRole($trainerRole);
        TrainerDetail::create([
            'user_id' => $coach->id,
            'trainer_id' => 901,
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $this->actingAs($coach);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Coach Workspace')
            ->assertSee('My Assigned Classes')
            ->assertSee('gm-stat-card')
            ->assertSee('gm-sidebar-footer');

        // Member with NO assigned coach and NO active membership plan (verifies null-safety fix)
        $traineeRole = Role::firstOrCreate(['parent_id' => $owner->id, 'name' => 'trainee'], ['guard_name' => 'web']);
        $member = User::create([
            'name' => 'QA Member Dev',
            'email' => 'qa.member@gymit.test',
            'password' => Hash::make('Password123!'),
            'type' => 'trainee',
            'lang' => 'english',
            'email_verified_at' => now(),
            'profile' => 'avatar.png',
            'parent_id' => $owner->id,
        ]);
        $member->assignRole($traineeRole);
        TraineeDetail::create([
            'user_id' => $member->id,
            'trainee_id' => 902,
            'trainer_assign' => 0,
            'membership_plan' => 0,
            'fitness_goal' => '',
            'age' => 0,
            'category' => 0,
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $this->flushSession();
        $this->actingAs($member);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Member Portal')
            ->assertSee('My Membership')
            ->assertSee('Quick Portal Links')
            ->assertSee('Unassigned')
            ->assertSee('gm-stat-card');
    }

    public function test_custom_dark_error_pages_render_cleanly(): void
    {
        foreach (['403', '404', '419', '500'] as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString('gymit-auth', $html);
            $this->assertStringContainsString($code, $html);
        }
    }
}
