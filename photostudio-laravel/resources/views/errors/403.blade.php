@extends('layouts.public')

@section('title', 'Access denied · Lumen Studio')

@section('content')
    <section class="section">
        <div class="container-wide">
            <div class="surface surface-pad text-center mx-auto" style="max-width:620px;">
                <div class="eyebrow mb-3">403</div>
                <h1 class="mb-2">That area is not part of your account.</h1>
                <p class="text-muted-ink mb-4">You do not have permission to open this page. If you think this is a mistake, contact the studio and we will sort it out.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @auth
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('client.dashboard') }}" class="btn btn-primary">Go to dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
                    @endauth
                    <a href="{{ route('home') }}" class="btn btn-outline-ink">Back to home</a>
                </div>
            </div>
        </div>
    </section>
@endsection
