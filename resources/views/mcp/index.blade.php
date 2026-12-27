@extends('layouts.app')

@section('page-title')
    {{ __('Meta Muse & AI MCP Connectors') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('AI & MCP Connectors') }}</a></li>
    </ul>
@endsection

@section('content')
    @if (session('new_mcp_token'))
        <div class="alert alert-warning border mb-3">
            <div class="fw-bold mb-1">{{ __('Copy Your New MCP Bearer Token Now (Shown Once)') }}</div>
            <div class="input-group mt-2">
                <input type="text" class="form-control font-monospace" id="freshMcpToken" value="{{ session('new_mcp_token') }}" readonly>
                <button type="button" class="btn btn-primary" onclick="copyTextEl('freshMcpToken', this)">
                    <i class="ti ti-copy me-1"></i>{{ __('Copy Token') }}
                </button>
            </div>
        </div>
    @endif

    <div class="row g-3">
        {{-- Left Column: Endpoint + Meta Muse & Muse Code Setup --}}
        <div class="col-12 col-lg-6">
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{ !empty($isSuperAdmin) ? __('Super Admin MCP Endpoint (bg_mcp_admin_*)') : __('Remote MCP Server Endpoint') }}</h5>
                    <span class="badge bg-success">{{ __('Streamable HTTP · Ready') }}</span>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        {{ __('Connect Meta Muse, Muse Code, Claude, or any MCP-compatible AI assistant directly to your isolated Bengrid gym workspace.') }}
                    </p>
                    <div class="input-group mb-3">
                        <input type="text" class="form-control font-monospace" id="mcpEndpointUrl" value="{{ $endpointUrl }}" readonly>
                        <button type="button" class="btn btn-primary" onclick="copyTextEl('mcpEndpointUrl', this)">
                            <i class="ti ti-copy me-1"></i>{{ __('Copy URL') }}
                        </button>
                    </div>

                    <div class="p-3 rounded border mb-3">
                        <div class="fw-semibold small mb-2">{{ __('Option 1: Connect in Meta Muse App (Settings → Connectors or Chat)') }}</div>
                        <p class="small text-muted mb-2">{{ __('Open Meta Muse → Settings → Connectors → Custom MCP Server (Streamable HTTP) and paste:') }}</p>
                        <ul class="small mb-2 ps-3">
                            <li><strong>Server URL:</strong> <code>{{ $endpointUrl }}</code></li>
                            <li><strong>Transport:</strong> <code>Streamable HTTP</code></li>
                            <li><strong>Auth Header:</strong> <code>Authorization: Bearer YOUR_TOKEN</code></li>
                        </ul>
                    </div>

                    <div class="p-3 rounded border">
                        <div class="fw-semibold small mb-2">{{ __('Option 2: Connect in Muse Code CLI (~/.config/muse/settings.json)') }}</div>
<pre class="mb-0 small p-2 rounded" style="background:rgba(0,0,0,0.28); overflow-x:auto;"><code>{
  "schema_version": 1,
  "mcp_servers": {
    "bengrid": {
      "transport": "streamable_http",
      "url": "{{ $endpointUrl }}",
      "headers": {
        "Authorization": "Bearer YOUR_BENGRID_MCP_TOKEN"
      }
    }
  }
}</code></pre>
                    </div>
                </div>
            </div>

            {{-- Issue New Token --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('API Bearer Tokens') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('mcp.connect.store') }}" class="row g-2 mb-3">
                        @csrf
                        <div class="col-8">
                            <input type="text" name="name" class="form-control" placeholder="e.g. Meta Muse Phone" value="Meta Muse" required>
                        </div>
                        <div class="col-4">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ti ti-key me-1"></i>{{ __('Generate') }}
                            </button>
                        </div>
                    </form>

                    @forelse ($tokens as $tok)
                        <div class="d-flex align-items-center justify-content-between p-2 rounded border mb-2">
                            <div>
                                <div class="fw-semibold small">{{ $tok->name }}</div>
                                <div class="small text-muted font-monospace">
                                    {{ $tok->token_prefix }} ·
                                    {{ $tok->last_used_at ? __('Last used ') . $tok->last_used_at->diffForHumans() : __('Never used') }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('mcp.connect.destroy', $tok) }}" onsubmit="return confirm('Revoke this MCP token?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Revoke') }}</button>
                            </form>
                        </div>
                    @empty
                        <div class="small text-muted">{{ __('No tokens yet. Click Generate to create your first Meta Muse Bearer token.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Available MCP Tools --}}
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{ __('Available Gym MCP Tools') }}</h5>
                    <span class="badge bg-primary">{{ count($tools) }} {{ __('Tools') }}</span>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        {{ __('Once connected, you can ask Meta Muse things like "Show today\'s check-ins", "Who has overdue fees?", or "Add Rahul +919843100099 as a personal training lead".') }}
                    </p>
                    @foreach ($tools as $tool)
                        <div class="p-3 rounded border mb-2">
                            <div class="fw-semibold font-monospace small text-warning">{{ $tool['name'] }}</div>
                            <div class="small text-muted mt-1">{{ $tool['description'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
function copyTextEl(id, btn) {
    const el = document.getElementById(id);
    if (!el) return;
    navigator.clipboard.writeText(el.value).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="ti ti-check me-1"></i>Copied';
        setTimeout(() => { btn.innerHTML = orig; }, 1800);
    });
}
</script>
@endpush
