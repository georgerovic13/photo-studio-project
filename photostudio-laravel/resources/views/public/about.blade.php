@extends('layouts.public')

@section('title', 'About the studio · Lumen Studio')

@section('content')
    <section class="page-hero">
        <div class="container-wide">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">About</li>
                </ol>
            </nav>
            <div class="eyebrow mb-2">The studio</div>
            <h1>Warm light. Honest direction. Room to be yourself.</h1>
            <p>{{ $settings['about_text'] }}</p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-6">
                    <div class="package-cover cover-sage about-photo-frame">
                        <img src="{{ asset('images/about-studio.jpg') }}" alt="Lumen Studio team reviewing photographs together" fetchpriority="high">
                        <span class="cover-label">Est. 2016 · Lopez Quezon</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="eyebrow mb-2">Why we do this</div>
                    <h2 class="mb-3" style="font-size: clamp(1.8rem, 3vw, 2.4rem);">A studio built around how you actually feel.</h2>
                    <p class="text-muted-ink">
                        Lumen started as a small daylight room and a borrowed camera. Ten years later, the philosophy is the same:
                        keep the session calm, keep the direction kind, and leave enough space for the real moments to show up.
                    </p>
                    <p class="text-muted-ink">
                        We photograph couples, families, graduates, and creative teams. Every session is planned with the same care —
                        a clear package, an honest invoice, and a schedule that respects your time.
                    </p>
                    <div class="row g-3 mt-4">
                        <div class="col-4">
                            <div class="font-serif" style="font-size:1.9rem;">10+</div>
                            <div class="small text-muted-ink">Years in practice</div>
                        </div>
                        <div class="col-4">
                            <div class="font-serif" style="font-size:1.9rem;">600+</div>
                            <div class="small text-muted-ink">Sessions photographed</div>
                        </div>
                        <div class="col-4">
                            <div class="font-serif" style="font-size:1.9rem;">1</div>
                            <div class="small text-muted-ink">Team, start to finish</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" style="background:#f2ede3;">
        <div class="container-wide">
            <div class="section-heading text-center mx-auto mb-5" style="max-width:560px;">
                <div class="eyebrow eyebrow-center mb-2" style="justify-content:center;">What we value</div>
                <h2>Three things we never rush.</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="service-icon mb-3"><i class="bi bi-sun"></i></span>
                        <h3>The light</h3>
                        <p>We schedule sessions around the best natural light in the studio, not the other way around.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="service-icon mb-3"><i class="bi bi-chat-heart"></i></span>
                        <h3>The comfort</h3>
                        <p>No stiff posing marathons. We guide gently, leave room for breaks, and follow what feels natural.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="service-icon mb-3"><i class="bi bi-receipt"></i></span>
                        <h3>The clarity</h3>
                        <p>Every package, add-on, and payment is itemized. You always know what you are paying for.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="surface surface-pad h-100">
                        <div class="eyebrow mb-2">Visit</div>
                        <h2 class="mb-3" style="font-size:1.6rem;">The studio is open by appointment.</h2>
                        <div class="row g-3 small">
                            <div class="col-sm-6">
                                <div class="form-section-title">Address</div>
                                <p class="mb-0">{{ $settings['studio_address'] }}</p>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-section-title">Hours</div>
                                <p class="mb-0">Mon–Sat · {{ \Illuminate\Support\Carbon::parse($settings['business_open_time'])->format('g:i A') }} to {{ \Illuminate\Support\Carbon::parse($settings['business_close_time'])->format('g:i A') }}</p>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-section-title">Email</div>
                                <p class="mb-0"><a href="mailto:{{ $settings['studio_email'] }}">{{ $settings['studio_email'] }}</a></p>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-section-title">Phone</div>
                                <p class="mb-0"><a href="tel:{{ str_replace(' ', '', $settings['studio_phone']) }}">{{ $settings['studio_phone'] }}</a></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="cta-band h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="eyebrow mb-2">Let's plan</div>
                            <h2 style="font-size:1.6rem;">Tell us what you have in mind.</h2>
                            <p class="text-muted-ink small">A date, a mood, a Pinterest board — anything helps. We will reply with the right next step.</p>
                        </div>
                        <a href="{{ route('contact') }}" class="btn btn-primary mt-3">Message the studio <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
