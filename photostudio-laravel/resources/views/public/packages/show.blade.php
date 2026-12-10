@extends('layouts.public')

@section('title', $package->name.' · Lumen Studio')

@section('content')
    @php
        $coverClasses = ['', 'cover-sage', 'cover-ink', 'cover-rose'];
        $coverClass = $coverClasses[$package->id % count($coverClasses)];
    @endphp

    <section class="page-hero">
        <div class="container-wide">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('packages.index') }}">Packages</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $package->name }}</li>
                </ol>
            </nav>
            <div class="eyebrow mb-2">{{ $package->duration_minutes }} minute session</div>
            <h1>{{ $package->name }}</h1>
            <p>{{ $package->description }}</p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="row g-4 g-xl-5">
                <div class="col-lg-7">
                    <div class="package-cover {{ $coverClass }}" style="aspect-ratio: 16/8.2; border-radius: 18px; border: 1px solid var(--ls-line);">
                        <img
                            src="{{ $package->cover_url }}"
                            alt="{{ $package->cover_alt }}"
                            loading="eager"
                            decoding="async"
                            onerror="this.onerror=null;this.src='{{ asset('images/package-placeholder.svg') }}';"
                        >
                        <span class="cover-label">Lumen Studio · {{ $package->name }}</span>
                    </div>

                    <div class="surface surface-pad mt-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 style="font-size:1.35rem;" class="mb-0">What is included</h2>
                            <span class="badge-soft badge rounded-pill">{{ $package->services->count() }} inclusions</span>
                        </div>

                        <div class="row g-3">
                            @forelse ($package->services as $service)
                                <div class="col-sm-6">
                                    <div class="d-flex gap-2">
                                        <i class="bi bi-check2-circle text-gold mt-1"></i>
                                        <div>
                                            <div class="fw-semibold" style="font-size:.88rem;">{{ $service->name }}</div>
                                            <div class="small text-muted-ink">
                                                {{ $service->pivot->included_quantity > 1 ? $service->pivot->included_quantity.' × ' : '' }}{{ $service->category }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <p class="text-muted-ink small mb-0">The studio will confirm the full inclusion list with you after booking.</p>
                                </div>
                            @endforelse
                        </div>

                        <hr class="hr-soft my-4">

                        <div class="row g-3">
                            <div class="col-sm-4">
                                <div class="meta-label text-muted-ink small text-uppercase" style="letter-spacing:.1em;font-size:.65rem;">Studio time</div>
                                <div class="fw-semibold">{{ $package->formatted_duration }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="meta-label text-muted-ink small text-uppercase" style="letter-spacing:.1em;font-size:.65rem;">Session type</div>
                                <div class="fw-semibold">By appointment</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="meta-label text-muted-ink small text-uppercase" style="letter-spacing:.1em;font-size:.65rem;">Downpayment</div>
                                <div class="fw-semibold">{{ (int) \App\Models\StudioSetting::get('downpayment_percent', 30) }}% to reserve</div>
                            </div>
                        </div>
                    </div>

                    <div class="surface surface-pad mt-4">
                        <h2 style="font-size:1.2rem;" class="mb-2">Make it yours</h2>
                        <p class="text-muted-ink small mb-3">You can add any of these while customizing this package. Prices and time are shown before you submit.</p>
                        <div class="d-flex flex-wrap gap-2">
                            @php($suggestions = \App\Models\Service::query()->active()->whereNotIn('id', $package->services->pluck('id'))->orderBy('price')->take(6)->get())
                            @forelse ($suggestions as $suggestion)
                                <a href="{{ route('client.bookings.create', ['package' => $package->id, 'type' => 'custom']) }}" class="inclusion-chip text-decoration-none">
                                    <i class="bi bi-plus-circle"></i> {{ $suggestion->name }} · {{ $suggestion->formatted_price }}
                                </a>
                            @empty
                                <span class="small text-muted-ink">This package already covers the full service menu.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="detail-sidebar">
                        <div class="surface" style="padding:1.5rem;">
                            <div class="eyebrow mb-2">Book this session</div>
                            <div class="d-flex justify-content-between align-items-end gap-2 mb-2">
                                <div class="font-serif" style="font-size:2.2rem;line-height:1;">{{ $package->formatted_price }}</div>
                                <span class="small text-muted-ink">{{ $package->formatted_duration }}</span>
                            </div>
                            <p class="small text-muted-ink">Final price is recalculated by the studio when you submit. Add-ons and custom quotes are shown clearly in your estimate.</p>

                            <div class="d-grid gap-2 mt-3">
                                <a href="{{ route('client.bookings.create', ['package' => $package->id, 'type' => 'as_is']) }}" class="btn btn-primary">
                                    <i class="bi bi-calendar2-plus"></i> Book as is
                                </a>
                                <a href="{{ route('client.bookings.create', ['package' => $package->id, 'type' => 'custom']) }}" class="btn btn-outline-ink">
                                    <i class="bi bi-sliders"></i> Customize this package
                                </a>
                            </div>

                            <div class="note-box mt-3">
                                <strong>No online payment needed.</strong> After approval, the studio records your downpayment and keeps your balance up to date here.
                            </div>

                            <ul class="list-unstyled small text-muted-ink mt-3 mb-0 d-grid gap-2">
                                <li class="d-flex gap-2"><i class="bi bi-shield-check text-gold"></i> Pending requests do not block other clients until approved.</li>
                                <li class="d-flex gap-2"><i class="bi bi-clock-history text-gold"></i> Availability is checked live against approved sessions and studio blocks.</li>
                                <li class="d-flex gap-2"><i class="bi bi-envelope text-gold"></i> Every status change is emailed and logged in your account.</li>
                            </ul>
                        </div>

                        <div class="surface surface-pad mt-3">
                            <h3 class="h6 mb-2">Prefer to talk first?</h3>
                            <p class="small text-muted-ink mb-3">Message the studio with your date ideas and we will help you choose the right session.</p>
                            <a href="{{ route('contact') }}" class="btn btn-soft btn-sm w-100">Contact the studio</a>
                        </div>
                    </div>
                </div>
            </div>

            @if ($related->isNotEmpty())
                <div class="mt-5">
                    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                        <div>
                            <div class="eyebrow mb-1">Also consider</div>
                            <h2 style="font-size:1.6rem;">Other sessions you may love</h2>
                        </div>
                        <a href="{{ route('packages.index') }}" class="btn btn-outline-ink btn-sm">All packages</a>
                    </div>
                    <div class="row g-4">
                        @foreach ($related as $relatedPackage)
                            <div class="col-md-6 col-xl-4">
                                <x-package-card :package="$relatedPackage" :variant="$loop->index + 1" />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
