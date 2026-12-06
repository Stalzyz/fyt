<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Outlet;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\Type;
use App\Models\User;
use App\Services\SetupChecklistService;
use Database\Seeders\DefaultDataUsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GymitWorkflowSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataUsersTableSeeder::class);
    }

    protected function createFreshGymOwner(string $name, string $email): User
    {
        $ownerRole = Role::where('name', 'owner')->firstOrFail();

        $owner = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'type' => 'owner',
            'lang' => 'english',
            'email_verified_at' => now(),
            'profile' => 'avatar.png',
            'subscription' => 1,
            'parent_id' => 1,
        ]);
        $owner->assignRole($ownerRole);

        return $owner;
    }

    /**
     * Scenario A: Brand-new gym owner completes full operational lifecycle
     * (Register -> Onboarding Profile -> Outlet -> Plan -> Coach -> Member -> Enrol -> Class -> Assign Coach -> Book Member -> Attendance).
     */
    public function test_scenario_a_brand_new_gym_owner_complete_end_to_end_journey(): void
    {
        // 1. Register brand-new gym owner -> redirected to Guided Onboarding
        $regResponse = $this->post('/register', [
            'name' => 'Apex Strength Owner',
            'email' => 'apex.owner@gymit.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $regResponse->assertRedirect(route('onboarding.index'));

        $owner = User::where('email', 'apex.owner@gymit.test')->firstOrFail();
        $this->actingAs($owner);

        // Remove legacy sample trainer/trainee created on registration so we verify true zero-to-live onboarding
        TraineeDetail::where('parent_id', $owner->id)->delete();
        TrainerDetail::where('parent_id', $owner->id)->delete();
        User::where('parent_id', $owner->id)->whereIn('type', ['trainer', 'trainee'])->delete();

        // 2. Onboarding Step 1: Gym Profile
        $this->post(route('onboarding.profile'), [
            'app_name' => 'Apex Strength Club',
            'company_email' => 'hello@apexstrength.test',
            'company_phone' => '9876543210',
            'CURRENCY_SYMBOL' => '₹',
            'timezone' => 'Asia/Kolkata',
        ])->assertRedirect(route('onboarding.index', ['step' => 2]));

        // 3. Onboarding Step 2: Primary Outlet
        $this->post(route('onboarding.outlet'), [
            'name' => 'Apex Indiranagar Flagship',
            'address' => '100 Feet Road, Indiranagar',
            'phone' => '9876543210',
            'operating_hours' => '5:30 AM - 10:30 PM',
        ])->assertRedirect(route('onboarding.index', ['step' => 3]));

        $outlet = Outlet::forOrganization($owner->id)->firstOrFail();
        $this->assertSame('Apex Indiranagar Flagship', $outlet->name);

        // 4. Onboarding Step 3: Membership Plan
        $this->post(route('onboarding.plan'), [
            'title' => 'Monthly All-Access',
            'package' => 'monthly',
            'amount' => 2500,
            'notes' => 'Unlimited gym floor + classes',
        ])->assertRedirect(route('onboarding.index', ['step' => 4]));

        $plan = Membership::where('parent_id', $owner->id)->firstOrFail();
        $this->assertEquals(2500, (float) $plan->amount);

        // 5. Onboarding Step 4: Add Coach
        $this->post(route('onboarding.team'), [
            'role_kind' => 'trainer',
            'name' => 'Coach Rohan Verma',
            'email' => 'rohan.coach@apexstrength.test',
            'phone_number' => '9988776655',
            'qualification' => 'CSCS Strength Coach',
        ])->assertRedirect(route('onboarding.index', ['step' => 5]));

        $coach = User::where('parent_id', $owner->id)->where('type', 'trainer')->firstOrFail();

        // 6. Register Member & Enrol in Membership Plan
        $this->post(route('trainees.store'), [
            'name' => 'Karan Malhotra',
            'email' => 'karan.member@apexstrength.test',
            'phone_number' => '9123456789',
            'membership_plan' => $plan->id,
            'membership_start_date' => date('Y-m-d'),
            'outlet_id' => $outlet->id,
            'trainer_assign' => $coach->id,
        ])->assertRedirect();

        $member = User::where('parent_id', $owner->id)->where('email', 'karan.member@apexstrength.test')->firstOrFail();
        $this->assertSame('active', $member->traineeDetail->lifecycleState()['key']);
        $this->assertDatabaseHas('invoices', ['parent_id' => $owner->id, 'user_id' => $member->id]);

        // 7. Create Class (capacity 2), Assign Coach & Book Member
        $this->post(route('classes.store'), [
            'title' => 'Morning Barbell Club',
            'capacity' => 2,
            'fees' => 0,
            'outlet_id' => $outlet->id,
            'status' => 'active',
            'days' => ['Monday'],
            'start_time' => ['07:00'],
            'end_time' => ['08:00'],
        ])->assertRedirect();

        $gymClass = Classes::where('parent_id', $owner->id)->where('title', 'Morning Barbell Club')->firstOrFail();

        // Assign Coach via class workspace endpoint
        $this->post(route('classes.user.assign.store', [$gymClass->id, 'trainer']), [
            'user' => [$coach->id],
        ])->assertSessionHas('success');

        // Book Member via class workspace endpoint
        $this->post(route('classes.user.assign.store', [$gymClass->id, 'trainee']), [
            'user' => [$member->id],
        ])->assertSessionHas('success');

        $this->assertEquals(1, ClassAssign::where('classes_id', $gymClass->id)->where('assign_type', 'trainer')->count());
        $this->assertEquals(1, ClassAssign::where('classes_id', $gymClass->id)->where('assign_type', 'trainee')->count());

        // Duplicate booking attempt is idempotent (no duplicate ClassAssign row)
        $this->post(route('classes.user.assign.store', [$gymClass->id, 'trainee']), [
            'user' => [$member->id],
        ]);
        $this->assertEquals(1, ClassAssign::where('classes_id', $gymClass->id)->where('assign_type', 'trainee')->count());

        // 8. Record Member Attendance
        $this->post(route('attendances.store'), [
            'user_id' => $member->id,
            'date' => date('Y-m-d'),
            'checked_in_time' => '07:02',
            'notes' => 'Checked in for Morning Barbell Club',
        ])->assertRedirect();

        $this->assertEquals(1, Attendance::where('parent_id', $owner->id)->where('user_id', $member->id)->count());

        // 9. Verify SetupChecklistService reports all 6 core + recommended operational milestones complete (100%)
        $checklist = app(SetupChecklistService::class)->evaluate($owner->id);
        $this->assertEquals(6, $checklist['completed_primary']);
        $this->assertEquals(100, $checklist['percent']);
        $this->assertTrue($checklist['is_core_complete']);
    }

    /**
     * Scenario B: Missing dependency inline creation via Universal Quick-Create API
     * without losing form context, followed by saving the parent Class + Capacity enforcement.
     */
    public function test_scenario_b_inline_quick_create_dependencies_and_class_capacity_enforcement(): void
    {
        $owner = $this->createFreshGymOwner('Pulse Studio Owner', 'pulse@gymit.test');
        $this->actingAs($owner);

        // Create Coach inline via AJAX Quick-Create while on Class creation flow
        $coachJson = $this->postJson(route('quick-create.store', 'coach'), [
            'name' => 'Inline Coach Meera',
            'email' => 'meera.coach@pulse.test',
            'qualification' => 'Pilates & Mobility',
        ])->assertStatus(200)->assertJson(['ok' => true])->json();

        // Create Category inline
        $catJson = $this->postJson(route('quick-create.store', 'category'), [
            'title' => 'Reformer Pilates',
        ])->assertStatus(200)->assertJson(['ok' => true])->json();

        // Create Outlet inline
        $outletJson = $this->postJson(route('quick-create.store', 'outlet'), [
            'name' => 'Pulse Bandra Studio',
            'city' => 'Mumbai',
        ])->assertStatus(200)->assertJson(['ok' => true])->json();

        // Also verify membership_plan, finance_type, and exercise quick-create endpoints
        $this->postJson(route('quick-create.store', 'membership_plan'), [
            'title' => 'Quarterly Studio Pass',
            'package' => 'quarterly',
            'amount' => 6000,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->postJson(route('quick-create.store', 'finance_type'), [
            'title' => 'Personal Training Add-on',
            'type' => 'invoice',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->postJson(route('quick-create.store', 'exercise'), [
            'title' => 'Kettlebell Turkish Get-Up',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        // Save Class referencing the inline-created Coach, Category, and Outlet (Capacity = 1)
        $this->post(route('classes.store'), [
            'title' => 'Evening Reformer Session',
            'capacity' => 1,
            'fees' => 300,
            'category_id' => $catJson['id'],
            'outlet_id' => $outletJson['id'],
            'trainer' => [$coachJson['id']],
            'days' => ['Wednesday'],
            'start_time' => ['18:00'],
            'end_time' => ['19:00'],
        ])->assertRedirect();

        $class = Classes::where('parent_id', $owner->id)->where('title', 'Evening Reformer Session')->firstOrFail();
        $this->assertEquals($catJson['id'], $class->category_id);
        $this->assertEquals($outletJson['id'], $class->outlet_id);
        $this->assertEquals(1, $class->classAssignTrainer()->count());

        // Also verify Draft Class creation WITHOUT schedule or coach succeeds cleanly
        $this->post(route('classes.store'), [
            'title' => 'Upcoming Weekend Bootcamp (Draft)',
            'status' => 'draft',
            'days' => ['Saturday'],
            'start_time' => [''],
            'end_time' => [''],
        ])->assertRedirect();
        $this->assertDatabaseHas('classes', [
            'parent_id' => $owner->id,
            'title' => 'Upcoming Weekend Bootcamp (Draft)',
            'status' => 'draft',
        ]);

        // Test Capacity = 1 enforcement: book Member 1 (succeeds & auto-provisions 'Class Fees' Type), book Member 2 (rejected)
        $this->post(route('trainees.store'), ['name' => 'Member One', 'email' => 'm1@pulse.test']);
        $this->post(route('trainees.store'), ['name' => 'Member Two', 'email' => 'm2@pulse.test']);
        $m1 = User::where('email', 'm1@pulse.test')->firstOrFail();
        $m2 = User::where('email', 'm2@pulse.test')->firstOrFail();

        $this->post(route('classes.user.assign.store', [$class->id, 'trainee']), ['user' => [$m1->id]])
            ->assertSessionHas('success');
        $this->assertTrue(Type::where('parent_id', $owner->id)->where('title', 'Class Fees')->exists());

        $this->post(route('classes.user.assign.store', [$class->id, 'trainee']), ['user' => [$m2->id]])
            ->assertSessionHas('error');
        $this->assertEquals(1, ClassAssign::where('classes_id', $class->id)->where('assign_type', 'trainee')->count());
    }

    /**
     * Scenario C: Member created without membership plan (walk-in) + later enrolled
     * preserving member data & generating paid invoice + CSV bulk import.
     */
    public function test_scenario_c_member_without_membership_and_later_enrolment_plus_csv_import(): void
    {
        $owner = $this->createFreshGymOwner('Iron Works Owner', 'iron@gymit.test');
        $this->actingAs($owner);

        // 1. Register walk-in member with ONLY name & email (zero plans, zero categories in DB!)
        $this->post(route('trainees.store'), [
            'name' => 'anya walkin',
            'email' => 'anya@ironworks.test',
        ])->assertRedirect();

        $member = User::where('parent_id', $owner->id)->where('email', 'anya@ironworks.test')->firstOrFail();
        $detail = TraineeDetail::where('user_id', $member->id)->firstOrFail();
        $this->assertEquals(0, (int) $detail->membership_plan);
        $this->assertNull($detail->membership_start_date);
        $this->assertSame('registered', $detail->lifecycleState()['key']);
        $this->assertEquals(0, Invoice::where('parent_id', $owner->id)->where('user_id', $member->id)->count());

        // Member directory & workspace render 200 OK even with null DOB, null category, null plan
        $this->get(route('trainees.index'))->assertStatus(200)->assertSee('Registered (No Plan)');
        $this->get(route('trainees.show', Crypt::encrypt($member->id)))->assertStatus(200)->assertSee('Assign Membership Plan');

        // 2. Create Membership Plan and Enrol the existing member with immediate payment
        $plan = Membership::create([
            'title' => 'Annual Gold',
            'package' => 'yearly',
            'amount' => 15000,
            'parent_id' => $owner->id,
        ]);

        $originalTraineeNumber = $detail->trainee_id;

        $this->post(route('membership.renew.store'), [
            'trainee_id' => $member->id,
            'membership_plan' => $plan->id,
            'membership_start_date' => '2026-12-04',
            'payment_status' => 'paid',
        ])->assertRedirect()->assertSessionHas('success');

        $detail->refresh();
        $this->assertEquals($originalTraineeNumber, $detail->trainee_id);
        $this->assertEquals($plan->id, (int) $detail->membership_plan);
        $this->assertSame('active', $detail->lifecycleState()['key']);

        $invoice = Invoice::where('parent_id', $owner->id)->where('user_id', $member->id)->firstOrFail();
        $this->assertSame('paid', $invoice->status);

        // 3. Test CSV Bulk Import (skips existing email, imports valid new members)
        $csvContent = "name,email,phone,gender\nAnya Duplicate,anya@ironworks.test,9000000001,Female\nVikram CSV,vikram.csv@ironworks.test,9000000002,Male\nPriya CSV,priya.csv@ironworks.test,9000000003,Female\n";
        $csvFile = UploadedFile::fake()->createWithContent('members.csv', $csvContent);

        $this->post(route('trainees.import'), [
            'csv_file' => $csvFile,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(3, User::where('parent_id', $owner->id)->where('type', 'trainee')->count());
    }

    /**
     * Scenario D: Enquiry logged -> updated -> converted to member preserving history & preventing duplicates.
     */
    public function test_scenario_d_enquiry_to_member_conversion_preserves_history(): void
    {
        $owner = $this->createFreshGymOwner('Elevate Gym Owner', 'elevate@gymit.test');
        $this->actingAs($owner);

        $plan = Membership::create([
            'title' => 'Monthly Starter',
            'package' => 'monthly',
            'amount' => 1800,
            'parent_id' => $owner->id,
        ]);

        // 1. Log Enquiry
        $this->post(route('contact.store'), [
            'name' => 'Siddharth Rao',
            'email' => 'sid.rao@prospect.test',
            'contact_number' => '9845012345',
            'source' => 'Walk-in',
            'status' => 'new',
            'subject' => 'Strength & Conditioning',
            'message' => 'Visited evening shift, wants trial',
        ])->assertSessionHas('success');

        $enquiry = Contact::where('parent_id', $owner->id)->where('email', 'sid.rao@prospect.test')->firstOrFail();
        $this->assertSame('new', $enquiry->status);

        // 2. Update Enquiry with Trial Date
        $this->put(route('contact.update', $enquiry->id), [
            'name' => 'Siddharth Rao',
            'email' => 'sid.rao@prospect.test',
            'contact_number' => '9845012345',
            'status' => 'trial_booked',
            'trial_date' => '2026-12-06',
        ])->assertSessionHas('success');

        $enquiry->refresh();
        $this->assertSame('trial_booked', $enquiry->status);

        // 3. Convert Enquiry to Member with Plan
        $this->post(route('contact.convert', $enquiry->id), [
            'email' => 'sid.rao@prospect.test',
            'membership_plan' => $plan->id,
            'membership_start_date' => '2026-12-04',
        ])->assertSessionHas('success');

        $enquiry->refresh();
        $this->assertSame('converted', $enquiry->status);
        $this->assertNotNull($enquiry->converted_user_id);

        $member = User::findOrFail($enquiry->converted_user_id);
        $this->assertSame('Siddharth Rao', $member->name);
        $this->assertEquals($owner->id, (int) $member->parent_id);
        $this->assertEquals(1, Invoice::where('parent_id', $owner->id)->where('user_id', $member->id)->count());

        // 4. Attempting conversion a second time redirects cleanly without creating duplicate User
        $this->post(route('contact.convert', $enquiry->id), [
            'email' => 'sid.rao@prospect.test',
        ]);
        $this->assertEquals(1, User::where('email', 'sid.rao@prospect.test')->count());
    }

    /**
     * Scenario E: Strict Multi-Tenant Isolation between two Gym Organisations.
     */
    public function test_scenario_e_strict_multi_tenant_isolation(): void
    {
        $ownerA = $this->createFreshGymOwner('Gym Alpha', 'alpha@gymit.test');
        $ownerB = $this->createFreshGymOwner('Gym Beta', 'beta@gymit.test');

        // Seed records under Gym Beta
        $this->actingAs($ownerB);
        $outletB = Outlet::create(['organization_id' => $ownerB->id, 'name' => 'Beta Secret Outlet']);
        $planB = Membership::create(['title' => 'Beta VIP Plan', 'package' => 'monthly', 'amount' => 9999, 'parent_id' => $ownerB->id]);
        $this->post(route('trainees.store'), ['name' => 'Beta Member', 'email' => 'member@beta.test']);
        $memberB = User::where('email', 'member@beta.test')->firstOrFail();
        $classB = Classes::create(['title' => 'Beta Private Class', 'fees' => 0, 'parent_id' => $ownerB->id]);
        $contactB = Contact::create(['name' => 'Beta Lead', 'email' => 'lead@beta.test', 'parent_id' => $ownerB->id]);

        // Switch to Gym Alpha (fresh session) and verify Gym Beta's data is completely isolated
        $this->flushSession();
        $this->actingAs($ownerA);

        $this->get(route('trainees.index'))->assertStatus(200)->assertDontSee('Beta Member');
        $this->get(route('classes.index'))->assertStatus(200)->assertDontSee('Beta Private Class');
        $this->get(route('outlets.index'))->assertStatus(200)->assertDontSee('Beta Secret Outlet');
        $this->get(route('contact.index'))->assertStatus(200)->assertDontSee('Beta Lead');

        // Direct ID / Encrypted ID cross-tenant access attempts return 404
        $this->get(route('trainees.show', Crypt::encrypt($memberB->id)))->assertStatus(404);
        $this->get(route('classes.show', Crypt::encrypt($classB->id)))->assertStatus(404);
        $this->put(route('outlets.update', $outletB->id), ['name' => 'Hacked'])->assertStatus(404);
        $this->post(route('contact.convert', $contactB->id), ['email' => 'lead@beta.test'])->assertStatus(404);

        // Attempting to assign Gym Beta's plan to a new Gym Alpha member is rejected
        $this->post(route('trainees.store'), [
            'name' => 'Alpha Member',
            'email' => 'member@alpha.test',
            'membership_plan' => $planB->id,
            'membership_start_date' => date('Y-m-d'),
        ])->assertSessionHas('error');
    }

    /**
     * Scenario F: Incomplete onboarding never traps user; progress & smart recommendations persist across requests.
     */
    public function test_scenario_f_incomplete_onboarding_resumes_and_never_traps_owner(): void
    {
        $owner = $this->createFreshGymOwner(' Titan Fitness ', 'titan@gymit.test');
        $this->actingAs($owner);

        // Complete Step 1 only
        $this->post(route('onboarding.profile'), [
            'app_name' => 'Titan Fitness Club',
            'company_phone' => '9111222333',
            'CURRENCY_SYMBOL' => '$',
            'timezone' => 'UTC',
        ])->assertRedirect(route('onboarding.index', ['step' => 2]));

        // Skip directly to Dashboard — never blocked or redirected back to wizard
        $dashResponse = $this->get(route('dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Setup Checklist');
        $dashResponse->assertSee(route('onboarding.index'), false);
        $dashResponse->assertSee('Recommended Next Action');

        // Checklist accurately reflects 1 of 6 primary steps completed
        $checklist = app(SetupChecklistService::class)->evaluate($owner->id);
        $this->assertEquals(1, $checklist['completed_primary']);
        $this->assertNotNull($checklist['recommendation']);
        $this->assertSame('no_plans', $checklist['recommendation']['key']);

        // Dismiss smart recommendation and verify dismissal persists
        $this->postJson(route('onboarding.dismiss_recommendation'), [
            'key' => 'no_plans',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $checklistAfterDismiss = app(SetupChecklistService::class)->evaluate($owner->id);
        $this->assertSame('no_coaches', $checklistAfterDismiss['recommendation']['key']);

        // Re-opening Guided Setup resumes cleanly at Step 2 with Step 1 marked Done
        $this->get(route('onboarding.index'))->assertStatus(200)->assertSee('Titan Fitness Club');
    }
}
