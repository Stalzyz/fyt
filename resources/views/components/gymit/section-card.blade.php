@props([
    'title' => null,
    'subtitle' => null,
    'bodyClass' => '',
])

<div {{ $attributes->merge(['class' => 'card mb-3']) }}>
    @if ($title || (isset($actions) && trim($actions) !== ''))
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                @if ($title)
                    <h5 class="mb-0">{{ $title }}</h5>
                @endif
                @if ($subtitle)
                    <p class="text-muted small mb-0">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($actions) && trim($actions) !== '')
                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif
    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>
</div>
