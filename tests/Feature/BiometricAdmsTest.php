<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BiometricAdmsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_adms_handshake_marks_device_online_and_returns_options(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $device = BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'Main Gym Door',
            'serial_number' => 'ESSLTEST001',
            'grace_days' => 2,
            'block_mode' => 'disable_group',
            'is_active' => true,
        ]);

        $response = $this->get('/iclock/cdata?SN=ESSLTEST001&options=all&pushver=2.4.1');

        $response->assertStatus(200);
        $response->assertSee('GET OPTION FROM: ESSLTEST001');
        $response->assertSee('Realtime=1');

        $device->refresh();
        $this->assertTrue($device->isOnline());
        $this->assertEquals('ADMS 2.4.1', $device->firmware_version);
    }

    public function test_member_lifecycle_auto_enables_blocks_on_expiry_and_restores_on_renewal(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create(['type' => 'trainee', 'parent_id' => $owner->id, 'name' => 'Arjun Kumar']);

        $device = BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'Entrance F22',
            'serial_number' => 'ESSLTEST002',
            'grace_days' => 1,
            'block_mode' => 'disable_group',
            'active_group' => 1,
            'blocked_group' => 0,
            'auto_sync_enabled' => true,
            'is_active' => true,
        ]);

        // 1. Active member created -> enable_user queued automatically
        $detail = TraineeDetail::create([
            'user_id' => $member->id,
            'trainee_id' => 501,
            'biometric_pin' => '501',
            'fitness_goal' => 'General Fitness',
            'membership_plan' => 1,
            'membership_start_date' => now()->subDays(10)->format('Y-m-d'),
            'membership_expiry_date' => now()->addDays(20)->format('Y-m-d'),
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        // Device polls getrequest and gets enable command
        $poll = $this->get('/iclock/getrequest?SN=ESSLTEST002');
        $poll->assertStatus(200);
        $poll->assertSee('DATA UPDATE USERINFO PIN=501');
        $poll->assertSee('Grp=1');

        $cmd = BiometricCommand::where('device_id', $device->id)->firstOrFail();
        $this->assertEquals('sent', $cmd->status);

        // Device acknowledges execution
        $ack = $this->call('POST', '/iclock/devicecmd?SN=ESSLTEST002', [], [], [], ['CONTENT_TYPE' => 'text/plain'], "ID={$cmd->id}&Return=0\n");
        $ack->assertStatus(200);
        $this->assertEquals('completed', $cmd->fresh()->status);

        // 2. Membership expires past grace_days (2 days ago > 1 grace day) -> scheduler auto-blocks
        $detail->membership_expiry_date = now()->subDays(2)->format('Y-m-d');
        $detail->saveQuietly();

        $this->artisan('biometric:sync-access', ['--tenant' => $owner->id])->assertExitCode(0);

        $blockPoll = $this->get('/iclock/getrequest?SN=ESSLTEST002');
        $blockPoll->assertStatus(200);
        $blockPoll->assertSee('DATA UPDATE USERINFO PIN=501');
        $blockPoll->assertSee('Grp=0');

        // 3. Member renews -> auto-restores door access immediately on save
        $detail->membership_expiry_date = now()->addDays(30)->format('Y-m-d');
        $detail->save();

        $restorePoll = $this->get('/iclock/getrequest?SN=ESSLTEST002');
        $restorePoll->assertStatus(200);
        $restorePoll->assertSee('DATA UPDATE USERINFO PIN=501');
        $restorePoll->assertSee('Grp=1');
    }

    public function test_attlog_punch_creates_attendance_and_biometric_log(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create(['type' => 'trainee', 'parent_id' => $owner->id, 'name' => 'Priya S']);

        $device = BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'Front Door SpeedFace',
            'serial_number' => 'ESSLTEST003',
            'is_active' => true,
        ]);

        TraineeDetail::create([
            'user_id' => $member->id,
            'trainee_id' => 777,
            'biometric_pin' => '777',
            'fitness_goal' => 'General Fitness',
            'membership_plan' => 1,
            'membership_start_date' => now()->subDays(5)->format('Y-m-d'),
            'membership_expiry_date' => now()->addDays(25)->format('Y-m-d'),
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $punchTime = now()->format('Y-m-d H:i:s');
        $rawBody = "777\t{$punchTime}\t0\t15\t0\t0\n";

        $resp = $this->call('POST', '/iclock/cdata?SN=ESSLTEST003&table=ATTLOG', [], [], [], ['CONTENT_TYPE' => 'text/plain'], $rawBody);
        $resp->assertStatus(200);
        $resp->assertSee('OK: 1');

        $this->assertDatabaseHas('biometric_logs', [
            'device_id' => $device->id,
            'user_id' => $member->id,
            'biometric_pin' => '777',
            'verify_mode' => 'face',
            'access_status' => 'granted',
        ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $member->id,
            'parent_id' => $owner->id,
            'date' => now()->format('Y-m-d'),
        ]);
    }

    public function test_per_member_override_force_blocks_active_and_force_allows_expired(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create(['type' => 'trainee', 'parent_id' => $owner->id, 'name' => 'Vikram V']);

        BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'VIP Door',
            'serial_number' => 'ESSLTEST004',
            'active_group' => 1,
            'blocked_group' => 0,
            'auto_sync_enabled' => true,
            'is_active' => true,
        ]);

        // Active member with force_block override -> Grp=0
        $detail = TraineeDetail::create([
            'user_id' => $member->id,
            'trainee_id' => 801,
            'biometric_pin' => 'VIP801',
            'biometric_override' => 'force_block',
            'fitness_goal' => 'Strength',
            'membership_plan' => 1,
            'membership_start_date' => now()->subDays(2)->format('Y-m-d'),
            'membership_expiry_date' => now()->addDays(28)->format('Y-m-d'),
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $poll1 = $this->get('/iclock/getrequest?SN=ESSLTEST004');
        $poll1->assertSee('DATA UPDATE USERINFO PIN=VIP801');
        $poll1->assertSee('Grp=0');

        // Expired member with force_allow override -> Grp=1
        $detail->membership_expiry_date = now()->subDays(15)->format('Y-m-d');
        $detail->biometric_override = 'force_allow';
        $detail->save();

        $poll2 = $this->get('/iclock/getrequest?SN=ESSLTEST004');
        $poll2->assertSee('DATA UPDATE USERINFO PIN=VIP801');
        $poll2->assertSee('Grp=1');
    }

    public function test_expired_scan_creates_admin_alert_and_whatsapp_link_and_coach_sync_works(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $expiredMember = User::factory()->create([
            'type' => 'trainee',
            'parent_id' => $owner->id,
            'name' => 'Deepak M',
            'phone_number' => '919843199556',
        ]);
        $coach = User::factory()->create(['type' => 'trainer', 'parent_id' => $owner->id, 'name' => 'Coach Rahul']);

        $device = BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'Main Gate',
            'serial_number' => 'ESSLTEST005',
            'notify_on_expired_scan' => true,
            'sync_staff_enabled' => true,
            'staff_group' => 1,
            'is_active' => true,
        ]);

        TraineeDetail::create([
            'user_id' => $expiredMember->id,
            'trainee_id' => 902,
            'biometric_pin' => '902',
            'fitness_goal' => 'Fat Loss',
            'membership_plan' => 1,
            'membership_start_date' => now()->subDays(40)->format('Y-m-d'),
            'membership_expiry_date' => now()->subDays(5)->format('Y-m-d'),
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $coachDetail = TrainerDetail::create([
            'user_id' => $coach->id,
            'trainer_id' => 12,
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        // Coach auto-synced with 90012 PIN
        $staffPoll = $this->get('/iclock/getrequest?SN=ESSLTEST005');
        $staffPoll->assertSee('PIN=' . $coachDetail->resolvedBiometricPin());

        // Expired member scans -> creates expired_warning log + AppNotification with WhatsApp link
        $punchTime = now()->format('Y-m-d H:i:s');
        $this->call('POST', '/iclock/cdata?SN=ESSLTEST005&table=ATTLOG', [], [], [], ['CONTENT_TYPE' => 'text/plain'], "902\t{$punchTime}\t0\t1\t0\t0\n")
            ->assertStatus(200);

        $alert = AppNotification::where('user_id', $owner->id)->where('category', 'biometric_alert')->first();
        $this->assertNotNull($alert);
        $this->assertStringContainsString('https://wa.me/919843199556', (string) ($alert->data['whatsapp_url'] ?? ''));

        // Coach scans -> staff_granted + Attendance recorded
        $coachPin = $coachDetail->resolvedBiometricPin();
        $this->call('POST', '/iclock/cdata?SN=ESSLTEST005&table=ATTLOG', [], [], [], ['CONTENT_TYPE' => 'text/plain'], "{$coachPin}\t{$punchTime}\t0\t15\t0\t0\n")
            ->assertStatus(200);

        $this->assertDatabaseHas('biometric_logs', [
            'device_id' => $device->id,
            'user_id' => $coach->id,
            'access_status' => 'staff_granted',
        ]);
        $this->assertDatabaseHas('attendances', [
            'user_id' => $coach->id,
            'parent_id' => $owner->id,
        ]);
    }

    public function test_remote_finger_and_face_enrolment_queues_adms_commands(): void
    {
        $owner = User::factory()->create(['type' => 'owner', 'parent_id' => 1]);
        $member = User::factory()->create(['type' => 'trainee', 'parent_id' => $owner->id, 'name' => 'Sneha K']);

        $device = BiometricDevice::create([
            'parent_id' => $owner->id,
            'name' => 'Reception SpeedFace',
            'serial_number' => 'ESSLTEST006',
            'is_active' => true,
        ]);

        $detail = TraineeDetail::create([
            'user_id' => $member->id,
            'trainee_id' => 610,
            'biometric_pin' => '610',
            'fitness_goal' => 'Mobility',
            'membership_plan' => 1,
            'membership_start_date' => now()->format('Y-m-d'),
            'membership_expiry_date' => now()->addDays(30)->format('Y-m-d'),
            'status' => 1,
            'parent_id' => $owner->id,
        ]);

        $queued = app(\App\Services\Biometric\EsslAdmsService::class)->queueBiometricEnrolment($detail, 'both', $device->id);
        $this->assertEquals(2, $queued);

        $poll = $this->get('/iclock/getrequest?SN=ESSLTEST006');
        $poll->assertStatus(200);
        $poll->assertSee('ENROLL_FP PIN=610');
        $poll->assertSee('ENROLL_BIO TYPE=9');
    }
}
