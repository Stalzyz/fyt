<?php

namespace Tests\Feature;

use App\Http\Controllers\OutletCheckinController;
use App\Models\Attendance;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MemberReceptionCheckinStreakTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_qr_scanner_route_is_disabled_and_redirects_to_outlets(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);

        $response = $this->actingAs($owner)->get('/app/qr-attendance/scan');
        $response->assertRedirect(route('outlets.index'));

        $postResponse = $this->actingAs($owner)->postJson('/app/qr-attendance/scan', ['qr' => 'dummy']);
        $postResponse->assertStatus(403);
    }

    public function test_member_reception_qr_checkin_shows_daily_streak_appreciation_and_next_goal(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create([
            'type' => 'trainee',
            'parent_id' => $owner->id,
            'name' => 'Karthik R',
            'email' => 'karthik.streak@example.com',
            'is_active' => 1,
        ]);

        $outlet = Outlet::create([
            'organization_id' => $owner->id,
            'name' => 'Coimbatore Main Branch',
            'is_active' => true,
        ]);

        // Seed 2 previous consecutive days so today's check-in hits a 3-Day Streak
        Attendance::create([
            'user_id' => $member->id,
            'date' => now()->subDays(2)->toDateString(),
            'checked_in_time' => '07:10:00',
            'parent_id' => $owner->id,
        ]);
        Attendance::create([
            'user_id' => $member->id,
            'date' => now()->subDay()->toDateString(),
            'checked_in_time' => '07:15:00',
            'parent_id' => $owner->id,
        ]);

        $sig = OutletCheckinController::signatureFor($outlet);

        $response = $this->post(route('outlet.checkin.submit', ['outlet' => $outlet->id, 'sig' => $sig]), [
            'identifier' => 'karthik.streak@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Check-In Confirmed!');
        $response->assertSee('3 Day Streak');
        $response->assertSee('3-Day Streak Going Strong!');
        $response->assertSee('ON FIRE');
        $response->assertSee('Next Goal');
        $response->assertSee('7-Day Streak');
        $response->assertSee('4 days left');
    }
}
