@props([
    'type' => 'info',
    'message' => null,
])

@php
    $normalized = strtolower(trim((string) $type));
    $bsType = match ($normalized) {
        'success' => 'success',
        'warning' => 'warning',
        'error', 'danger' => 'danger',
        default => 'info',
    };
    $icon = match ($bsType) {
        'success' => 'ti-circle-check',
        'warning' => 'ti-alert-triangle',
        'danger' => 'ti-alert-circle',
        default => 'ti-info-circle',
    };
@endphp

@if ($message || trim($slot) !== '')
    <div {{ $attributes->merge(['class' => "alert alert-{$bsType} d-flex align-items-start gap-2 mb-3", 'role' => 'alert']) }}>
        <i class="ti {{ $icon }} f-18 flex-shrink-0 mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1">
            {{ $message ?: $slot }}
        </div>
    </div>
@endif
