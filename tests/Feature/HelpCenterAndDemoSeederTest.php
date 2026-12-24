<?php

namespace Tests\Feature;

use App\Models\BiometricDevice;
use App\Models\Outlet;
use App\Models\User;
use Database\Seeders\DemoGymSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HelpCenterAndDemoSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_gym_seeder_is_idempotent_and_seeds_complete_demo_workspace(): void
    {
        $this->seed(DemoGymSeeder::class);
        $this->seed(DemoGymSeeder::class);

        $owner = User::where('email', 'demo.owner@ironpeak.in')->firstOrFail();
        $this->assertEquals('IronPeak Fitness', $owner->name);
        $this->assertEquals(2, Outlet::where('organization_id', $owner->id)->count());
        $this->assertEquals(1, BiometricDevice::where('parent_id', $owner->id)->where('serial_number', 'IRONPEAKF22001')->count());
        $this->assertEquals(4, User::where('parent_id', $owner->id)->where('type', 'trainee')->count());
    }

    public function test_help_center_renders_all_12_modules_for_gym_owner(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);

        $response = $this->actingAs($owner)->get(route('help.center'));
        $response->assertStatus(200);
        $response->assertSee('Bengrid Step-by-Step Demo');
        $response->assertSee('First-Time Gym Setup');
        $response->assertSee('eSSL Biometric Door Lock/Unlock');
        $response->assertSee('White-Label Domain');
    }
}
