@extends('layouts.client')

@section('title', 'Plan a session · Lumen Studio')

@section('content')
    @php
        $oldType = old('booking_type', request('type', 'as_is'));
        $oldPackage = (int) old('package_id', request('package', 0));
        $oldServices = old('services', []);
        $defaultDate = old('session_date', $wizard['defaults']['date']);
        $defaultTime = old('start_time', '');
    @endphp

    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">New booking</div>
                <h1>Plan your session.</h1>
                <p>Choose how you want to start, pick a time, then review the estimate before submitting. Nothing is confirmed until the studio approves it.</p>
            </div>
            <div class="page-actions">
                <a class="btn btn-ghost" href="{{ route('client.bookings.index') }}"><i class="bi bi-arrow-left"></i> Back to bookings</a>
            </div>
        </div>

        <div class="wizard-shell" id="bookingWizard" data-availability-url="{{ route('availability') }}">
            <div class="min-w-0">
                <div class="wizard-steps" role="tablist" aria-label="Booking steps">
                    <button class="wizard-step is-active" type="button" data-step="1" aria-current="step">
                        <span class="num">1</span> Session type
                    </button>
                    <button class="wizard-step" type="button" data-step="2">
                        <span class="num">2</span> Package &amp; extras
                    </button>
                    <button class="wizard-step" type="button" data-step="3">
                        <span class="num">3</span> Date &amp; time
                    </button>
                    <button class="wizard-step" type="button" data-step="4">
                        <span class="num">4</span> Review
                    </button>
                </div>

                <div id="wizardError" class="alert alert-danger @if (! $errors->any()) d-none @endif" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div>{{ $errors->first() }}</div>
                </div>

                <form id="bookingForm" method="POST" action="{{ route('client.bookings.store') }}" data-loading>
                    @csrf

                    <div class="wizard-panel">
                        {{-- Step 1 --}}
                        <section class="wizard-pane is-active" data-pane="1">
                            <h2>How would you like to start?</h2>
                            <p class="pane-lede">Every option can be adjusted later with the studio before approval.</p>

                            <div class="row g-3">
                                @foreach ([
                                    ['value' => 'as_is', 'title' => 'Book as Is', 'copy' => 'Choose a curated package exactly as it is. The simplest way to reserve.', 'icon' => 'bookmark-check'],
                                    ['value' => 'custom', 'title' => 'Customize Package', 'copy' => 'Start with a package and add the extra services you want.', 'icon' => 'sliders'],
                                    ['value' => 'build_your_own', 'title' => 'Build Your Own', 'copy' => 'Pick only the services you need. Minimum session length is 60 minutes.', 'icon' => 'tools'],
                                ] as $option)
                                    <div class="col-lg-4">
                                        <label class="type-option">
                                            <input type="radio" name="booking_type" value="{{ $option['value'] }}" @checked($oldType === $option['value'])>
                                            <span class="type-icon"><i class="bi bi-{{ $option['icon'] }}"></i></span>
                                            <span>
                                                <strong>{{ $option['title'] }}</strong>
                                                <span>{{ $option['copy'] }}</span>
                                            </span>
                                            <span class="type-check"><i class="bi bi-check2"></i></span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="note-box mt-4">
                                <strong>No payment is taken online.</strong> After the studio reviews your request, you can arrange the downpayment directly. The required downpayment is shown in your estimate.
                            </div>
                        </section>

                        {{-- Step 2 --}}
                        <section class="wizard-pane" data-pane="2" hidden>
                            <h2>Make it yours.</h2>
                            <p class="pane-lede">Choose the package that fits your session, then add any extras.</p>

                            <div id="packageSection">
                                <div class="form-section-title">Choose a package</div>
                                <div class="row g-2">
                                    @foreach ($packages as $package)
                                        <div class="col-md-6">
                                            <label class="package-option h-100">
                                                <input type="radio" name="package_id" value="{{ $package->id }}" @checked($oldPackage === $package->id || (! $oldPackage && $loop->first))>
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div>
                                                        <span class="pkg-name">{{ $package->name }}</span>
                                                        <span class="pkg-meta">{{ $package->services->count() }} inclusions · {{ $package->formatted_duration }}</span>
                                                    </div>
                                                    <span class="pkg-price">{{ $package->formatted_price }}</span>
                                                </div>
                                                <div class="small text-muted-ink mt-2">
                                                    {{ \Illuminate\Support\Str::limit($package->description, 90) }}
                                                </div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @if ($packages->isEmpty())
                                    <div class="alert alert-warning mt-3 mb-0">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <div>No packages are available right now. Switch to <strong>Build Your Own</strong>, or contact the studio.</div>
                                    </div>
                                @endif
                                <div class="help-panel mt-3">
                                    <i class="bi bi-info-circle me-1"></i> As-is bookings include everything listed on the package. Choose Customize Package to add more services.
                                </div>
                            </div>

                            <div id="servicesSection" class="mt-4">
                                <div class="form-section-title" id="servicesHeading">Add extra services</div>
                                <p class="small text-muted-ink" id="servicesHelp">Optional. Add anything that makes the session yours — prices update instantly.</p>

                                <div class="service-picker">
                                    @foreach ($services as $service)
                                        <div class="service-picker-row">
                                            <div class="service-info">
                                                <div class="service-name">{{ $service->name }}</div>
                                                <div class="service-meta">
                                                    {{ $service->category }} ·
                                                    {{ $service->duration_minutes > 0 ? '+'.format_duration($service->duration_minutes) : 'No added time' }}
                                                </div>
                                            </div>
                                            <div class="service-cost">{{ $service->formatted_price }}</div>
                                            <div class="qty-stepper">
                                                <button type="button" data-qty-action="-1" data-id="{{ $service->id }}" aria-label="Remove one {{ $service->name }}"><i class="bi bi-dash"></i></button>
                                                <input type="number" name="services[{{ $service->id }}]" value="{{ (int) old('services.'.$service->id, 0) }}" min="0" max="{{ $service->max_quantity }}" data-service-qty data-id="{{ $service->id }}" data-max="{{ $service->max_quantity }}" aria-label="Quantity for {{ $service->name }}">
                                                <button type="button" data-qty-action="1" data-id="{{ $service->id }}" aria-label="Add one {{ $service->name }}"><i class="bi bi-plus"></i></button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        {{-- Step 3 --}}
                        <section class="wizard-pane" data-pane="3" hidden>
                            <h2>Pick a date and time.</h2>
                            <p class="pane-lede">Availability is checked live against active bookings and studio blocks.</p>

                            <div class="row g-4">
                                <div class="col-md-5">
                                    <label class="form-label" for="datePicker">Session date</label>
                                    <input class="form-control @error('session_date') is-invalid @enderror" id="datePicker" type="text" inputmode="numeric" placeholder="Choose a date" autocomplete="off">
                                    <input type="hidden" id="sessionDate" name="session_date" value="{{ $defaultDate }}">
                                    @error('session_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <div class="form-text" id="dateHelp">Choose an open day to see available start times.</div>
                                </div>
                                <div class="col-md-7">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <label class="form-label mb-0">Available start times</label>
                                        <span class="small text-muted-ink" id="selectedSlotLabel"></span>
                                    </div>
                                    <div class="mt-2 position-relative">
                                        <div id="slotLoading" class="d-none small text-muted-ink"><span class="spinner-border spinner-border-sm me-1"></span> Checking availability…</div>
                                        <div id="slotGrid" class="slot-grid"></div>
                                        <div id="slotMessage" class="form-text">Pick a date to see available start times.</div>
                                    </div>
                                    <input type="hidden" id="startTime" name="start_time" value="{{ $defaultTime }}">
                                    @error('start_time') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="note-box mt-4">
                                <strong>Lead time and closing hours apply.</strong> The studio needs at least {{ $wizard['settings']['lead'] }} day{{ $wizard['settings']['lead'] === 1 ? '' : 's' }} of notice, and sessions must finish by {{ \Illuminate\Support\Carbon::parse($wizard['settings']['close'])->format('g:i A') }}.
                            </div>
                        </section>

                        {{-- Step 4 --}}
                        <section class="wizard-pane" data-pane="4" hidden>
                            <h2>Review your request.</h2>
                            <p class="pane-lede">Take a last look. The studio recalculates the final total on the server before anything is confirmed.</p>

                            <div class="review-list mb-4">
                                <div class="review-row"><span class="label">Booking type</span><span class="value" id="reviewType">—</span></div>
                                <div class="review-row"><span class="label">Package</span><span class="value" id="reviewPackage">—</span></div>
                                <div class="review-row"><span class="label">Add-ons</span><span class="value"><ul class="list-unstyled mb-0" id="reviewServices"></ul></span></div>
                                <div class="review-row"><span class="label">Duration</span><span class="value" id="reviewDuration">—</span></div>
                                <div class="review-row"><span class="label">Date</span><span class="value" id="reviewDate">—</span></div>
                                <div class="review-row"><span class="label">Session time</span><span class="value" id="reviewTime">—</span></div>
                                <div class="review-row"><span class="label">Estimated total</span><span class="value" id="reviewTotal">—</span></div>
                                <div class="review-row"><span class="label">Downpayment</span><span class="value" id="reviewDownpayment">—</span></div>
                            </div>

                            <div class="form-section-title">Session preferences <span class="text-muted-ink fw-normal text-lowercase">(optional)</span></div>
                            <p class="small text-muted-ink">These help the studio prepare. They do not change the price.</p>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label" for="theme">Theme or mood</label>
                                    <input class="form-control" id="theme" name="preferences[theme]" type="text" value="{{ old('preferences.theme') }}" maxlength="80" placeholder="Warm, editorial, playful…">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="color_palette">Color palette</label>
                                    <input class="form-control" id="color_palette" name="preferences[color_palette]" type="text" value="{{ old('preferences.color_palette') }}" maxlength="80" placeholder="Cream, olive, terracotta…">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="backdrop">Backdrop preference</label>
                                    <input class="form-control" id="backdrop" name="preferences[backdrop]" type="text" value="{{ old('preferences.backdrop') }}" maxlength="80" placeholder="Canvas, paper, plain wall…">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="poses">Poses or must-have shots</label>
                                    <input class="form-control" id="poses" name="preferences[poses]" type="text" value="{{ old('preferences.poses') }}" maxlength="120" placeholder="Candid, seated, group…">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="special_requests">Anything else we should know?</label>
                                    <textarea class="form-control @error('special_requests') is-invalid @enderror" id="special_requests" name="special_requests" rows="3" maxlength="2000" placeholder="Accessibility needs, timing notes, or a special occasion…">{{ old('special_requests') }}</textarea>
                                    @error('special_requests') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </section>

                        <div class="wizard-actions">
                            <button type="button" class="btn btn-ghost invisible" data-wizard-back>
                                <i class="bi bi-arrow-left"></i> Back
                            </button>
                            <div class="d-flex gap-2 ms-auto">
                                <button type="button" class="btn btn-primary" data-wizard-next>
                                    Continue <i class="bi bi-arrow-right"></i>
                                </button>
                                <button type="submit" class="btn btn-primary d-none" id="wizardSubmit" data-loading-label="Submitting request…">
                                    Submit request <i class="bi bi-send"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <aside class="estimate-card">
                <div class="estimate-head">
                    <h3>Your estimate</h3>
                    <span class="badge-soft badge rounded-pill">{{ $wizard['settings']['downpayment'] }}% to reserve</span>
                </div>
                <div class="estimate-body">
                    <div class="estimate-line">
                        <span>Booking type</span>
                        <span id="estType">Book as Is</span>
                    </div>
                    <div class="estimate-line" id="estPackageRow">
                        <span>Package</span>
                        <span id="estPackage">—</span>
                    </div>
                    <div class="estimate-line muted">
                        <span>Add-ons</span>
                    </div>
                    <ul class="estimate-services" id="estServices"></ul>
                    <div class="estimate-line mt-1">
                        <span>Duration</span>
                        <span id="estDuration">—</span>
                    </div>
                    <div class="estimate-line">
                        <span>Session time</span>
                        <span id="estSessionTime">Choose a start time</span>
                    </div>
                    <div class="estimate-line">
                        <span>Subtotal</span>
                        <span id="estSubtotal">₱0.00</span>
                    </div>
                    <div class="estimate-total">
                        <span>Estimated total</span>
                        <span id="estTotal">₱0.00</span>
                    </div>
                    <div class="estimate-line mt-2 mb-0">
                        <span>Downpayment</span>
                        <span id="estDownpayment">₱0.00</span>
                    </div>
                </div>
                <div class="estimate-foot">
                    <div class="note-box">
                        <i class="bi bi-shield-check me-1"></i> This is an estimate. The studio confirms the final amount after reviewing your request.
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <script type="application/json" id="wizardData">{!! json_encode($wizard, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endsection
