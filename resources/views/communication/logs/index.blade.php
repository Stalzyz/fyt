@extends('layouts.app')
@section('page-title', __('Communication Logs'))
@section('content')
<div class="container-fluid"><div class="card"><div class="card-header">{{ __('Unified Email + WhatsApp logs') }}</div><div class="table-responsive"><table class="table"><thead><tr><th>{{ __('Channel') }}</th><th>{{ __('Recipient') }}</th><th>{{ __('Provider ID') }}</th><th>{{ __('Status') }}</th><th>{{ __('Error') }}</th><th>{{ __('Occurred') }}</th></tr></thead><tbody>@forelse($logs as $l)<tr><td>{{ $l->channel }}</td><td>{{ $l->recipient }}</td><td>{{ $l->provider_message_id }}</td><td>{{ $l->status }}</td><td>{{ $l->error }}</td><td>{{ optional($l->occurred_at)->toDateTimeString() }}</td></tr>@empty<tr><td colspan="6" class="text-center">{{ __('No communication logs.') }}</td></tr>@endforelse</tbody></table></div></div><div class="mt-3">{{ $logs->links() }}</div></div>
@endsection
