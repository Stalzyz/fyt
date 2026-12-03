<?php
namespace App\Observers;
use App\Models\Invoice; use App\Observers\Concerns\DispatchesAutomation;
class InvoiceObserver { use DispatchesAutomation; public function created(Invoice $i): void { $org=(int)($i->parent_id ?: $i->user_id ?: 1); $this->dispatchAutomation('invoice_generated',$org,$i->toArray(),$i->user_id,null,'invoice-'.$i->id); } }
