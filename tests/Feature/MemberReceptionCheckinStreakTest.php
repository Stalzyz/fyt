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
        $response->assertSee('liveWorkoutClock');
        $response->assertSee('Active Gym Session');
        $response->assertSee('Rest Timer');
        $response->assertSee('Sets &amp; Reps', false);
        $response->assertSee('exerciseSelect');
        $response->assertSee('weightKgInput');
        $response->assertSee('autoRestToggle');
        $response->assertSee('Goal &amp; Clock-Out Alarm', false);
        $response->assertSee('Hydration');
        $response->assertSee('Clock Out Now');
        $response->assertSee('3 Day Streak');
        $response->assertSee('3-Day Streak Going Strong!');
        $response->assertSee('ON FIRE');
        $response->assertSee('Next Goal');
        $response->assertSee('7-Day Streak');
        $response->assertSee('4 days left');

        // Member taps "Clock Out Now" with session log -> records checked_out_time & shows share button
        $checkoutResp = $this->post(route('outlet.checkin.submit', ['outlet' => $outlet->id, 'sig' => $sig]), [
            'identifier' => 'karthik.streak@example.com',
            'action' => 'checkout',
            'session_summary' => '4 sets / 48 reps · 2,400 kg vol · 750ml water',
        ]);

        $checkoutResp->assertStatus(200);
        $checkoutResp->assertSee('Clocked Out');
        $checkoutResp->assertSee('Workout Duration');
        $checkoutResp->assertSee('2,400 kg vol');
        $checkoutResp->assertSee('Share on WhatsApp');

        $todayAtt = Attendance::where('user_id', $member->id)->where('date', now()->toDateString())->firstOrFail();
        $this->assertNotNull($todayAtt->checked_out_time);
        $this->assertStringContainsString('4 sets / 48 reps', (string) $todayAtt->notes);
    }

    public function test_auto_checkout_command_closes_forgotten_open_sessions(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create(['type' => 'trainee', 'parent_id' => $owner->id]);

        $forgotten = Attendance::create([
            'user_id' => $member->id,
            'date' => now()->subDay()->toDateString(),
            'checked_in_time' => '07:00:00',
            'checked_out_time' => null,
            'parent_id' => $owner->id,
            'notes' => 'Outlet QR Check-In: Main',
        ]);

        $this->artisan('attendance:auto-checkout', ['--hours' => 2])->assertExitCode(0);

        $forgotten->refresh();
        $this->assertEquals('09:00:00', $forgotten->checked_out_time);
        $this->assertStringContainsString('Auto-closed', (string) $forgotten->notes);
    }
}
