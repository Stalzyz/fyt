@props([
    'status' => 'draft',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    $tone = match (true) {
        in_array($normalized, ['active', 'published', 'approved', 'connected', 'completed', 'sent', 'delivered', 'read', 'paid', 'success']) => 'success',
        in_array($normalized, ['pending', 'paused', 'scheduled', 'queued', 'partial', 'warning']) => 'warning',
        in_array($normalized, ['failed', 'error', 'rejected', 'disabled', 'overdue', 'disconnected']) => 'error',
        in_array($normalized, ['running', 'processing', 'info', 'email', 'whatsapp', 'email_whatsapp']) => 'info',
        default => 'neutral',
    };
    $display = $label ?? ucwords(str_replace('_', ' ', $normalized ?: 'draft'));
@endphp

<span {{ $attributes->merge(['class' => 'gm-badge' . ($tone !== 'neutral' ? ' gm-badge--' . $tone : '')]) }}>
    {{ $display }}
</span>
