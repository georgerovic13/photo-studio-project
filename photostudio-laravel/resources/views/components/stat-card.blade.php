@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'graph-up',
    'variant' => 'default',
])

@php
    $class = match ($variant) {
        'accent' => 'stat-accent',
        'success', 'warning', 'info' => 'stat-'.$variant,
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => 'stat-card '.$class]) }}>
    <div class="stat-label">{{ $label }}</div>
    <div class="stat-value">{{ $value }}</div>
    @if ($hint)
        <div class="stat-hint">{{ $hint }}</div>
    @endif
    <span class="stat-icon"><i class="bi bi-{{ $icon }}"></i></span>
</div>
