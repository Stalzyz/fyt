<?php
namespace App\Observers;
use App\Models\InvoicePayment; use App\Models\Invoice; use App\Observers\Concerns\DispatchesAutomation;
class InvoicePaymentObserver { use DispatchesAutomation; public function created(InvoicePayment $p): void { $invoice=Invoice::find($p->invoice_id); $org=(int)($p->parent_id ?: $invoice?->parent_id ?: 1); $this->dispatchAutomation('payment_received',$org,$p->toArray(),$invoice?->user_id,null,'invoice-payment-'.$p->id); } }
