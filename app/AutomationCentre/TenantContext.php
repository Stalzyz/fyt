<?php
namespace App\AutomationCentre;
final class TenantContext {
    public function __construct(public int $organizationId, public ?int $outletId=null, public string $timezone='UTC', public string $locale='en', public ?int $userId=null) {}
    public static function current(?int $organizationId=null, ?int $outletId=null): self {
        $user=auth()->user(); $org=$organizationId ?? (function_exists('parentId') ? (int)parentId() : (int)($user->id ?? 1));
        return new self($org, $outletId, (string)(function_exists('getSettingsValByName') ? (getSettingsValByName('timezone') ?: 'UTC') : 'UTC'), (string)($user->lang ?? 'en'), $user->id ?? null);
    }
}
