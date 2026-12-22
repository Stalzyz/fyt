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
