<?php
namespace App\AutomationCentre;
use Illuminate\Support\Facades\Crypt;
class CredentialVault {
    public function encrypt(string $value): string { return Crypt::encryptString($value); }
    public function decrypt(string $value): string { return Crypt::decryptString($value); }
    public function mask(string $value): string { return strlen($value)<=4 ? '****' : str_repeat('*', max(0,strlen($value)-4)).substr($value,-4); }
}
