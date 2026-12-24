@extends('layouts.app')
@section('page-title')
    {{ __('Help & Demo Center') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Help & Demo Center') }}</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-12">
        <div class="card mb-0">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h4 class="mb-1"><i class="ti ti-book text-primary me-2"></i>{{ __('Bengrid Step-by-Step Demo & Operations Guide') }}</h4>
                    <p class="text-muted mb-0">
                        {{ __('Clean, module-by-module walkthroughs showing every operation — click any module to watch the live demo or follow the exact steps.') }}
                    </p>
                </div>
                <div style="min-width: 240px; flex: 0 1 320px;">
                    <input type="search" id="helpSearchInput" class="form-control" placeholder="{{ __('Search a module or feature...') }}">
                </div>
            </div>
            <div class="card-footer pt-0 border-top-0 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary help-cat-btn active" data-cat="all">{{ __('All 12 Modules') }}</button>
                @foreach ($categories as $cat)
                    <button type="button" class="btn btn-sm btn-outline-secondary help-cat-btn" data-cat="{{ $cat }}">{{ __($cat) }}</button>
                @endforeach
            </div>
        </div>
    </div>

    @foreach ($modules as $mod)
        <div class="col-md-6 col-xl-4 help-module-col"
            data-cat="{{ $mod['category'] }}"
            data-search="{{ strtolower($mod['title'] . ' ' . $mod['summary'] . ' ' . implode(' ', $mod['steps'])) }}">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column justify-content-between gap-3">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="badge bg-light-primary text-primary">
                                {{ __('Module') }} {{ str_pad($mod['number'], 2, '0', STR_PAD_LEFT) }} &middot; {{ __($mod['category']) }}
                            </span>
                            <span class="small text-muted d-inline-flex align-items-center gap-1">
                                <i class="ti ti-clock"></i>{{ $mod['duration'] }}
                            </span>
                        </div>
                        <h5 class="mb-2">{{ __($mod['title']) }}</h5>
                        <p class="text-muted small mb-3">{{ __($mod['summary']) }}</p>

                        <ol class="small text-muted ps-3 mb-0" style="line-height:1.65;">
                            @foreach ($mod['steps'] as $step)
                                <li class="mb-1">{{ __($step) }}</li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        @if ($mod['has_video'])
                            <button type="button" class="btn btn-sm btn-primary flex-grow-1"
                                onclick="openDemoVideoModal(@js($mod['title']), @js($mod['video_url']))">
                                <i class="ti ti-player-play me-1"></i>{{ __('Watch Demo') }}
                            </button>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1"
                                data-bs-toggle="modal" data-bs-target="#guideDetailModal{{ $mod['number'] }}">
                                <i class="ti ti-list-check me-1"></i>{{ __('Step Guide') }}
                            </button>
                        @endif

                        @if (!empty($mod['route_name']) && Route::has($mod['route_name']))
                            <a href="{{ route($mod['route_name']) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-external-link me-1"></i>{{ __('Open') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Step Guide Modal (fallback when MP4 clip has not been recorded yet) --}}
        <div class="modal fade" id="guideDetailModal{{ $mod['number'] }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Module') }} {{ str_pad($mod['number'], 2, '0', STR_PAD_LEFT) }}: {{ __($mod['title']) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">{{ __($mod['summary']) }}</p>
                        <ol class="ps-3 mb-0" style="line-height:1.8;">
                            @foreach ($mod['steps'] as $step)
                                <li class="mb-2">{{ __($step) }}</li>
                            @endforeach
                        </ol>
                    </div>
                    <div class="modal-footer">
                        @if (!empty($mod['route_name']) && Route::has($mod['route_name']))
                            <a href="{{ route($mod['route_name']) }}" class="btn btn-primary btn-sm">
                                <i class="ti ti-external-link me-1"></i>{{ __('Go to Module') }}
                            </a>
                        @endif
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Shared Video Demo Modal --}}
<div class="modal fade" id="demoVideoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="demoVideoTitle">{{ __('Module Demo') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-black">
                <video id="demoVideoPlayer" controls playsinline style="width:100%;max-height:75vh;display:block;"></video>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script-page')
<script>
function openDemoVideoModal(title, url) {
    var titleEl = document.getElementById('demoVideoTitle');
    var player = document.getElementById('demoVideoPlayer');
    if (titleEl) titleEl.textContent = title;
    if (player) {
        player.src = url;
        player.play().catch(function () {});
    }
    var modalEl = document.getElementById('demoVideoModal');
    if (modalEl && window.bootstrap) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('demoVideoModal');
    modalEl?.addEventListener('hidden.bs.modal', function () {
        var player = document.getElementById('demoVideoPlayer');
        if (player) { player.pause(); player.src = ''; }
    });

    var activeCat = 'all';
    var searchInput = document.getElementById('helpSearchInput');
    var cols = document.querySelectorAll('.help-module-col');

    function filterCards() {
        var q = (searchInput?.value || '').trim().toLowerCase();
        cols.forEach(function (col) {
            var catOk = activeCat === 'all' || col.getAttribute('data-cat') === activeCat;
            var textOk = q === '' || (col.getAttribute('data-search') || '').indexOf(q) !== -1;
            col.style.display = (catOk && textOk) ? '' : 'none';
        });
    }

    document.querySelectorAll('.help-cat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeCat = btn.getAttribute('data-cat') || 'all';
            document.querySelectorAll('.help-cat-btn').forEach(function (b) {
                var isAct = b === btn;
                b.classList.toggle('btn-primary', isAct);
                b.classList.toggle('btn-outline-secondary', !isAct);
            });
            filterCards();
        });
    });

    searchInput?.addEventListener('input', filterCards);
});
</script>
@endpush
