<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAccount;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WhatsAppSettingsController extends Controller
{
    public function __construct(protected MetaWhatsAppService $meta) {}

    protected function organizationId(): int
    {
        return function_exists('parentId') ? (int) parentId() : (int) \Auth::user()->id;
    }

    public function index(Request $request)
    {
        Gate::authorize('manage whatsapp');
        $organizationId = $this->organizationId();
        $accounts = WhatsAppAccount::forOrganization($organizationId)->latest()->get()->map(fn ($a) => $this->publicAccount($a));
        return view('communication.whatsapp.settings', compact('accounts'));
    }

    public function store(Request $request)
    {
        Gate::authorize('manage whatsapp');
        $organizationId = $this->organizationId(); // never trust browser organisation_id
        $data = $request->validate([
            'waba_id' => ['required','string','max:255'],
            'phone_number_id' => ['required','string','max:255'],
            'business_phone_number' => ['nullable','string','max:50'],
            'app_id' => ['nullable','string','max:255'],
            'graph_api_version' => ['nullable','string','max:20'],
            'webhook_verify_token' => ['nullable','string','max:255'],
            'access_token' => ['nullable','string'], // write-only; never returned
            'app_secret' => ['nullable','string'], // write-only; never returned
            'outlet_id' => ['nullable','integer'],
        ]);

        $account = WhatsAppAccount::updateOrCreate(
            ['organization_id'=>$organizationId, 'waba_id'=>$data['waba_id'], 'phone_number_id'=>$data['phone_number_id']],
            [
                'organization_id'=>$organizationId,
                'outlet_id'=>$data['outlet_id'] ?? null,
                'waba_id'=>$data['waba_id'],
                'phone_number_id'=>$data['phone_number_id'],
                'business_phone_number'=>$data['business_phone_number'] ?? null,
                'app_id'=>$data['app_id'] ?? null,
                'graph_api_version'=>$data['graph_api_version'] ?? 'v20.0',
                'webhook_verify_token'=>$data['webhook_verify_token'] ?? null,
                'connection_status'=>'incomplete',
            ]
        );

        if (! empty($data['access_token'])) $this->meta->storeCredential($account, $data['access_token'], 'access_token');
        if (! empty($data['app_secret'])) $this->meta->storeCredential($account, $data['app_secret'], 'app_secret');

        return response()->json(['success'=>true, 'account'=>$this->publicAccount($account->fresh())]);
    }

    public function verify(WhatsAppAccount $account)
    {
        Gate::authorize('manage whatsapp');
        $this->assertOwnership($account);
        $data = $this->meta->verifyConnection($account);
        return response()->json(['success'=>true, 'connection_status'=>'connected', 'phone'=>$data]);
    }

    public function sync(WhatsAppAccount $account)
    {
        Gate::authorize('manage whatsapp');
        $this->assertOwnership($account);
        return response()->json($this->meta->syncTemplates($account));
    }

    public function disconnect(WhatsAppAccount $account)
    {
        Gate::authorize('manage whatsapp');
        $this->assertOwnership($account);
        $account->forceFill(['connection_status'=>'disconnected'])->save();
        return response()->json(['success'=>true]);
    }

    protected function assertOwnership(WhatsAppAccount $account): void
    {
        abort_if((int) $account->organization_id !== $this->organizationId(), 403);
    }

    protected function publicAccount(WhatsAppAccount $account): array
    {
        return [
            'id'=>$account->id,'organization_id'=>$account->organization_id,'waba_id'=>$account->waba_id,'phone_number_id'=>$account->phone_number_id,
            'business_phone_number'=>$account->business_phone_number,'business_display_name'=>$account->business_display_name,'app_id'=>$account->app_id,
            'graph_api_version'=>$account->graph_api_version,'connection_status'=>$account->connection_status,'last_verified_at'=>$account->last_verified_at,
            'last_template_synced_at'=>$account->last_template_synced_at,'approved_template_count'=>$account->approved_template_count,
            'rejected_template_count'=>$account->rejected_template_count,'pending_template_count'=>$account->pending_template_count,
            // access_token/app_secret/webhook secrets are never exposed
        ];
    }
}
