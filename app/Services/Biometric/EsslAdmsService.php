<?php

namespace App\Services\Biometric;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class EsslAdmsService
{
    public function syncMemberAcrossTenantDevices(TraineeDetail $detail, bool $force = false): int
    {
        if (! Schema::hasTable('biometric_devices')) {
            return 0;
        }

        $devices = BiometricDevice::where('parent_id', $detail->parent_id)
            ->where('is_active', true)
            ->where('auto_sync_enabled', true)
            ->get();

        $queued = 0;
        foreach ($devices as $device) {
            if (! empty($device->outlet_id) && ! empty($detail->outlet_id) && (string) $device->outlet_id !== (string) $detail->outlet_id) {
                continue;
            }
            if ($this->syncMemberToDevice($detail, $device, $force)) {
                $queued++;
            }
        }

        return $queued;
    }

    public function syncMemberToDevice(TraineeDetail $detail, BiometricDevice $device, bool $force = false): ?BiometricCommand
    {
        $pin = $this->sanitizePin($detail->resolvedBiometricPin());
        if ($pin === '') {
            return null;
        }

        $allowed = $detail->isBiometricAccessAllowed((int) $device->grace_days);
        $targetStatus = $allowed ? 'active' : 'blocked';

        if (! $force && $detail->biometric_access_status === $targetStatus) {
            $hasExisting = BiometricCommand::where('device_id', $device->id)
                ->where('user_id', $detail->user_id)
                ->exists();
            if ($hasExisting) {
                return null;
            }
        }

        $userName = $this->sanitizeName(optional($detail->userDetail)->name ?? ('Member ' . $pin));

        if ($allowed) {
            $commandType = 'enable_user';
            $payload = sprintf(
                "DATA UPDATE USERINFO PIN=%s\tName=%s\tPri=0\tPasswd=\tCard=\tGrp=%d\tTZ=0000000100000000",
                $pin,
                $userName,
                (int) $device->active_group
            );
        } elseif ($device->block_mode === 'delete_user') {
            $commandType = 'delete_user';
            $payload = sprintf('DATA DELETE USERINFO PIN=%s', $pin);
        } else {
            // Default: keep fingerprint/face enrolled on device, revoke door access group & timezone
            $commandType = 'block_user';
            $payload = sprintf(
                "DATA UPDATE USERINFO PIN=%s\tName=%s\tPri=0\tPasswd=\tCard=\tGrp=%d\tTZ=0000000000000000",
                $pin,
                $userName,
                (int) $device->blocked_group
            );
        }

        // Replace any older unsent access command for this same member & device
        BiometricCommand::where('device_id', $device->id)
            ->where('user_id', $detail->user_id)
            ->whereIn('command_type', ['sync_user', 'enable_user', 'block_user', 'delete_user'])
            ->where('status', 'pending')
            ->delete();

        $command = BiometricCommand::create([
            'parent_id' => $device->parent_id,
            'device_id' => $device->id,
            'user_id' => $detail->user_id,
            'command_type' => $commandType,
            'command_payload' => $payload,
            'status' => 'pending',
        ]);

        if ($detail->biometric_access_status !== $targetStatus) {
            $detail->biometric_access_status = $targetStatus;
            $detail->saveQuietly();
        }

        return $command;
    }

    public function syncAllMembersForDevice(BiometricDevice $device, bool $force = true): int
    {
        $query = TraineeDetail::with('userDetail')
            ->where('parent_id', $device->parent_id);

        if (! empty($device->outlet_id)) {
            $query->where(function ($q) use ($device) {
                $q->where('outlet_id', $device->outlet_id)->orWhereNull('outlet_id');
            });
        }

        $count = 0;
        foreach ($query->get() as $detail) {
            if ($this->syncMemberToDevice($detail, $device, $force)) {
                $count++;
            }
        }

        return $count;
    }

    public function syncExpiredMembers(?int $parentId = null): int
    {
        if (! Schema::hasTable('biometric_devices')) {
            return 0;
        }

        $deviceQuery = BiometricDevice::where('is_active', true)
            ->where('auto_sync_enabled', true);

        if ($parentId !== null) {
            $deviceQuery->where('parent_id', $parentId);
        }

        $queued = 0;
        foreach ($deviceQuery->get() as $device) {
            $memberQuery = TraineeDetail::with('userDetail')
                ->where('parent_id', $device->parent_id);

            if (! empty($device->outlet_id)) {
                $memberQuery->where(function ($q) use ($device) {
                    $q->where('outlet_id', $device->outlet_id)->orWhereNull('outlet_id');
                });
            }

            foreach ($memberQuery->get() as $detail) {
                $shouldAllow = $detail->isBiometricAccessAllowed((int) $device->grace_days);
                $expectedStatus = $shouldAllow ? 'active' : 'blocked';

                if ($detail->biometric_access_status !== $expectedStatus) {
                    if ($this->syncMemberToDevice($detail, $device, true)) {
                        $queued++;
                    }
                }
            }
        }

        return $queued;
    }

    public function syncStaffAcrossTenantDevices(TrainerDetail $detail): int
    {
        if (! Schema::hasTable('biometric_devices')) {
            return 0;
        }

        $devices = BiometricDevice::where('parent_id', $detail->parent_id)
            ->where('is_active', true)
            ->where('sync_staff_enabled', true)
            ->get();

        $queued = 0;
        foreach ($devices as $device) {
            if (! empty($device->outlet_id) && ! empty($detail->outlet_id) && (string) $device->outlet_id !== (string) $detail->outlet_id) {
                continue;
            }
            if ($this->syncStaffToDevice($detail, $device)) {
                $queued++;
            }
        }

        return $queued;
    }

    public function syncStaffToDevice(TrainerDetail $detail, BiometricDevice $device): ?BiometricCommand
    {
        $pin = $this->sanitizePin($detail->resolvedBiometricPin());
        if ($pin === '') {
            return null;
        }

        $isActive = (int) $detail->status !== 0 && (optional($detail->userDetail)->is_active === null || (int) optional($detail->userDetail)->is_active === 1);
        $staffName = $this->sanitizeName(optional($detail->userDetail)->name ?? ('Coach ' . $pin));

        if ($isActive) {
            $commandType = 'enable_staff';
            $payload = sprintf(
                "DATA UPDATE USERINFO PIN=%s\tName=%s\tPri=0\tPasswd=\tCard=\tGrp=%d\tTZ=0000000100000000",
                $pin,
                $staffName,
                (int) ($device->staff_group ?: $device->active_group)
            );
        } else {
            $commandType = 'block_staff';
            $payload = sprintf(
                "DATA UPDATE USERINFO PIN=%s\tName=%s\tPri=0\tPasswd=\tCard=\tGrp=%d\tTZ=0000000000000000",
                $pin,
                $staffName,
                (int) $device->blocked_group
            );
        }

        BiometricCommand::where('device_id', $device->id)
            ->where('user_id', $detail->user_id)
            ->whereIn('command_type', ['enable_staff', 'block_staff'])
            ->where('status', 'pending')
            ->delete();

        return BiometricCommand::create([
            'parent_id' => $device->parent_id,
            'device_id' => $device->id,
            'user_id' => $detail->user_id,
            'command_type' => $commandType,
            'command_payload' => $payload,
            'status' => 'pending',
        ]);
    }

    public function syncAllStaffForDevice(BiometricDevice $device): int
    {
        $query = TrainerDetail::with('userDetail')
            ->where('parent_id', $device->parent_id);

        if (! empty($device->outlet_id)) {
            $query->where(function ($q) use ($device) {
                $q->where('outlet_id', $device->outlet_id)->orWhereNull('outlet_id');
            });
        }

        $count = 0;
        foreach ($query->get() as $detail) {
            if ($this->syncStaffToDevice($detail, $device)) {
                $count++;
            }
        }

        return $count;
    }

    public function queueBiometricEnrolment(TraineeDetail $detail, string $mode, ?int $deviceId = null): int
    {
        if (! Schema::hasTable('biometric_devices') || ! in_array($mode, ['fingerprint', 'face', 'both'], true)) {
            return 0;
        }

        $pin = $this->sanitizePin($detail->resolvedBiometricPin());
        if ($pin === '') {
            return 0;
        }

        $query = BiometricDevice::where('parent_id', $detail->parent_id)->where('is_active', true);
        if ($deviceId) {
            $query->where('id', $deviceId);
        } elseif (! empty($detail->outlet_id)) {
            $query->where(function ($q) use ($detail) {
                $q->where('outlet_id', $detail->outlet_id)->orWhereNull('outlet_id');
            });
        }

        $devices = $query->get();
        $queued = 0;

        foreach ($devices as $device) {
            // Ensure user exists on device first
            $this->syncMemberToDevice($detail, $device, true);

            if ($mode === 'fingerprint' || $mode === 'both') {
                BiometricCommand::create([
                    'parent_id' => $device->parent_id,
                    'device_id' => $device->id,
                    'user_id' => $detail->user_id,
                    'command_type' => 'enroll_fp',
                    'command_payload' => sprintf("ENROLL_FP PIN=%s\tFID=0\tRETRY=3\tOVERWRITE=1", $pin),
                    'status' => 'pending',
                ]);
                $queued++;
            }

            if ($mode === 'face' || $mode === 'both') {
                BiometricCommand::create([
                    'parent_id' => $device->parent_id,
                    'device_id' => $device->id,
                    'user_id' => $detail->user_id,
                    'command_type' => 'enroll_face',
                    'command_payload' => sprintf("ENROLL_BIO TYPE=9\tPIN=%s\tNO=0\tINDEX=0\tRETRY=3\tOVERWRITE=1", $pin),
                    'status' => 'pending',
                ]);
                $queued++;
            }
        }

        return $queued;
    }

    public function queueDoorUnlock(BiometricDevice $device, ?int $requestedByUserId = null): BiometricCommand
    {
        return BiometricCommand::create([
            'parent_id' => $device->parent_id,
            'device_id' => $device->id,
            'user_id' => $requestedByUserId,
            'command_type' => 'unlock_door',
            'command_payload' => 'AC_UNLOCK',
            'status' => 'pending',
        ]);
    }

    public function ingestAttendanceLines(BiometricDevice $device, string $rawBody): int
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawBody));
        $processed = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = preg_split('/\t+/', $line);
            if (count($parts) < 2) {
                continue;
            }

            $pin = $this->sanitizePin($parts[0]);
            $timestampRaw = trim($parts[1]);
            $verifyCode = isset($parts[3]) ? (int) $parts[3] : 1;

            try {
                $punchedAt = Carbon::parse($timestampRaw);
            } catch (\Throwable $e) {
                $punchedAt = now();
            }

            $detail = TraineeDetail::where('parent_id', $device->parent_id)
                ->where(function ($q) use ($pin) {
                    $q->where('biometric_pin', $pin)
                        ->orWhere('trainee_id', $pin)
                        ->orWhere('user_id', is_numeric($pin) ? (int) $pin : -1);
                })
                ->first();

            $accessStatus = 'unmatched_pin';
            $userId = null;

            if ($detail) {
                $userId = $detail->user_id;
                $allowed = $detail->isBiometricAccessAllowed((int) $device->grace_days);
                $accessStatus = $allowed ? 'granted' : 'expired_warning';

                // Record or update Bengrid Attendance for the day
                $dateStr = $punchedAt->format('Y-m-d');
                $timeStr = $punchedAt->format('H:i:s');

                $existing = Attendance::where('parent_id', $device->parent_id)
                    ->where('user_id', $detail->user_id)
                    ->where('date', $dateStr)
                    ->first();

                if (! $existing) {
                    Attendance::create([
                        'user_id' => $detail->user_id,
                        'date' => $dateStr,
                        'checked_in_time' => $timeStr,
                        'parent_id' => $device->parent_id,
                        'notes' => 'eSSL Biometric (' . $device->name . ')',
                    ]);
                } else {
                    $existing->checked_out_time = $timeStr;
                    $existing->save();
                }

                // If an expired member somehow punched in, immediately queue a block command & alert owner
                if (! $allowed) {
                    if ($device->auto_sync_enabled) {
                        $this->syncMemberToDevice($detail, $device, true);
                    }
                    if ($device->notify_on_expired_scan) {
                        $this->dispatchExpiredScanAlert($device, $detail, $pin);
                    }
                }
            } else {
                // Check if PIN belongs to a Coach / Staff member
                $staff = TrainerDetail::with('userDetail')
                    ->where('parent_id', $device->parent_id)
                    ->get()
                    ->first(fn (TrainerDetail $t) => $this->sanitizePin($t->resolvedBiometricPin()) === $pin || (string) $t->trainer_id === $pin);

                if ($staff) {
                    $userId = $staff->user_id;
                    $accessStatus = 'staff_granted';

                    $dateStr = $punchedAt->format('Y-m-d');
                    $timeStr = $punchedAt->format('H:i:s');
                    $existing = Attendance::where('parent_id', $device->parent_id)
                        ->where('user_id', $staff->user_id)
                        ->where('date', $dateStr)
                        ->first();

                    if (! $existing) {
                        Attendance::create([
                            'user_id' => $staff->user_id,
                            'date' => $dateStr,
                            'checked_in_time' => $timeStr,
                            'parent_id' => $device->parent_id,
                            'notes' => 'eSSL Coach Check-In (' . $device->name . ')',
                        ]);
                    } else {
                        $existing->checked_out_time = $timeStr;
                        $existing->save();
                    }
                }
            }

            BiometricLog::create([
                'parent_id' => $device->parent_id,
                'device_id' => $device->id,
                'user_id' => $userId,
                'biometric_pin' => $pin,
                'punched_at' => $punchedAt,
                'verify_mode' => $this->mapVerifyMode($verifyCode),
                'access_status' => $accessStatus,
                'raw_line' => $line,
            ]);

            $processed++;
        }

        return $processed;
    }

    private function dispatchExpiredScanAlert(BiometricDevice $device, TraineeDetail $detail, string $pin): void
    {
        $member = $detail->userDetail;
        $memberName = $member?->name ?? ('Member #' . $pin);
        $rawPhone = preg_replace('/\D+/', '', (string) ($member?->phone_number ?? ''));
        $waText = rawurlencode("Hi {$memberName}, your gym membership appears expired at {$device->name}. Please renew at the front desk to restore instant door access!");
        $waUrl = $rawPhone !== '' ? "https://wa.me/{$rawPhone}?text={$waText}" : null;

        if (Schema::hasTable('app_notifications')) {
            AppNotification::create([
                'parent_id' => $device->parent_id,
                'user_id' => $device->parent_id,
                'title' => __('Expired Member Door Scan'),
                'body' => __(':member (PIN :pin) scanned at :door with an expired or blocked membership.', [
                    'member' => $memberName,
                    'pin' => $pin,
                    'door' => $device->name,
                ]),
                'category' => 'biometric_alert',
                'data' => [
                    'device_id' => $device->id,
                    'member_user_id' => $detail->user_id,
                    'biometric_pin' => $pin,
                    'whatsapp_url' => $waUrl,
                ],
            ]);
        }
    }

    private function mapVerifyMode(int $code): string
    {
        return match ($code) {
            1 => 'fingerprint',
            3 => 'password',
            4 => 'card',
            15 => 'face',
            default => 'biometric',
        };
    }

    private function sanitizePin(string $pin): string
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '', trim($pin)) ?? '';
    }

    private function sanitizeName(string $name): string
    {
        $clean = preg_replace('/[\t\r\n]+/', ' ', trim($name)) ?? 'Member';

        return mb_substr($clean, 0, 24);
    }
}
