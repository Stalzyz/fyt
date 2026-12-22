<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PackageFeatureControlsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_package_feature_gates_block_disabled_modules_and_enforce_single_gym(): void
    {
        $starter = Subscription::create([
            'title' => 'Starter Test Plan',
            'package_amount' => 999,
            'interval' => 'Monthly',
            'user_limit' => 2,
            'trainer_limit' => 2,
            'trainee_limit' => 100,
            'outlet_limit' => 5,
            'biometric_device_limit' => 1,
            'is_public' => true,
            'enabled_multi_gym' => false,
            'enabled_biometric' => false,
            'enabled_whitelabel' => false,
            'enabled_mobile_app' => false,
        ]);

        $owner = User::factory()->create([
            'type' => 'owner',
            'parent_id' => 1,
            'subscription' => $starter->id,
            'subscription_expire_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->assertFalse($owner->hasPackageFeature('enabled_biometric'));
        $this->assertFalse($owner->hasPackageFeature('enabled_whitelabel'));
        $this->assertFalse($owner->hasPackageFeature('enabled_mobile_app'));
        // Multi-gym OFF enforces single branch limit (1) even if outlet_limit is 5
        $this->assertEquals(1, $owner->effectivePackageLimit('outlet_limit'));

        // Middleware blocks direct access to Biometric Doors & White-Label
        $this->actingAs($owner)->get('/app/biometric-doors')->assertRedirect(route('subscriptions.index'));
        $this->actingAs($owner)->get('/whitelabel')->assertRedirect(route('subscriptions.index'));

        // Turn off CRM Leads, Classes & Expenses on package -> global middleware blocks them too
        $starter->enabled_crm_leads = false;
        $starter->enabled_classes = false;
        $starter->enabled_expenses = false;
        $starter->save();

        $this->actingAs($owner)->get(route('contact.index'))->assertRedirect(route('subscriptions.index'));
        $this->actingAs($owner)->get(route('classes.index'))->assertRedirect(route('subscriptions.index'));
        $this->actingAs($owner)->get(route('expense.index'))->assertRedirect(route('subscriptions.index'));
    }

    public function test_subscription_update_persists_toggled_off_and_back_on_switches(): void
    {
        $superAdmin = User::where('type', 'super admin')->first()
            ?: User::factory()->create(['type' => 'super admin', 'parent_id' => 0]);

        $plan = Subscription::create([
            'title' => 'Toggle Test Plan',
            'package_amount' => 1499,
            'interval' => 'Monthly',
            'user_limit' => 5,
            'trainer_limit' => 5,
            'trainee_limit' => 200,
            'outlet_limit' => 2,
            'biometric_device_limit' => 1,
            'is_public' => true,
            'enabled_biometric' => true,
            'enabled_multi_gym' => true,
            'enabled_whitelabel' => true,
        ]);

        // Submit PUT with biometric & whitelabel explicitly set to 0 (unchecked hidden input)
        $payload = [
            'title' => 'Toggle Test Plan',
            'package_amount' => 1499,
            'interval' => 'Monthly',
            'trial_days' => 7,
            'user_limit' => 5,
            'trainer_limit' => 5,
            'trainee_limit' => 200,
            'outlet_limit' => 2,
            'biometric_device_limit' => 1,
            'is_public' => '1',
            'enabled_biometric' => '0',
            'enabled_whitelabel' => '0',
            'enabled_multi_gym' => '1',
        ];

        $this->actingAs($superAdmin)->put(route('subscriptions.update', $plan->id), $payload)->assertRedirect(route('subscriptions.index'));

        $plan->refresh();
        $this->assertFalse((bool) $plan->enabled_biometric);
        $this->assertFalse((bool) $plan->enabled_whitelabel);
        $this->assertTrue((bool) $plan->enabled_multi_gym);

        // Turn biometric back ON and confirm it persists as true
        $payload['enabled_biometric'] = '1';
        $this->actingAs($superAdmin)->put(route('subscriptions.update', $plan->id), $payload)->assertRedirect(route('subscriptions.index'));

        $plan->refresh();
        $this->assertTrue((bool) $plan->enabled_biometric);
        $this->assertFalse((bool) $plan->enabled_whitelabel);

        // Verify the rendered Edit modal HTML uses real feature keys (not numeric 0, 1, 2)
        $editHtml = $this->actingAs($superAdmin)->get(route('subscriptions.edit', \Illuminate\Support\Facades\Crypt::encrypt($plan->id)));
        $editHtml->assertStatus(200);
        $editHtml->assertSee('name="enabled_biometric"', false);
        $editHtml->assertSee('name="enabled_whitelabel"', false);
        $editHtml->assertDontSee('name="0"', false);
    }

    public function test_super_admin_per_tenant_overrides_force_allow_and_bump_limits(): void
    {
        $superAdmin = User::factory()->create(['type' => 'super admin', 'parent_id' => 0]);

        $starter = Subscription::create([
            'title' => 'Basic Locked Plan',
            'package_amount' => 499,
            'interval' => 'Monthly',
            'user_limit' => 1,
            'trainer_limit' => 1,
            'trainee_limit' => 50,
            'outlet_limit' => 1,
            'biometric_device_limit' => 0,
            'is_public' => false,
            'enabled_multi_gym' => false,
            'enabled_biometric' => false,
            'enabled_whitelabel' => false,
        ]);

        $owner = User::factory()->create([
            'type' => 'owner',
            'parent_id' => 1,
            'subscription' => $starter->id,
            'subscription_expire_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->assertFalse($owner->hasPackageFeature('enabled_biometric'));

        // Super Admin grants Force ON for biometric + multi-gym and bumps branch & door limits
        $resp = $this->actingAs($superAdmin)->post(route('users.feature_overrides', $owner->id), [
            'features' => [
                'enabled_biometric' => 'allow',
                'enabled_multi_gym' => 'allow',
                'enabled_qr_checkin' => 'deny',
            ],
            'limits' => [
                'outlet_limit' => 4,
                'biometric_device_limit' => 3,
            ],
        ]);

        $resp->assertRedirect();

        $owner->refresh();
        $this->assertTrue($owner->hasPackageFeature('enabled_biometric'));
        $this->assertTrue($owner->hasPackageFeature('enabled_multi_gym'));
        $this->assertFalse($owner->hasPackageFeature('enabled_qr_checkin'));
        $this->assertEquals(4, $owner->effectivePackageLimit('outlet_limit'));
        $this->assertEquals(3, $owner->effectivePackageLimit('biometric_device_limit'));
    }
}
