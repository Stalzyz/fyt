@props([
    'icon' => 'ti-inbox',
    'title' => 'Nothing here yet',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'gm-empty-state']) }}>
    <div class="gm-empty-state__icon" aria-hidden="true">
        <i class="ti {{ $icon }} f-22"></i>
    </div>
    <div class="gm-empty-state__title">{{ $title }}</div>
    @if ($description)
        <div class="gm-empty-state__desc">{{ $description }}</div>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
