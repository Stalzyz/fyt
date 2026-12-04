<x-gymit.next-actions />

@if ($importFailures = session('import_failures'))
    <div class="alert alert-warning mb-4" style="background: var(--gm-warning-soft); border: 1px solid var(--gm-warning-border); color: var(--gm-warning);">
        <strong>{{ __('CSV Import Skipped Rows:') }}</strong>
        <ul class="mb-0 mt-1 small">
            @foreach ($importFailures as $msg)
                <li>{{ $msg }}</li>
            @endforeach
        </ul>
    </div>
@endif

@yield('content')
