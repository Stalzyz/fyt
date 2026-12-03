<?php
namespace App\AutomationCentre;
class WebhookSecurity {
    public function validMetaSignature(string $rawBody, ?string $header, ?string $appSecret): bool {
        if(!$header || !$appSecret || !str_starts_with($header,'sha256=')) return false;
        return hash_equals('sha256='.hash_hmac('sha256',$rawBody,$appSecret),$header);
    }
    public function validMetaVerifyToken(?string $token, ?string $stored): bool { return $token!==null && $stored!==null && hash_equals($stored,$token); }
    public function eventId(string $provider, array $payload): string { return $provider.':'.hash('sha256',json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)); }
}
