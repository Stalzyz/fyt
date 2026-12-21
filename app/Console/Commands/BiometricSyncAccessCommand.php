<?php

namespace App\Console\Commands;

use App\Services\Biometric\EsslAdmsService;
use Illuminate\Console\Command;

class BiometricSyncAccessCommand extends Command
{
    protected $signature = 'biometric:sync-access {--tenant= : Optional parent_id to limit sync}';

    protected $description = 'Auto-block expired gym members and restore renewed members on connected eSSL ADMS biometric doors';

    public function handle(EsslAdmsService $adms): int
    {
        $tenant = $this->option('tenant');
        $parentId = $tenant !== null && $tenant !== '' ? (int) $tenant : null;

        $queued = $adms->syncExpiredMembers($parentId);

        $this->info("Biometric access sync complete. Queued {$queued} ADMS commands.");

        return self::SUCCESS;
    }
}
