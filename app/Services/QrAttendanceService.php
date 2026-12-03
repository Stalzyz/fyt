<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrAttendanceService
{
    public const PREFIX = 'MYGYM1';
    public const KIND = 'admission';

    public function organizationIdFor(User $user): int
    {
        if (in_array($user->type, ['owner', 'super admin'], true)) {
            return (int) $user->id;
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    public function roleFor(User $user): string
    {
        if ($user->type === 'trainee') {
            return 'member';
        }
        if ($user->type === 'trainer') {
            return 'coach';
        }
        return 'staff';
    }

    public function tokenFor(User $user): string
    {
        $payload = [
            'v' => 1,
            'app' => 'mygym',
            'kind' => self::KIND,
            'organization_id' => $this->organizationIdFor($user),
            'user_id' => (int) $user->id,
            'role' => $this->roleFor($user),
            'iat' => time(),
            'nonce' => Str::random(24),
        ];

        $body = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha256', $body, $this->signingKey());

        return self::PREFIX.'.'.$body.'.'.$signature;
    }

    public function verifyToken(string $token, int $scannerOrganizationId, ?User $scanner = null): ?User
    {
        $token = trim($token);
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            return null;
        }

        [, $body, $signature] = $parts;
        $expected = hash_hmac('sha256', $body, $this->signingKey());
        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($body), true);
        if (! is_array($payload)) return null;
        if (($payload['app'] ?? null) !== 'mygym') return null;
        if (($payload['kind'] ?? null) !== self::KIND) return null;
        if ((int) ($payload['v'] ?? 0) !== 1) return null;

        $userId = (int) ($payload['user_id'] ?? 0);
        $organizationId = (int) ($payload['organization_id'] ?? 0);
        if ($userId <= 0 || $organizationId <= 0) return null;

        $user = User::find($userId);
        if (! $user) return null;
        if ((int) ($user->is_active ?? 1) !== 1) return null;
        if ($this->organizationIdFor($user) !== $organizationId) return null;
        if (($payload['role'] ?? null) !== $this->roleFor($user)) return null;
        if (! $this->canScan($scanner, $user, $scannerOrganizationId)) return null;

        return $user;
    }

    public function canScan(?User $scanner, User $subject, int $scannerOrganizationId): bool
    {
        if (! $scanner) return false;
        if ((int) ($scanner->is_active ?? 1) !== 1) return false;
        if ($scanner->type === 'super admin') return true;

        $subjectOrganizationId = $this->organizationIdFor($subject);
        return $scannerOrganizationId === $subjectOrganizationId
            && $scannerOrganizationId === $this->organizationIdFor($scanner);
    }

    public function qrSvg(User $user, int $size = 320, int $margin = 2): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd()
        ));

        return $writer->writeString($this->tokenFor($user));
    }

    public function createAdmission(User $scanner, User $subject): array
    {
        $organizationId = $this->organizationIdFor($subject);
        if (! $this->canScan($scanner, $subject, $this->organizationIdFor($scanner))) {
            return ['success' => false, 'message' => __('Permission denied.')];
        }

        $now = Carbon::now();
        $date = $now->toDateString();
        $time = $now->format('H:i:s');

        return DB::transaction(function () use ($scanner, $subject, $organizationId, $date, $time) {
            $existing = Attendance::where('user_id', $subject->id)
                ->whereDate('date', $date)
                ->whereNotNull('checked_in_time')
                ->whereNull('checked_out_time')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return ['success' => true, 'already_admitted' => true, 'message' => __('Already admitted today.'), 'attendance' => $existing];
            }

            $attendance = Attendance::create([
                'user_id' => $subject->id,
                'date' => $date,
                'checked_in_time' => $time,
                'checked_out_time' => null,
                'parent_id' => $organizationId,
                'notes' => __('QR admission scan').' by '.$scanner->name.' ('.$scanner->id.')',
            ]);

            return ['success' => true, 'already_admitted' => false, 'message' => __('Admission recorded.'), 'attendance' => $attendance];
        });
    }

    protected function signingKey(): string
    {
        return (string) config('app.key');
    }

    protected function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) $value .= str_repeat('=', 4 - $remainder);
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
