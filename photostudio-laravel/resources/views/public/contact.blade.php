@extends('layouts.public')

@section('title', 'Contact the studio · Lumen Studio')

@section('content')
    <section class="page-hero">
        <div class="container-wide">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Contact</li>
                </ol>
            </nav>
            <div class="eyebrow mb-2">Say hello</div>
            <h1>Let's talk about your session.</h1>
            <p>Questions about a package, a date, or a special request? Reach out directly using your phone, email, or Facebook and the studio will reply as soon as possible.</p>
        </div>
    </section>

    @php
        $facebookRaw = trim((string) ($settings['studio_facebook'] ?? ''));
        $facebookUrl = $facebookRaw !== ''
            ? (\Illuminate\Support\Str::startsWith($facebookRaw, ['http://', 'https://'])
                ? $facebookRaw
                : 'https://www.facebook.com/' . ltrim($facebookRaw, '@/'))
            : null;
        $phoneHref = 'tel:' . str_replace(' ', '', $settings['studio_phone']);
    @endphp

    <section class="section-tight">
        <div class="container-wide">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-5">
                    <div class="surface surface-pad mb-3">
                        <div class="form-section-title">Studio details</div>
                        <ul class="list-unstyled d-grid gap-3 mb-0 small">
                            <li class="d-flex gap-3">
                                <span class="service-icon"><i class="bi bi-geo-alt"></i></span>
                                <div>
                                    <div class="fw-semibold">Visit</div>
                                    <div class="text-muted-ink">{{ $settings['studio_address'] }}</div>
                                </div>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="service-icon"><i class="bi bi-envelope"></i></span>
                                <div>
                                    <div class="fw-semibold">Email</div>
                                    <a class="text-muted-ink" href="mailto:{{ $settings['studio_email'] }}" data-mobile-wrap="email">{{ $settings['studio_email'] }}</a>
                                </div>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="service-icon"><i class="bi bi-telephone"></i></span>
                                <div>
                                    <div class="fw-semibold">Phone</div>
                                    <a class="text-muted-ink" href="{{ $phoneHref }}">{{ $settings['studio_phone'] }}</a>
                                </div>
                            </li>
                            @if ($facebookUrl)
                                <li class="d-flex gap-3">
                                    <span class="service-icon"><i class="bi bi-facebook"></i></span>
                                    <div>
                                        <div class="fw-semibold">Facebook</div>
                                        <a class="text-muted-ink" href="{{ $facebookUrl }}" target="_blank" rel="noopener" data-mobile-wrap="url">{{ $facebookRaw }}</a>
                                    </div>
                                </li>
                            @endif
                            <li class="d-flex gap-3">
                                <span class="service-icon"><i class="bi bi-clock"></i></span>
                                <div>
                                    <div class="fw-semibold">Studio hours</div>
                                    <div class="text-muted-ink">Mon–Sat · {{ \Illuminate\Support\Carbon::parse($settings['business_open_time'])->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($settings['business_close_time'])->format('g:i A') }}</div>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="note-box">
                        <strong>Already have a booking?</strong> The fastest way to see updates is your <a href="{{ route('client.bookings.index') }}">client workspace</a>. You can also reply to any studio email.
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="surface surface-pad h-100 d-flex flex-column justify-content-between">
                        <div>
                            <h2 style="font-size:1.5rem;" class="mb-1">Message us directly</h2>
                            <p class="small text-muted-ink mb-4">Choose the app you prefer on your phone to reach our studio administrator directly.</p>

                            <div class="d-grid gap-3">
                                @if ($facebookUrl)
                                    <a class="contact-action d-flex align-items-center justify-content-between gap-3 p-3 rounded-3 border text-decoration-none text-reset" href="{{ $facebookUrl }}" target="_blank" rel="noopener">
                                        <div class="contact-action-main d-flex align-items-center gap-3">
                                            <span class="service-icon"><i class="bi bi-facebook"></i></span>
                                            <div>
                                                <div class="fw-semibold">Facebook / Messenger</div>
                                                <div class="small text-muted-ink" data-mobile-wrap="url">{{ $facebookRaw }}</div>
                                            </div>
                                        </div>
                                        <span class="btn btn-sm btn-outline-dark">Open Facebook <i class="bi bi-box-arrow-up-right ms-1"></i></span>
                                    </a>
                                @endif

                                <a class="contact-action d-flex align-items-center justify-content-between gap-3 p-3 rounded-3 border text-decoration-none text-reset" href="mailto:{{ $settings['studio_email'] }}">
                                <div class="contact-action-main d-flex align-items-center gap-3">
                                        <span class="service-icon"><i class="bi bi-envelope"></i></span>
                                        <div>
                                            <div class="fw-semibold">Email (Gmail)</div>
                                            <div class="small text-muted-ink" data-mobile-wrap="email">{{ $settings['studio_email'] }}</div>
                                        </div>
                                    </div>
                                    <span class="btn btn-sm btn-outline-dark">Send email <i class="bi bi-arrow-up-right ms-1"></i></span>
                                </a>

                                <a class="contact-action d-flex align-items-center justify-content-between gap-3 p-3 rounded-3 border text-decoration-none text-reset" href="{{ $phoneHref }}">
                                    <div class="contact-action-main d-flex align-items-center gap-3">
                                        <span class="service-icon"><i class="bi bi-telephone"></i></span>
                                        <div>
                                            <div class="fw-semibold">Phone / SMS</div>
                                            <div class="small text-muted-ink">{{ $settings['studio_phone'] }}</div>
                                        </div>
                                    </div>
                                    <span class="btn btn-sm btn-outline-dark">Call studio <i class="bi bi-telephone-outbound ms-1"></i></span>
                                </a>
                            </div>
                        </div>

                        <div class="pt-4 mt-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="small text-muted-ink"><i class="bi bi-calendar-check me-1"></i> Ready to reserve a date?</span>
                            <a class="btn btn-primary" href="{{ route('client.bookings.create') }}">Book a session</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
