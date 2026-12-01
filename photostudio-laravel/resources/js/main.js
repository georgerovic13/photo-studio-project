/**
 * Shared UI behaviour: confirm modal, tooltips, submit states, copy, print.
 */
document.addEventListener('DOMContentLoaded', () => {
    initConfirmDialog();
    initTooltips();
    initAutoDismiss();
    initLoadingButtons();
    initCopyButtons();
    initPrintButtons();
    initPaymentPreview();
    initPasswordToggles();

    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (!button || button.dataset.loading === 'true') return;

            button.dataset.loading = 'true';
            const label = button.dataset.loadingLabel || 'Saving…';
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>${label}</span>`;
        });
    });
});

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const inputId = toggle.getAttribute('aria-controls');
        const input = inputId ? document.getElementById(inputId) : null;
        const icon = toggle.querySelector('i');

        if (!(input instanceof HTMLInputElement) || !icon) {
            throw new Error('Password toggle is missing its input or icon.');
        }

        toggle.addEventListener('mousedown', (event) => {
            event.preventDefault();
        });

        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'text';
            const selectionStart = input.selectionStart;
            const selectionEnd = input.selectionEnd;
            const selectionDirection = input.selectionDirection;

            input.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            toggle.setAttribute('aria-pressed', String(!isVisible));
            icon.classList.toggle('bi-eye', isVisible);
            icon.classList.toggle('bi-eye-slash', !isVisible);
            input.focus({ preventScroll: true });

            if (selectionStart !== null && selectionEnd !== null) {
                input.setSelectionRange(selectionStart, selectionEnd, selectionDirection ?? undefined);
            }
        });
    });
}

function initConfirmDialog() {
    const modalEl = document.getElementById('confirmModal');
    if (!modalEl) return;

    const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    const titleEl = modalEl.querySelector('[data-confirm-title]');
    const messageEl = modalEl.querySelector('[data-confirm-message]');
    const confirmButton = modalEl.querySelector('[data-confirm-accept]');
    let pendingAction = null;

    const ask = ({ title, message, label, variant }, action) => {
        titleEl.textContent = title || 'Please confirm';
        messageEl.textContent = message || 'Are you sure you want to continue?';
        confirmButton.textContent = label || 'Confirm';
        confirmButton.className = `btn btn-${variant || 'danger'}`;
        pendingAction = action;
        modal.show();
    };

    confirmButton.addEventListener('click', () => {
        const action = pendingAction;
        pendingAction = null;
        modal.hide();
        if (action) action();
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
        pendingAction = null;
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                form.dataset.confirmed = 'false';
                return;
            }

            event.preventDefault();
            ask(
                {
                    title: form.dataset.confirmTitle,
                    message: form.dataset.confirm,
                    label: form.dataset.confirmButton,
                    variant: form.dataset.confirmVariant,
                },
                () => {
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                }
            );
        });
    });

    document.querySelectorAll('a[data-confirm]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            ask(
                {
                    title: link.dataset.confirmTitle,
                    message: link.dataset.confirm,
                    label: link.dataset.confirmButton,
                    variant: link.dataset.confirmVariant,
                },
                () => {
                    window.location.href = link.href;
                }
            );
        });
    });
}

function initTooltips() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        window.bootstrap.Tooltip.getOrCreateInstance(el);
    });
}

function initAutoDismiss() {
    document.querySelectorAll('[data-autodismiss]').forEach((alert) => {
        window.setTimeout(() => {
            const instance = window.bootstrap.Alert.getOrCreateInstance(alert);
            instance.close();
        }, Number(alert.dataset.autodismiss) || 6500);
    });
}

function initLoadingButtons() {
    document.querySelectorAll('[data-submit-once]').forEach((button) => {
        button.addEventListener('click', () => {
            if (button.form && button.form.dataset.loading !== undefined) return;
            window.setTimeout(() => {
                button.disabled = true;
            }, 0);
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                const original = button.innerHTML;
                button.innerHTML = '<i class="bi bi-check2"></i> Copied';
                window.setTimeout(() => {
                    button.innerHTML = original;
                }, 1800);
            } catch (error) {
                // Clipboard is unavailable; leave the button unchanged.
            }
        });
    });
}

function initPrintButtons() {
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
}

function initPaymentPreview() {
    const select = document.getElementById('paymentBooking');
    if (!select) return;

    const amount = document.getElementById('paymentAmount');
    const balance = document.getElementById('paymentBalancePreview');
    const summary = document.getElementById('paymentBookingSummary');

    const update = () => {
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) {
            if (balance) balance.textContent = 'Select a booking to see the balance.';
            if (summary) summary.textContent = '';
            return;
        }

        const remaining = option.dataset.balance || '0.00';
        if (balance) balance.textContent = `Remaining balance: ₱${Number(remaining).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
        if (summary) summary.textContent = option.dataset.summary || '';
        if (amount && (!amount.value || amount.dataset.autofilled === 'true')) {
            amount.value = remaining;
            amount.dataset.autofilled = 'true';
        }
    };

    select.addEventListener('change', update);
    update();
}
