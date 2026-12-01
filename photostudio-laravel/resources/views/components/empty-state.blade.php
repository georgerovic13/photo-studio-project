@props([
    'icon' => 'calendar-x',
    'title' => 'Nothing here yet',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="empty-icon"><i class="bi bi-{{ $icon }}"></i></span>
    <h3>{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <div class="empty-copy">{{ $slot }}</div>
    @endif
</div>
