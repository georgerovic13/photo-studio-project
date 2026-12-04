@props(['package', 'variant' => 0, 'cta' => true])

@php
    $covers = ['', 'cover-sage', 'cover-ink', 'cover-rose'];
    $coverClass = $covers[((int) $variant) % count($covers)];
    $packagePhotos = [
        'essential-portrait-session' => [
            'file' => 'essential-portrait.webp',
            'alt' => 'Professional Filipino portrait in a softly lit cream photography studio.',
        ],
        'couples-pre-nup-session' => [
            'file' => 'couples-pre-nup.webp',
            'alt' => 'Filipino couple sharing a relaxed, romantic moment outdoors at golden hour.',
        ],
        'family-milestone-studio' => [
            'file' => 'family-milestone.webp',
            'alt' => 'Filipino family sharing a warm smile in an elegant studio portrait.',
        ],
        'intimate-wedding-coverage' => [
            'file' => 'intimate-wedding.webp',
            'alt' => 'Filipino bride and groom in an intimate wedding portrait with natural light.',
        ],
        'vintage-studio-legacy-archived' => [
            'file' => 'vintage-studio-legacy.webp',
            'alt' => 'Timeless Filipino studio portrait in vintage-inspired warm sepia tones.',
        ],
    ];
    $packagePhoto = $packagePhotos[$package->slug] ?? null;
    $coverUrl = $packagePhoto
        ? asset('images/packages/'.$packagePhoto['file'])
        : ($package->cover_image ? $package->cover_url : null);
    $coverAlt = $packagePhoto['alt'] ?? $package->name;
@endphp

<article class="package-card">
    <div class="package-cover {{ $coverClass }}">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="{{ $coverAlt }}" loading="lazy" decoding="async">
        @endif
        <span class="cover-label">{{ $package->services->count() }} {{ \Illuminate\Support\Str::plural('inclusion', $package->services->count()) }}</span>
    </div>

    <div class="package-body">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <h3 class="package-title">{{ $package->name }}</h3>
            <div class="text-end flex-shrink-0">
                <div class="price">{{ peso($package->price) }}</div>
                <div class="price-suffix">package price</div>
            </div>
        </div>

        <p class="package-desc">{{ $package->description }}</p>

        <div class="package-meta">
            <span><i class="bi bi-clock"></i> {{ $package->formatted_duration }}</span>
            <span><i class="bi bi-calendar2-check"></i> By appointment</span>
        </div>

        @if ($package->services->isNotEmpty())
            <ul class="package-includes">
                @foreach ($package->services->take(3) as $service)
                    <li>{{ $service->name }}@if ($service->pivot->included_quantity > 1) <span class="text-muted-ink">×{{ $service->pivot->included_quantity }}</span>@endif</li>
                @endforeach
                @if ($package->services->count() > 3)
                    <li class="text-muted-ink">+ {{ $package->services->count() - 3 }} more inclusions</li>
                @endif
            </ul>
        @endif

        @if ($cta)
            <a href="{{ route('packages.show', $package) }}" class="btn btn-outline-ink w-100 mt-auto">
                View package <i class="bi bi-arrow-right"></i>
            </a>
        @endif
    </div>
</article>
