@extends('layouts.public')

@section('title', 'Services & add-ons · Lumen Studio')

@section('content')
    <section class="page-hero">
        <div class="container-wide">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Services</li>
                </ol>
            </nav>
            <div class="eyebrow mb-2">Add-ons &amp; standalone sessions</div>
            <h1>Build the session around you.</h1>
            <p>These services can be added to a package or booked together to create your own session. Every price is set by the studio — no surprises.</p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            @foreach ($services as $category => $categoryServices)
                <div class="surface mb-4">
                    <div class="surface-header">
                        <div>
                            <h2>{{ $category }}</h2>
                            <div class="small text-muted-ink">{{ $categoryServices->count() }} {{ \Illuminate\Support\Str::plural('service', $categoryServices->count()) }}</div>
                        </div>
                        <a href="{{ route('client.bookings.create', ['type' => 'build_your_own']) }}" class="btn btn-soft btn-sm">Build a session</a>
                    </div>
                    <div class="surface-body py-2">
                        @foreach ($categoryServices as $service)
                            <div class="service-row">
                                <span class="service-icon"><i class="bi bi-camera"></i></span>
                                <div>
                                    <div class="fw-semibold" style="font-size:.9rem;">{{ $service->name }}</div>
                                    <div class="small text-muted-ink">{{ $service->description ?: 'Add to any package or book as part of your own session.' }}</div>
                                </div>
                                <div class="service-price ms-auto">
                                    <div class="fw-semibold">{{ $service->formatted_price }}</div>
                                    <div class="small text-muted-ink">{{ $service->formatted_duration }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if ($services->isEmpty())
                <x-empty-state icon="stars" title="Services are being updated">
                    The studio is refreshing its service menu. Send a message and we will help you plan a custom session.
                </x-empty-state>
            @endif
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="eyebrow mb-2">Mix and match</div>
                        <h2 class="mb-2" style="font-size:1.9rem;">Or start from a package.</h2>
                        <p class="text-muted-ink mb-0">Packages bundle the most-loved services at a better price. You can still customize one afterward.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('packages.index') }}" class="btn btn-primary">Browse packages <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
