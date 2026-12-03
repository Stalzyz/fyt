<?php

namespace App\Observers\Concerns;

use App\Services\Automation\AutomationEngine;

trait DispatchesAutomation
{
    protected function dispatchAutomation(string $event, int $organizationId, array $payload, ?int $recipientId = null, ?int $outletId = null, ?string $eventId = null): void
    {
        app(AutomationEngine::class)->recordEvent($organizationId, $event, $payload, $recipientId, $outletId, $eventId);
    }

    protected function organizationFor(?int $ownerId, ?int $parentId, ?int $recipientId = null): int
    {
        return (int) ($ownerId ?: $parentId ?: $recipientId ?: 1);
    }
}
