@props([
    'label',
    'value',
    'meta' => null,
    'icon' => 'ti-chart-bar',
    'tone' => 'primary',
])

<div {{ $attributes->merge(['class' => 'gm-stat-card']) }}>
    <div class="gm-stat-card__top">
        <span class="gm-stat-card__label">{{ $label }}</span>
        <span class="gm-stat-card__icon gm-stat-card__icon--{{ $tone }}" aria-hidden="true">
            <i class="ti {{ $icon }} f-18"></i>
        </span>
    </div>
    <div class="gm-stat-card__value">{{ $value }}</div>
    @if ($meta)
        <div class="gm-stat-card__meta">{{ $meta }}</div>
    @endif
</div>
