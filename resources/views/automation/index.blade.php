@extends('layouts.app')
@section('page-title', __('Automation Centre'))
@section('content')
<div class="container-fluid">
    <div class="row g-3 mb-3">
        @foreach(['Total Workflows'=>$stats['total'],'Active'=>$stats['active'],'Paused'=>$stats['paused'],'Executions'=>$stats['executions'],'Sent'=>$stats['sent'],'Failed'=>$stats['failed']] as $label=>$value)
            <div class="col-6 col-md-2"><div class="card h-100"><div class="card-body"><div class="text-muted small">{{ __($label) }}</div><h4 class="mb-0">{{ $value }}</h4></div></div></div>
        @endforeach
    </div>
    <div class="d-flex gap-2 mb-3">
        <a class="btn btn-primary" href="#!" data-bs-toggle="modal" data-bs-target="#workflowHelp">{{ __('Create workflow') }}</a>
        <a class="btn btn-outline-primary" href="{{ route('communication.whatsapp.templates') }}">{{ __('WhatsApp templates') }}</a>
        <a class="btn btn-outline-primary" href="{{ route('communication.email.templates') }}">{{ __('Email templates') }}</a>
        <a class="btn btn-outline-secondary" href="{{ route('communication.logs') }}">{{ __('Logs') }}</a>
    </div>
    <div class="card"><div class="card-header">{{ __('Workflows') }}</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Trigger/Channel') }}</th><th>{{ __('Status') }}</th><th>{{ __('Executions') }}</th><th>{{ __('Last executed') }}</th></tr></thead><tbody>
    @forelse($workflows as $w)<tr><td>{{ $w->name }}<div class="small text-muted">{{ $w->description }}</div></td><td>{{ $w->channel }}</td><td><span class="badge">{{ $w->status }}</span></td><td>{{ $w->total_executions }} / {{ $w->successful_executions }} / {{ $w->failed_executions }}</td><td>{{ optional($w->last_executed_at)->toDateTimeString() }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">{{ __('No workflows yet.') }}</td></tr>@endforelse
    </tbody></table></div></div>
    <div class="mt-3">{{ $workflows->links() }}</div>
    <div class="modal fade" id="workflowHelp" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>{{ __('Create automation') }}</h5></div><div class="modal-body"><p>{{ __('Use the documented POST /app/automation endpoint. Only real mygym triggers are accepted.') }}</p><code>GET /app/automation/events</code></div></div></div></div>
</div>
@endsection
