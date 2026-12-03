<?php
namespace App\AutomationCentre;
class ProviderRateLimitBackoff { public function backoffSeconds(int $attempt): int { return min(3600, 60 * (2 ** max(0,$attempt-1))); } public function isRateLimit(int $status): bool { return $status===429; } }
