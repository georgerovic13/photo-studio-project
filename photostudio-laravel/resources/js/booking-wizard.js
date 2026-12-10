/**
 * Booking wizard: step navigation, live estimate, availability slots.
 * Client-side prices are display-only — the server recalculates every total.
 */
const root = document.getElementById('bookingWizard');

if (root) {
    initBookingWizard(root);
}

function initBookingWizard(root) {
    const dataEl = document.getElementById('wizardData');
    const form = document.getElementById('bookingForm');

    if (!dataEl || !form) return;

    const data = JSON.parse(dataEl.textContent);
    const services = data.services;
    const packages = data.packages;
    const settings = data.settings;

    const typeInputs = [...form.querySelectorAll('input[name="booking_type"]')];
    const packageSection = document.getElementById('packageSection');
    const servicesSection = document.getElementById('servicesSection');
    const servicesHeading = document.getElementById('servicesHeading');
    const servicesHelp = document.getElementById('servicesHelp');
    const packageRadios = [...form.querySelectorAll('input[name="package_id"]')];
    const dateInput = document.getElementById('datePicker');
    const sessionDateInput = document.getElementById('sessionDate');
    const startTimeInput = document.getElementById('startTime');
    const slotGrid = document.getElementById('slotGrid');
    const slotMessage = document.getElementById('slotMessage');
    const slotLoading = document.getElementById('slotLoading');
    const selectedSlotLabel = document.getElementById('selectedSlotLabel');
    const errorBox = document.getElementById('wizardError');
    const dateHelp = document.getElementById('dateHelp');
    const nextButton = form.querySelector('[data-wizard-next]');
    const backButton = form.querySelector('[data-wizard-back]');
    const submitButton = form.querySelector('#wizardSubmit');
    const stepperButtons = [...root.querySelectorAll('.wizard-step')];
    const panes = [...root.querySelectorAll('.wizard-pane')];

    const estimate = {
        type: document.getElementById('estType'),
        packageRow: document.getElementById('estPackageRow'),
        packageName: document.getElementById('estPackage'),
        servicesList: document.getElementById('estServices'),
        duration: document.getElementById('estDuration'),
        sessionTime: document.getElementById('estSessionTime'),
        subtotal: document.getElementById('estSubtotal'),
        total: document.getElementById('estTotal'),
        downpayment: document.getElementById('estDownpayment'),
    };

    const review = {
        type: document.getElementById('reviewType'),
        package: document.getElementById('reviewPackage'),
        services: document.getElementById('reviewServices'),
        duration: document.getElementById('reviewDuration'),
        date: document.getElementById('reviewDate'),
        time: document.getElementById('reviewTime'),
        total: document.getElementById('reviewTotal'),
        downpayment: document.getElementById('reviewDownpayment'),
    };

    const defaultPackageId = packageRadios.find((radio) => radio.checked)?.value || null;
    const initialType = typeInputs.find((input) => input.checked)?.value || 'as_is';
    const initialServiceQuantities = {};
    form.querySelectorAll('[data-service-qty]').forEach((input) => {
        const qty = Number(input.value) || 0;
        if (qty > 0) {
            initialServiceQuantities[input.dataset.id] = qty;
        }
    });

    const state = {
        step: 1,
        maxVisited: 1,
        date: sessionDateInput.value || '',
        time: startTimeInput.value || '',
        slotsKey: '',
        activeType: initialType,
        selections: {
            as_is: {
                packageId: defaultPackageId,
                services: {},
            },
            custom: {
                packageId: defaultPackageId,
                services: initialType === 'custom' ? { ...initialServiceQuantities } : {},
            },
            build_your_own: {
                packageId: null,
                services: initialType === 'build_your_own' ? { ...initialServiceQuantities } : {},
            },
        },
    };

    let flatpickrInstance = null;
    let slotTimer = null;
    let availabilityRequest = null;
    let availabilityRequestId = 0;

    const money = (value) =>
        '₱' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const durationLabel = (minutes) => {
        minutes = Math.max(0, Number(minutes));
        if (minutes < 60) return `${minutes} min`;
        const hours = Math.floor(minutes / 60);
        const rest = minutes % 60;
        return rest === 0 ? `${hours} hr` : `${hours} hr ${rest} min`;
    };

    const currentType = () => typeInputs.find((input) => input.checked)?.value || 'as_is';
    const currentPackage = () => {
        const checked = packageRadios.find((radio) => radio.checked);
        if (!checked) return null;
        return packages.find((pkg) => String(pkg.id) === String(checked.value)) || null;
    };

    const quantities = () => {
        const result = {};
        form.querySelectorAll('[data-service-qty]').forEach((input) => {
            const quantity = Number(input.value) || 0;
            if (quantity > 0) result[input.dataset.id] = quantity;
        });
        return result;
    };

    const quote = () => {
        const type = currentType();
        const pkg = currentPackage();
        const selected = quantities();

        let subtotal = 0;
        let duration = 0;
        const lines = [];

        if (type !== 'build_your_own' && pkg) {
            subtotal += Number(pkg.price);
            duration += Number(pkg.duration);
        }

        if (type !== 'as_is') {
            Object.entries(selected).forEach(([id, quantity]) => {
                const service = services[id];
                if (!service) return;
                const line = Number(service.price) * quantity;
                subtotal += line;
                const addedDuration = Number(service.duration) * quantity;
                duration += addedDuration;
                lines.push({ name: service.name, quantity, line, duration: addedDuration });
            });
        }

        if (type === 'build_your_own') {
            duration = Math.max(60, duration);
        }

        return { type, pkg, subtotal, duration, lines, total: subtotal };
    };

    const updateEstimate = () => {
        const current = quote();
        const pkg = current.pkg;

        const typeLabels = {
            as_is: 'Book as Is',
            custom: 'Customize Package',
            build_your_own: 'Build Your Own',
        };

        estimate.type.textContent = typeLabels[current.type];

        if (current.type === 'build_your_own' || !pkg) {
            estimate.packageRow.classList.add('d-none');
        } else {
            estimate.packageRow.classList.remove('d-none');
            estimate.packageName.textContent = pkg.name;
        }

        estimate.servicesList.innerHTML = '';
        if (current.lines.length === 0) {
            const li = document.createElement('li');
            li.className = 'text-muted-ink';
            li.textContent = current.type === 'as_is' ? 'Package inclusions only' : 'No add-ons selected yet';
            estimate.servicesList.appendChild(li);
        } else {
            current.lines.forEach((line) => {
                const li = document.createElement('li');
                const label = document.createElement('span');
                const addedTime = line.duration > 0
                    ? ` · +${durationLabel(line.duration)}`
                    : ' · No added time';
                label.textContent = `${line.quantity} × ${line.name}${addedTime}`;
                const amount = document.createElement('span');
                amount.textContent = money(line.line);
                li.append(label, amount);
                estimate.servicesList.appendChild(li);
            });
        }

        estimate.duration.textContent = `${durationLabel(current.duration)} (${current.duration} min)`;
        estimate.sessionTime.textContent = state.time
            ? `${formatTime(state.time)} – ${formatTime(endTime(state.time, current.duration))}`
            : 'Choose a start time';
        estimate.subtotal.textContent = money(current.subtotal);
        estimate.total.textContent = money(current.total);
        estimate.downpayment.textContent = money(Math.ceil((current.total * settings.downpayment) / 100));

        updateReview(current);
        updateStepper();
    };

    const updateReview = (current) => {
        const typeLabels = {
            as_is: 'Book as Is',
            custom: 'Customize Package',
            build_your_own: 'Build Your Own',
        };

        review.type.textContent = typeLabels[current.type];
        review.package.textContent = current.type === 'build_your_own'
            ? 'Built from individual services'
            : (current.pkg?.name || 'Not selected');

        review.services.innerHTML = '';
        if (current.lines.length === 0) {
            const li = document.createElement('li');
            li.textContent = current.type === 'as_is' ? 'Included package services' : 'None';
            review.services.appendChild(li);
        } else {
            current.lines.forEach((line) => {
                const li = document.createElement('li');
                li.textContent = `${line.quantity} × ${line.name} — ${money(line.line)}`;
                review.services.appendChild(li);
            });
        }

        review.duration.textContent = durationLabel(current.duration);

        if (state.date) {
            const date = new Date(`${state.date}T00:00:00`);
            review.date.textContent = date.toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            });
        } else {
            review.date.textContent = 'Choose a date';
        }

        review.time.textContent = state.time
            ? `${formatTime(state.time)} – ${formatTime(endTime(state.time, current.duration))}`
            : 'Choose a start time';
        review.total.textContent = money(current.total);
        review.downpayment.textContent = money(Math.ceil((current.total * settings.downpayment) / 100));
    };

    const formatTime = (value) => {
        const [hour, minute] = String(value).split(':').map(Number);
        const period = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${String(minute || 0).padStart(2, '0')} ${period}`;
    };

    const endTime = (startTime, duration) => {
        const [hour, minute] = String(startTime).split(':').map(Number);
        const totalMinutes = hour * 60 + minute + Number(duration);
        return `${String(Math.floor(totalMinutes / 60)).padStart(2, '0')}:${String(totalMinutes % 60).padStart(2, '0')}`;
    };

    const updateStepper = () => {
        stepperButtons.forEach((button) => {
            const step = Number(button.dataset.step);
            button.classList.toggle('is-active', step === state.step);
            button.classList.toggle('is-complete', step < state.step);
            button.disabled = step > state.maxVisited && step !== state.step;
            button.setAttribute('aria-current', step === state.step ? 'step' : 'false');
        });
    };

    const showError = (message) => {
        if (!errorBox) return;
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const clearError = () => {
        if (errorBox) errorBox.classList.add('d-none');
    };

    const validateStep = (step, { silent = false } = {}) => {
        const type = currentType();

        if (step === 1) {
            if (type !== 'build_your_own' && !currentPackage()) {
                if (!silent) showError('Choose a package to continue, or switch to Build Your Own.');
                return false;
            }
        }

        if (step === 2) {
            if (type === 'build_your_own' && Object.keys(quantities()).length === 0) {
                if (!silent) showError('Choose at least one service to build your own session.');
                return false;
            }
        }

        if (step === 3) {
            if (!state.date) {
                if (!silent) showError('Pick a session date.');
                return false;
            }
            if (!state.time) {
                if (!silent) showError('Pick an available start time.');
                return false;
            }
        }

        clearError();
        return true;
    };

    const goTo = (step) => {
        if (step > state.step + 1) return;

        if (step > state.step) {
            if (!validateStep(state.step)) return;
            state.maxVisited = Math.max(state.maxVisited, step);
        }

        state.step = Math.min(4, Math.max(1, step));
        panes.forEach((pane) => {
            const isActive = Number(pane.dataset.pane) === state.step;
            pane.classList.toggle('is-active', isActive);
            pane.hidden = !isActive;
        });

        nextButton.classList.toggle('d-none', state.step === 4);
        submitButton.classList.toggle('d-none', state.step !== 4);
        backButton.classList.toggle('invisible', state.step === 1);

        if (state.step === 3) {
            loadSlots();
        }

        updateStepper();
        updateEstimate();

        root.querySelector('.wizard-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const saveCurrentTypeSelections = () => {
        const type = state.activeType;
        if (!state.selections[type]) return;
        state.selections[type].packageId = type === 'build_your_own'
            ? null
            : (packageRadios.find((radio) => radio.checked)?.value || null);
        state.selections[type].services = type === 'as_is' ? {} : quantities();
    };

    const applyTypeSelections = (type) => {
        const selection = state.selections[type] || { packageId: null, services: {} };

        if (type !== 'build_your_own') {
            const targetPkgId = selection.packageId || defaultPackageId;
            packageRadios.forEach((radio) => {
                radio.checked = targetPkgId !== null && String(radio.value) === String(targetPkgId);
            });
        }

        const serviceQuantities = type === 'as_is' ? {} : (selection.services || {});
        form.querySelectorAll('[data-service-qty]').forEach((input) => {
            const qty = serviceQuantities[input.dataset.id] ?? 0;
            clampQuantity(input, qty);
        });
    };

    const syncTypeSections = () => {
        const type = currentType();

        if (type !== state.activeType) {
            saveCurrentTypeSelections();
            state.activeType = type;
            state.slotsKey = '';
            clearError();
        }

        applyTypeSelections(type);

        if (type === 'build_your_own') {
            packageSection?.classList.add('d-none');
            servicesSection?.classList.remove('d-none');
            if (servicesHeading) servicesHeading.textContent = 'Choose your services';
            if (servicesHelp) servicesHelp.textContent = 'Select at least one service. Your session lasts at least 60 minutes.';
        } else {
            packageSection?.classList.remove('d-none');
            servicesSection?.classList.toggle('d-none', type === 'as_is');
            if (servicesHeading) servicesHeading.textContent = 'Add extra services';
            if (servicesHelp) servicesHelp.textContent = 'Optional. Add anything that makes the session yours — prices update instantly.';
            if (type === 'as_is') {
                if (servicesHeading) servicesHeading.textContent = 'Package inclusions';
            }
        }

        updateEstimate();
        scheduleSlotReload();
    };

    const clampQuantity = (input, value) => {
        const max = Number(input.dataset.max) || 1;
        const quantity = Math.max(0, Math.min(max, Number(value) || 0));
        input.value = quantity;

        const row = input.closest('.service-picker-row');
        row?.classList.toggle('is-selected', quantity > 0);

        return quantity;
    };

    form.querySelectorAll('[data-qty-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = form.querySelector(`[data-service-qty][data-id="${button.dataset.id}"]`);
            if (!input) return;
            const delta = Number(button.dataset.qtyAction);
            clampQuantity(input, (Number(input.value) || 0) + delta);
            saveCurrentTypeSelections();
            updateEstimate();
            scheduleSlotReload();
        });
    });

    form.querySelectorAll('[data-service-qty]').forEach((input) => {
        input.addEventListener('input', () => {
            clampQuantity(input, input.value);
            saveCurrentTypeSelections();
            updateEstimate();
            scheduleSlotReload();
        });
        input.addEventListener('change', () => {
            clampQuantity(input, input.value);
            saveCurrentTypeSelections();
            updateEstimate();
            scheduleSlotReload();
        });
    });

    typeInputs.forEach((input) => input.addEventListener('change', syncTypeSections));
    packageRadios.forEach((input) => input.addEventListener('change', () => {
        saveCurrentTypeSelections();
        updateEstimate();
        scheduleSlotReload();
    }));

    nextButton?.addEventListener('click', () => goTo(state.step + 1));
    backButton?.addEventListener('click', () => goTo(state.step - 1));
    stepperButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const target = Number(button.dataset.step);
            if (target < state.step) {
                goTo(target);
            } else if (target === state.step + 1) {
                goTo(target);
            }
        });
    });

    const slotButton = (slot) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'slot-btn';
        button.textContent = slot.label;
        button.disabled = !slot.available;
        button.dataset.time = slot.time;
        button.title = slot.available ? `Choose ${slot.label}` : `${slot.label} is unavailable`;

        if (state.time === slot.time && slot.available) {
            button.classList.add('is-selected');
        }

        button.addEventListener('click', () => {
            state.time = slot.time;
            startTimeInput.value = slot.time;
            slotGrid.querySelectorAll('.slot-btn').forEach((btn) => btn.classList.remove('is-selected'));
            button.classList.add('is-selected');
            if (selectedSlotLabel) selectedSlotLabel.textContent = slot.label;
            updateEstimate();
            clearError();
        });

        return button;
    };

    const renderSlots = (payload) => {
        slotGrid.innerHTML = '';
        const selectedUnavailable = Boolean(
            state.time && !payload.slots?.some((slot) => slot.time === state.time && slot.available)
        );

        if (selectedUnavailable) {
            state.time = '';
            startTimeInput.value = '';
            if (selectedSlotLabel) selectedSlotLabel.textContent = '';
        }

        if (!payload.slots || payload.slots.length === 0) {
            slotMessage.textContent = selectedUnavailable
                ? 'Your selected start time is no longer available. Choose another date or time.'
                : (payload.message || 'No slots are available for this date.');
            slotMessage.classList.remove('d-none');
            return;
        }

        payload.slots.forEach((slot) => slotGrid.appendChild(slotButton(slot)));

        if (selectedUnavailable) {
            slotMessage.textContent = 'Your selected start time is no longer available. Choose another time.';
            slotMessage.classList.remove('d-none');
        } else {
            slotMessage.classList.add('d-none');
        }
    };

    const loadSlots = async () => {
        if (!state.date) {
            availabilityRequest?.abort();
            availabilityRequest = null;
            availabilityRequestId++;
            state.slotsKey = '';
            slotGrid.innerHTML = '';
            slotMessage.textContent = 'Pick a date to see available start times.';
            slotMessage.classList.remove('d-none');
            slotLoading.classList.add('d-none');
            return;
        }

        const current = quote();
        const duration = Math.max(30, current.duration || 60);
        const key = `${state.date}:${duration}`;

        if (state.slotsKey === key && slotGrid.children.length > 0) return;

        availabilityRequest?.abort();
        const requestId = ++availabilityRequestId;
        const controller = new AbortController();
        availabilityRequest = controller;
        slotLoading.classList.remove('d-none');
        slotMessage.classList.add('d-none');

        try {
            const url = new URL(root.dataset.availabilityUrl, window.location.origin);
            url.searchParams.set('date', state.date);
            url.searchParams.set('duration', duration);

            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            });

            if (!response.ok) throw new Error('Availability could not be loaded.');

            const payload = await response.json();
            if (requestId !== availabilityRequestId) return;
            state.slotsKey = key;
            renderSlots(payload);
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== availabilityRequestId) return;
            slotGrid.innerHTML = '';
            slotMessage.textContent = 'We could not load availability. Please try again.';
            slotMessage.classList.remove('d-none');
        } finally {
            if (requestId === availabilityRequestId) {
                availabilityRequest = null;
                slotLoading.classList.add('d-none');
            }
        }
    };

    const scheduleSlotReload = () => {
        if (state.step !== 3) return;
        window.clearTimeout(slotTimer);
        slotTimer = window.setTimeout(() => {
            state.slotsKey = '';
            loadSlots();
        }, 250);
    };

    const initDatePicker = () => {
        const today = new Date();
        const minDate = new Date(today);
        minDate.setDate(minDate.getDate() + Number(settings.lead));
        const maxDate = new Date(today);
        maxDate.setDate(maxDate.getDate() + Number(settings.advance));

        let initialDate = state.date || data.defaults.date;

        const isOpenDay = (value) => {
            const date = new Date(`${value}T00:00:00`);
            return settings.availableDays.includes(date.getDay());
        };

        if (!isOpenDay(initialDate)) {
            const next = new Date(`${initialDate}T00:00:00`);
            for (let i = 0; i < 14; i++) {
                next.setDate(next.getDate() + 1);
                const candidate = next.toISOString().slice(0, 10);
                if (isOpenDay(candidate)) {
                    initialDate = candidate;
                    break;
                }
            }
        }

        state.date = initialDate;
        sessionDateInput.value = initialDate;

        if (dateHelp) {
            dateHelp.textContent = `Open ${settings.availableDays.length} days a week · ${settings.open} to ${settings.close} · ${settings.interval}-minute slots`;
        }

        if (window.flatpickr) return initFlatpickr();

        import('flatpickr').then((module) => {
            window.flatpickr = module.default;
            import('flatpickr/dist/flatpickr.min.css');
            initFlatpickr();
        });

        function initFlatpickr() {
            flatpickrInstance = window.flatpickr(dateInput, {
                minDate,
                maxDate,
                defaultDate: initialDate,
                dateFormat: 'Y-m-d',
                disable: [(date) => !settings.availableDays.includes(date.getDay())],
                onChange: (selectedDates, dateStr) => {
                    state.date = dateStr;
                    sessionDateInput.value = dateStr;
                    state.time = '';
                    startTimeInput.value = '';
                    if (selectedSlotLabel) selectedSlotLabel.textContent = '';
                    state.slotsKey = '';
                    updateEstimate();
                    loadSlots();
                },
            });
        }
    };

    form.addEventListener('submit', (event) => {
        const steps = [1, 2, 3];
        for (const step of steps) {
            if (!validateStep(step, { silent: true })) {
                event.preventDefault();
                state.maxVisited = Math.max(state.maxVisited, step);
                goTo(step);
                validateStep(step);
                return;
            }
        }

        if (!state.date || !state.time) {
            event.preventDefault();
            goTo(3);
            showError('Pick a session date and an available start time before submitting.');
            return;
        }

        sessionDateInput.value = state.date;
        startTimeInput.value = state.time;

        const button = submitButton;
        if (button && button.dataset.loading !== 'true') {
            button.dataset.loading = 'true';
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Submitting…';
        }
    });

    document.querySelectorAll('[data-pane-jump]').forEach((button) => {
        button.addEventListener('click', () => goTo(Number(button.dataset.paneJump)));
    });

    initDatePicker();

    // Restore step 1 and use any server-returned values.
    if (startTimeInput.value) {
        state.time = startTimeInput.value;
    }

    if (sessionDateInput.value) {
        state.date = sessionDateInput.value;
    }

    syncTypeSections();
    updateEstimate();
    goTo(1);

    if (dateInput.value) {
        state.date = dateInput.value;
        sessionDateInput.value = dateInput.value;
    }

    updateReview(quote());
}
