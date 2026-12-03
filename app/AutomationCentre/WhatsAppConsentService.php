<?php
namespace App\AutomationCentre;
use App\Models\CommunicationConsent;
class WhatsAppConsentService { public function canSend(int $organizationId,string $recipient,string $category='transactional'): bool { return CommunicationConsent::forOrganization($organizationId)->where('channel','whatsapp')->where('recipient',$recipient)->where('category',$category)->where('consented',true)->whereNull('revoked_at')->exists(); } }
