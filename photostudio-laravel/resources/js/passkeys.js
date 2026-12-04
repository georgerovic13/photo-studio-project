import { Passkeys } from '@laravel/passkeys';

const loginButton = document.querySelector('[data-passkey-login]');
const errorMessage = document.querySelector('[data-passkey-error]');
const unsupportedMessage = document.querySelector('[data-passkey-unsupported]');

function showMessage(element, message, type = 'danger') {
    if (!element) return;

    element.className = `alert alert-${type} mt-3 mb-0`;
    element.textContent = message;
    element.hidden = false;
}

function errorText(error) {
    return error instanceof Error ? error.message : 'The passkey request failed. Please try again.';
}

if (!Passkeys.isSupported()) {
    if (loginButton) loginButton.hidden = true;
    if (unsupportedMessage) unsupportedMessage.hidden = false;
}

loginButton?.addEventListener('click', async () => {
    loginButton.disabled = true;
    loginButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Authenticating…';
    errorMessage.hidden = true;

    try {
        const response = await Passkeys.verify();

        if (!response.redirect) {
            throw new Error('Passkey sign-in completed without a redirect destination.');
        }

        window.location.assign(response.redirect);
    } catch (error) {
        showMessage(errorMessage, errorText(error));
        loginButton.disabled = false;
        loginButton.innerHTML = '<i class="bi bi-fingerprint"></i> Sign in with a passkey';
    }
});

