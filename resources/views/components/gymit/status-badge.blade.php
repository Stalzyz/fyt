@props([
    'status' => 'draft',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    $tone = match (true) {
        in_array($normalized, ['active', 'published', 'approved', 'connected', 'completed', 'sent', 'delivered', 'read', 'paid', 'success', 'converted']) => 'success',
        in_array($normalized, ['pending', 'paused', 'scheduled', 'queued', 'partial', 'partial_paid', 'warning', 'trial_booked', 'draft']) => 'warning',
        in_array($normalized, ['failed', 'error', 'rejected', 'expired', 'overdue', 'unpaid', 'cancelled', 'disconnected']) => 'error',
        in_array($normalized, ['running', 'processing', 'info', 'registered', 'new', 'follow_up', 'email', 'whatsapp', 'email_whatsapp']) => 'info',
        default => 'neutral',
    };
    $display = $label ?? ucwords(str_replace('_', ' ', $normalized ?: 'draft'));
@endphp

<span {{ $attributes->merge(['class' => 'gm-badge' . ($tone !== 'neutral' ? ' gm-badge--' . $tone : '')]) }}>
    {{ $display }}
</span>
