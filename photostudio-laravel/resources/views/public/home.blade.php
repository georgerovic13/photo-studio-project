@extends('layouts.public')

@section('title', 'Lumen Studio · Portrait & wedding photography in Quezon City')

@section('content')
    <section class="hero">
        <div class="container-wide">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="eyebrow mb-3">Portraits · Couples · Milestones</div>
                    <h1>Photographs that feel like <span class="font-serif" style="font-style: italic; color: #7f5d27;">you</span>.</h1>
                    <p class="lede">
                        A daylight studio in Quezon City for the moments you want to keep exactly as they felt.
                        Browse a package, make it yours, and request a session — we handle the rest from there.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="{{ auth()->check() && ! auth()->user()->isAdmin() ? route('client.bookings.create') : route('packages.index') }}" class="btn btn-primary btn-lg">
                            Plan your session <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('packages.index') }}" class="btn btn-outline-ink btn-lg">Browse packages</a>
                    </div>

                    <div class="hero-stats">
                        <div>
                            <div class="stat-value">{{ $featured->count() ?: '4' }}+</div>
                            <div class="stat-label">Curated packages</div>
                        </div>
                        <div>
                            <div class="stat-value">{{ $services->count() }}</div>
                            <div class="stat-label">Add-on services</div>
                        </div>
                        <div>
                            <div class="stat-value">48h</div>
                            <div class="stat-label">Review turnaround</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-visual">
                        <div class="frame">
                            <div class="frame-caption">
                                <span class="icon-tile"><i class="bi bi-sun"></i></span>
                                <div>
                                    <strong>Daylight, all year round</strong>
                                    <span>Natural light studio · 24 Mabini Street, QC</span>
                                </div>
                            </div>
                            <div class="frame-badge">
                                <strong>10</strong>
                                <span>Years of stories</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
                <div class="section-heading">
                    <div class="eyebrow mb-2">Signature sessions</div>
                    <h2>Start with a package.</h2>
                    <p>Every package includes studio time, direction, and edited photographs. Add or remove services to make it fit.</p>
                </div>
                <a href="{{ route('packages.index') }}" class="btn btn-outline-ink">
                    All packages <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="row g-4">
                @forelse ($featured as $package)
                    <div class="col-md-6 col-xl-4">
                        <x-package-card :package="$package" :variant="$loop->index" />
                    </div>
                @empty
                    <div class="col-12">
                        <x-empty-state icon="box2" title="Packages are being prepared">
                            The studio is updating its sessions. Message us and we will help you plan something custom.
                        </x-empty-state>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section" style="background: #f2ede3;">
        <div class="container-wide">
            <div class="section-heading mx-auto text-center mb-5" style="max-width:600px;">
                <div class="eyebrow eyebrow-center mb-2" style="justify-content:center;">Simple by design</div>
                <h2>From first click to final frame.</h2>
                <p>One clear flow, no back-and-forth. You always know what is included, what it costs, and when it is confirmed.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">01</div>
                        <h3>Choose your starting point</h3>
                        <p>Book a package as it is, customize it with add-ons, or build a session from individual services.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">02</div>
                        <h3>Pick a time that works</h3>
                        <p>See open days and real availability. The studio recalculates your total and duration before you submit.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">03</div>
                        <h3>Get a clear confirmation</h3>
                        <p>We review every request, approve the slot, and email you the details. Payments are arranged directly with the studio.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container-wide">
            <div class="row g-5 align-items-start">
                <div class="col-lg-5">
                    <div class="eyebrow mb-2">Build it your way</div>
                    <h2 class="mb-3" style="font-size: clamp(1.8rem, 3vw, 2.5rem);">The little extras make it yours.</h2>
                    <p class="text-muted-ink mb-4">
                        Add drone coverage, a second look, extended studio time, or a hair and makeup artist.
                        Every add-on shows its price and time impact before you commit.
                    </p>
                    <a href="{{ route('services.index') }}" class="btn btn-outline-ink">Explore all services <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="col-lg-7">
                    <div class="surface surface-pad">
                        @foreach ($services->take(6) as $service)
                            <div class="service-row">
                                <span class="service-icon"><i class="bi bi-stars"></i></span>
                                <div>
                                    <div class="fw-semibold" style="font-size:.9rem;">{{ $service->name }}</div>
                                    <div class="small text-muted-ink">{{ $service->category }} · {{ $service->formatted_duration }}</div>
                                </div>
                                <div class="service-price ms-auto">
                                    <div class="fw-semibold" style="font-size:.9rem;">{{ $service->formatted_price }}</div>
                                    <div class="small text-muted-ink">per session</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="quote-band">
                <div class="eyebrow mb-4" style="color:#d9bd8a;">Kind words</div>
                <blockquote>“We came in with a vague idea and left with photographs that feel like our actual life — just a little more golden.”</blockquote>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="avatar" style="background:rgba(255,255,255,.12);color:#f3eadc;">AC</span>
                        <div>
                            <div class="fw-semibold" style="color:#f5ede0;">Ana &amp; Carlo</div>
                            <div class="small" style="color:rgba(243,234,220,.62);">Family session, 2025</div>
                        </div>
                    </div>
                    <div class="d-flex gap-1" style="color:#d9bd8a;">
                        @for ($i = 0; $i < 5; $i++)
                            <i class="bi bi-star-fill"></i>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container-wide">
            <div class="cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="eyebrow mb-2">Your story, next</div>
                        <h2 class="mb-2" style="font-size: clamp(1.8rem, 3vw, 2.4rem);">Ready when you are.</h2>
                        <p class="text-muted-ink mb-0">Create an account to save your details, request a session, and follow every update in one place.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('client.bookings.create')) : route('register') }}" class="btn btn-primary btn-lg">
                            {{ auth()->check() ? 'Open your workspace' : 'Create your account' }} <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
