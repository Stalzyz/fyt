@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'badgeTone' => 'primary',
])

<div {{ $attributes->merge(['class' => 'gm-page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4']) }}>
    <div>
        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
            <h2 class="mb-0">{{ $title }}</h2>
            @if ($badge)
                <span class="gm-badge gm-badge--{{ $badgeTone }}">{{ $badge }}</span>
            @endif
        </div>
        @if ($subtitle)
            <p class="text-muted mb-0">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions) && trim($actions) !== '')
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
