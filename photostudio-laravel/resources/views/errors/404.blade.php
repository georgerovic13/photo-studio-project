@extends('layouts.public')

@section('title', 'Page not found · Lumen Studio')

@section('content')
    <section class="section">
        <div class="container-wide">
            <div class="surface surface-pad text-center mx-auto" style="max-width:620px;">
                <div class="eyebrow mb-3">404</div>
                <h1 class="mb-2">This page has moved out of frame.</h1>
                <p class="text-muted-ink mb-4">The page you are looking for no longer exists. Head back to the studio or browse the current packages.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('home') }}" class="btn btn-primary">Back to home</a>
                    <a href="{{ route('packages.index') }}" class="btn btn-outline-ink">Browse packages</a>
                </div>
            </div>
        </div>
    </section>
@endsection
