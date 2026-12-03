<?php

namespace App\Console\Commands;

use App\Jobs\SyncWhatsAppTemplates;
use App\Models\WhatsAppAccount;
use Illuminate\Console\Command;

class SyncWhatsAppTemplatesCommand extends Command
{
    protected $signature = 'automation:sync-whatsapp-templates {organization_id?}';
    protected $description = 'Synchronise approved Meta WhatsApp templates for connected organisations';

    public function handle(): int
    {
        $query = WhatsAppAccount::where('connection_status','connected');
        if ($id = $this->argument('organization_id')) $query->where('organization_id', $id);
        $query->chunkById(50, function ($accounts) { foreach ($accounts as $account) SyncWhatsAppTemplates::dispatch($account->id); });
        $this->info('Template synchronisation jobs queued.');
        return self::SUCCESS;
    }
}
