<?php
namespace App\AutomationCentre;
use App\Models\CommunicationSuppression; use App\Models\EmailSuppression;
class EmailSuppressionService { public function isSuppressed(int $organizationId,string $recipient,string $category='all'): bool { $recipient=strtolower($recipient); return EmailSuppression::forOrganization($organizationId)->where('email',$recipient)->exists() || CommunicationSuppression::forOrganization($organizationId)->where('channel','email')->where('recipient',$recipient)->whereIn('category',[$category,'all'])->exists(); } }
