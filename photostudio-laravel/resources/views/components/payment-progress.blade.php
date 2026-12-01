@props([
    'paid' => 0,
    'total' => 0,
    'showLabels' => true,
])

@php
    $total = (float) $total;
    $paid = (float) $paid;
    $percent = $total > 0 ? min(100, max(0, round(($paid / $total) * 100))) : 0;
    $isPaid = $total > 0 && $paid >= $total;
@endphp

<div {{ $attributes->merge(['class' => 'payment-progress '.($isPaid ? 'is-paid' : '')]) }}>
    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
        <span class="small fw-semibold">{{ peso($paid) }} <span class="text-muted-ink fw-normal">of {{ peso($total) }}</span></span>
        <span class="small text-muted-ink">{{ $percent }}%</span>
    </div>
    <div class="progress" role="progressbar" aria-label="Payment progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: {{ $percent }}%"></div>
    </div>
    @if ($showLabels && ! $isPaid)
        <div class="small text-muted-ink mt-1">Balance: {{ peso(max(0, $total - $paid)) }}</div>
    @endif
</div>
