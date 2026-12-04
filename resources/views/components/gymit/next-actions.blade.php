@if ($nextActions = session('next_actions'))
    <div class="card mb-4" style="border-color: var(--gm-primary-border) !important; background: linear-gradient(90deg, var(--gm-primary-soft), var(--gm-surface)) !important;">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="gm-badge gm-badge--primary">{{ __('Next Step') }}</span>
                    <strong class="text-white">{{ $nextActions['title'] ?? '' }}</strong>
                </div>
                @if (!empty($nextActions['subtitle']))
                    <div class="small text-muted">{{ $nextActions['subtitle'] }}</div>
                @endif
            </div>
            @if (!empty($nextActions['links']))
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($nextActions['links'] as $link)
                        @if (!empty($link['modal_url']))
                            <a href="#"
                               class="btn btn-sm {{ !empty($link['primary']) ? 'btn-primary' : 'btn-secondary' }} customModal"
                               data-size="md"
                               data-url="{{ $link['modal_url'] }}"
                               data-title="{{ $link['modal_title'] ?? $link['label'] }}">
                                {{ $link['label'] }}
                            </a>
                        @else
                            <a href="{{ $link['url'] }}"
                               class="btn btn-sm {{ !empty($link['primary']) ? 'btn-primary' : 'btn-secondary' }}">
                                {{ $link['label'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
