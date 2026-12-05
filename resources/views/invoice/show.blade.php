@extends('layouts.app')
@section('page-title')
    {{ __('Invoice') }} {{ invoicePrefix() . $invoice->invoice_id }}
@endsection
@php
    $settings = settings();
    $invoiceLogoUrl = gymLogoUrl(false) ?: gymLogoUrl(true);
    $companyName = !empty($settings['company_name']) ? $settings['company_name'] : (!empty($settings['app_name']) ? $settings['app_name'] : 'Bengrid');
    $subtotal = (float) $invoice->getInvoiceSubTotalAmount();
    $dueAmount = (float) $invoice->getInvoiceTotalDueAmount();
    $paidAmount = max(0, $subtotal - $dueAmount);
    $statusLabel = \App\Models\Invoice::$status[$invoice->status] ?? ucfirst((string) $invoice->status);
    $statusClass = match ($invoice->status) {
        'paid' => 'gm-inv-badge--paid',
        'partial_paid' => 'gm-inv-badge--partial',
        default => 'gm-inv-badge--unpaid',
    };
@endphp

@push('css-page')
    <style>
        .gm-inv-sheet {
            background: var(--gm-surface, #191F2B);
            border: 1px solid var(--gm-border, #303847);
            border-radius: 14px;
            overflow: hidden;
        }
        .gm-inv-top {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding: 28px 32px;
            border-bottom: 1px solid var(--gm-border, #303847);
            background: linear-gradient(180deg, rgba(57, 230, 0, 0.04) 0%, transparent 100%);
        }
        .gm-inv-logo {
            max-height: 48px;
            max-width: 200px;
            width: auto;
            object-fit: contain;
            display: block;
            margin-bottom: 10px;
        }
        .gm-inv-doc-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--gm-text-muted, #8993A3);
            margin-bottom: 4px;
        }
        .gm-inv-number {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 20px;
            font-weight: 700;
            color: var(--gm-text-primary, #FFFFFF);
            margin: 0;
        }
        .gm-inv-meta {
            text-align: right;
            min-width: 210px;
        }
        .gm-inv-meta-row {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 6px;
        }
        .gm-inv-meta-label {
            color: var(--gm-text-muted, #8993A3);
        }
        .gm-inv-meta-val {
            color: var(--gm-text-primary, #FFFFFF);
            font-weight: 600;
        }
        .gm-inv-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        .gm-inv-badge--paid {
            background: rgba(34, 201, 133, 0.15);
            color: #22C985;
            border: 1px solid rgba(34, 201, 133, 0.35);
        }
        .gm-inv-badge--partial {
            background: rgba(245, 185, 66, 0.15);
            color: #F5B942;
            border: 1px solid rgba(245, 185, 66, 0.35);
        }
        .gm-inv-badge--unpaid {
            background: rgba(240, 100, 100, 0.15);
            color: #F06464;
            border: 1px solid rgba(240, 100, 100, 0.35);
        }
        .gm-inv-body {
            padding: 28px 32px;
        }
        .gm-inv-parties {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }
        .gm-inv-party-card {
            background: var(--gm-surface-elevated, #202735);
            border: 1px solid var(--gm-border, #303847);
            border-radius: 10px;
            padding: 18px 20px;
        }
        .gm-inv-party-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--gm-text-muted, #8993A3);
            margin-bottom: 8px;
        }
        .gm-inv-party-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--gm-text-primary, #FFFFFF);
            margin-bottom: 6px;
        }
        .gm-inv-party-line {
            font-size: 13px;
            color: var(--gm-text-secondary, #B6BECA);
            margin-bottom: 3px;
        }
        .gm-inv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .gm-inv-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--gm-text-muted, #8993A3);
            padding: 12px 14px;
            border-bottom: 2px solid var(--gm-border, #303847);
            text-align: left;
            background: transparent;
        }
        .gm-inv-table td {
            padding: 14px;
            border-bottom: 1px solid var(--gm-border, #303847);
            color: var(--gm-text-primary, #FFFFFF);
            font-size: 13.5px;
            vertical-align: top;
        }
        .gm-inv-table th.is-num,
        .gm-inv-table td.is-num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }
        .gm-inv-summary-wrap {
            display: flex;
            justify-content: flex-end;
        }
        .gm-inv-summary {
            width: 100%;
            max-width: 320px;
            background: var(--gm-surface-elevated, #202735);
            border: 1px solid var(--gm-border, #303847);
            border-radius: 10px;
            padding: 16px 20px;
        }
        .gm-inv-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13.5px;
            color: var(--gm-text-secondary, #B6BECA);
            padding: 5px 0;
        }
        .gm-inv-summary-row--total {
            border-top: 1px solid var(--gm-border, #303847);
            margin-top: 8px;
            padding-top: 12px;
            font-size: 16px;
            font-weight: 700;
            color: var(--gm-text-primary, #FFFFFF);
        }
        .gm-inv-footer {
            padding: 16px 32px;
            border-top: 1px solid var(--gm-border, #303847);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 12px;
            color: var(--gm-text-muted, #8993A3);
        }
        @media (max-width: 767.98px) {
            .gm-inv-parties { grid-template-columns: 1fr; }
            .gm-inv-meta { text-align: left; }
            .gm-inv-meta-row { justify-content: flex-start; }
            .gm-inv-top, .gm-inv-body, .gm-inv-footer { padding: 20px; }
        }

        /* Crisp high-contrast Print / Save-as-PDF Mode */
        @media print {
            @page { size: A4; margin: 14mm; }
            body, body.gymit-app {
                background: #FFFFFF !important;
                color: #0F172A !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .pc-sidebar, .pc-header, .pc-footer, .page-header, .d-print-none, .gm-inv-payments-card {
                display: none !important;
            }
            .pc-container, .pc-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                background: #FFFFFF !important;
            }
            .gm-inv-sheet {
                background: #FFFFFF !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 8px !important;
                box-shadow: none !important;
            }
            .gm-inv-top {
                background: #F8FAFC !important;
                border-bottom: 2px solid #0F172A !important;
                padding: 22px 26px !important;
            }
            .gm-inv-body { padding: 22px 26px !important; }
            .gm-inv-footer {
                background: #F8FAFC !important;
                border-top: 1px solid #E2E8F0 !important;
                color: #475569 !important;
                padding: 14px 26px !important;
            }
            .gm-inv-number, .gm-inv-meta-val, .gm-inv-party-name, .gm-inv-table td, .gm-inv-summary-row--total {
                color: #0F172A !important;
            }
            .gm-inv-doc-label, .gm-inv-meta-label, .gm-inv-party-label, .gm-inv-party-line, .gm-inv-table th, .gm-inv-summary-row {
                color: #334155 !important;
            }
            .gm-inv-party-card, .gm-inv-summary {
                background: #F8FAFC !important;
                border: 1px solid #E2E8F0 !important;
            }
            .gm-inv-table th {
                background: #F1F5F9 !important;
                border-bottom: 1.5px solid #94A3B8 !important;
            }
            .gm-inv-table td {
                border-bottom: 1px solid #E2E8F0 !important;
            }
            .gm-inv-summary-row--total {
                border-top: 1.5px solid #0F172A !important;
            }
            .gm-inv-badge--paid { background: #DCFCE7 !important; color: #166534 !important; border-color: #86EFAC !important; }
            .gm-inv-badge--partial { background: #FEF3C7 !important; color: #92400E !important; border-color: #FCD34D !important; }
            .gm-inv-badge--unpaid { background: #FEE2E2 !important; color: #991B1B !important; border-color: #FCA5A5 !important; }
        }
    </style>
@endpush

@push('script-page')
    <script>
        $(document).on('click', '.print', function(e) {
            e.preventDefault();
            window.print();
        });
    </script>
@endpush

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('invoices.index') }}">{{ __('Invoices') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ invoicePrefix() . $invoice->invoice_id }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{-- Action Toolbar (hidden on print) --}}
            <div class="d-print-none card mb-3">
                <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Invoice') }} {{ invoicePrefix() . $invoice->invoice_id }}</h5>
                        <small class="text-muted">{{ __('Issued') }} {{ dateFormat($invoice->invoice_date) }} &middot; {{ __('Due') }} {{ dateFormat($invoice->invoice_due_date) }}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @can('create invoice payment')
                            @if ($dueAmount > 0)
                                <a href="#" class="btn btn-primary btn-sm customModal"
                                    data-size="md"
                                    data-url="{{ route('invoice.payment.create', $invoice->id) }}"
                                    data-title="{{ __('Add Payment') }}">
                                    <i class="ti ti-credit-card me-1"></i>{{ __('Record Payment') }}
                                </a>
                            @endif
                        @endcan
                        <button type="button" class="btn btn-outline-light btn-sm print">
                            <i class="ti ti-printer me-1"></i>{{ __('Print / Download PDF') }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- Executive Printable Invoice Sheet --}}
            <div id="invoice-print" class="gm-inv-sheet mb-4">
                <div class="gm-inv-top">
                    <div>
                        @if ($invoiceLogoUrl)
                            <img src="{{ $invoiceLogoUrl }}" class="gm-inv-logo" alt="{{ $companyName }}" />
                        @else
                            <h3 class="mb-2 fw-bold">{{ $companyName }}</h3>
                        @endif
                        <div class="gm-inv-doc-label">{{ __('Tax / Membership Invoice') }}</div>
                        <p class="gm-inv-number">{{ invoicePrefix() . $invoice->invoice_id }}</p>
                    </div>
                    <div class="gm-inv-meta">
                        <div class="gm-inv-meta-row">
                            <span class="gm-inv-meta-label">{{ __('Invoice Date') }}:</span>
                            <span class="gm-inv-meta-val">{{ dateFormat($invoice->invoice_date) }}</span>
                        </div>
                        <div class="gm-inv-meta-row">
                            <span class="gm-inv-meta-label">{{ __('Due Date') }}:</span>
                            <span class="gm-inv-meta-val">{{ dateFormat($invoice->invoice_due_date) }}</span>
                        </div>
                        <div class="gm-inv-meta-row mt-2">
                            <span class="gm-inv-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                    </div>
                </div>

                <div class="gm-inv-body">
                    <div class="gm-inv-parties">
                        <div class="gm-inv-party-card">
                            <div class="gm-inv-party-label">{{ __('Billed From') }}</div>
                            <div class="gm-inv-party-name">{{ $companyName }}</div>
                            @if (!empty($settings['company_phone']))
                                <div class="gm-inv-party-line">{{ $settings['company_phone'] }}</div>
                            @endif
                            @if (!empty($settings['company_email']))
                                <div class="gm-inv-party-line">{{ $settings['company_email'] }}</div>
                            @endif
                            @if (!empty($settings['company_address']))
                                <div class="gm-inv-party-line">{{ $settings['company_address'] }}</div>
                            @endif
                        </div>

                        <div class="gm-inv-party-card">
                            <div class="gm-inv-party-label">{{ __('Billed To') }}</div>
                            <div class="gm-inv-party-name">{{ !empty($invoice->users) ? $invoice->users->name : __('Member') }}</div>
                            @if (!empty($invoice->users) && !empty($invoice->users->phone_number))
                                <div class="gm-inv-party-line">{{ $invoice->users->phone_number }}</div>
                            @endif
                            @if (!empty($invoice->users) && !empty($invoice->users->email))
                                <div class="gm-inv-party-line">{{ $invoice->users->email }}</div>
                            @endif
                            @if (!empty($invoice->users) && !empty($invoice->users->traineeDetail) && !empty($invoice->users->traineeDetail->address))
                                <div class="gm-inv-party-line">{{ $invoice->users->traineeDetail->address }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="gm-inv-table">
                            <thead>
                                <tr>
                                    <th style="width: 18%;">{{ __('Type') }}</th>
                                    <th style="width: 24%;">{{ __('Item') }}</th>
                                    <th>{{ __('Description') }}</th>
                                    <th class="is-num" style="width: 16%;">{{ __('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->types as $type)
                                    <tr>
                                        <td>{{ !empty($type->invoicetypes) ? $type->invoicetypes->title : '-' }}</td>
                                        <td class="fw-semibold">{{ $type->title }}</td>
                                        <td class="text-wrap">{{ $type->description ?: '—' }}</td>
                                        <td class="is-num">{{ priceFormat($type->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="gm-inv-summary-wrap">
                        <div class="gm-inv-summary">
                            <div class="gm-inv-summary-row">
                                <span>{{ __('Subtotal') }}</span>
                                <span class="fw-semibold">{{ priceFormat($subtotal) }}</span>
                            </div>
                            <div class="gm-inv-summary-row">
                                <span>{{ __('Amount Paid') }}</span>
                                <span class="fw-semibold">{{ priceFormat($paidAmount) }}</span>
                            </div>
                            <div class="gm-inv-summary-row gm-inv-summary-row--total">
                                <span>{{ __('Balance Due') }}</span>
                                <span>{{ priceFormat($dueAmount) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gm-inv-footer">
                    <span>{{ __('Thank you for training with') }} {{ $companyName }}.</span>
                    <span>{{ __('Generated on') }} {{ now()->format('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment History (screen only) --}}
    <div class="row gm-inv-payments-card d-print-none">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Payment History') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Transaction Id') }}</th>
                                    <th>{{ __('Payment Date') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Notes') }}</th>
                                    <th>{{ __('Receipt') }}</th>
                                    @can('delete invoice payment')
                                        <th class="text-end">{{ __('Action') }}</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($invoice->payments as $payment)
                                    <tr>
                                        <td>{{ $payment->transaction_id }}</td>
                                        <td>{{ dateFormat($payment->payment_date) }}</td>
                                        <td class="fw-semibold">{{ priceFormat($payment->amount) }}</td>
                                        <td>{{ $payment->notes ?: '—' }}</td>
                                        <td>
                                            @if (!empty($payment->receipt))
                                                <a href="{{ asset(Storage::url('upload/receipt')) . '/' . $payment->receipt }}" download="download">
                                                    <i class="ti ti-download"></i>
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        @can('delete invoice payment')
                                            <td class="text-end">
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['invoice.payment.destroy', $invoice->id, $payment->id]]) !!}
                                                    <a class="text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Delete') }}" href="#">
                                                        <i data-feather="trash-2"></i>
                                                    </a>
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No payments recorded yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
