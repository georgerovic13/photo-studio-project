@php($studio = \App\Models\StudioSetting::values())

<footer class="site-footer">
    <div class="container-wide">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand mb-3">
                    <span class="brand-mark" style="width:34px;height:34px;border-radius:9px;background:#f0e3ce;color:#1f1d19;display:inline-grid;place-items:center;font-weight:600;">L</span>
                    {{ $studio['studio_name'] }}
                </div>
                <p class="small mb-3" style="max-width:330px;color:#a49b8c;">
                    A daylight photo studio for the moments you want to remember exactly as they felt.
                </p>
                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-light rounded-circle btn-icon" href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    @if (! empty($studio['studio_facebook']))
                        <a class="btn btn-sm btn-outline-light rounded-circle btn-icon" href="{{ \Illuminate\Support\Str::startsWith($studio['studio_facebook'], ['http://', 'https://']) ? $studio['studio_facebook'] : 'https://facebook.com/' . ltrim($studio['studio_facebook'], '@/') }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    @endif
                    <a class="btn btn-sm btn-outline-light rounded-circle btn-icon" href="mailto:{{ $studio['studio_email'] }}" aria-label="Email"><i class="bi bi-envelope"></i></a>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h5>Explore</h5>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="{{ route('packages.index') }}">Packages</a></li>
                    <li><a href="{{ route('services.index') }}">Services</a></li>
                    <li><a href="{{ route('about') }}">About the studio</a></li>
                    <li><a href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h5>Book</h5>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="{{ route('register') }}">Create an account</a></li>
                    <li><a href="{{ route('login') }}">Client sign in</a></li>
                    <li><a href="{{ route('client.bookings.create') }}">Plan a session</a></li>
                </ul>
            </div>

            <div class="col-lg-4">
                <h5>Visit the studio</h5>
                <ul class="list-unstyled d-grid gap-2 mb-0 small">
                    <li class="d-flex gap-2"><i class="bi bi-geo-alt text-warning"></i><span>{{ $studio['studio_address'] }}</span></li>
                    <li class="d-flex gap-2"><i class="bi bi-telephone text-warning"></i><a href="tel:{{ str_replace(' ', '', $studio['studio_phone']) }}">{{ $studio['studio_phone'] }}</a></li>
                    <li class="d-flex gap-2"><i class="bi bi-envelope text-warning"></i><a href="mailto:{{ $studio['studio_email'] }}">{{ $studio['studio_email'] }}</a></li>
                    <li class="d-flex gap-2"><i class="bi bi-clock text-warning"></i><span>Mon–Sat · {{ \Illuminate\Support\Carbon::parse($studio['business_open_time'])->format('g:i A') }} to {{ \Illuminate\Support\Carbon::parse($studio['business_close_time'])->format('g:i A') }}</span></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ now()->year }} {{ $studio['studio_name'] }}. All rights reserved.</span>
            <span>Bookings are confirmed by the studio · Payments arranged in person</span>
        </div>
    </div>
</footer>
