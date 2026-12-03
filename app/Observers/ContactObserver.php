<?php
namespace App\Observers;
use App\Models\Contact; use App\Observers\Concerns\DispatchesAutomation;
class ContactObserver { use DispatchesAutomation; public function created(Contact $c): void { $org=(int)($c->parent_id ?: 1); $this->dispatchAutomation('contact_received',$org,$c->toArray(),null,null,'contact-'.$c->id); } }
