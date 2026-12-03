<?php
namespace App\AutomationCentre;
class AutomationQueueFactory { public function queueFor(int $organizationId): string { return 'automation-tenant-'.$organizationId; } }
