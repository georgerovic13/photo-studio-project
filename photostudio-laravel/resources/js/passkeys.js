import { Passkeys } from '@laravel/passkeys';

const loginButton = document.querySelector('[data-passkey-login]');
const registerButton = document.querySelector('[data-passkey-register]');
const errorMessage = document.querySelector('[data-passkey-error]') ?? document.querySelector('[data-security-error]');
const unsupportedMessage = document.querySelector('[data-passkey-unsupported]');
const successMessage = document.querySelector('[data-security-success]');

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
    if (registerButton) registerButton.disabled = true;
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

registerButton?.addEventListener('click', async () => {
    const nameInput = document.querySelector('[data-passkey-name]');
    const name = nameInput instanceof HTMLInputElement ? nameInput.value.trim() : '';

    if (!name) {
        showMessage(errorMessage, 'Enter a name for this passkey.');
        if (nameInput instanceof HTMLInputElement) nameInput.focus();
        return;
    }

    registerButton.disabled = true;
    registerButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Adding passkey…';
    errorMessage.hidden = true;

    try {
        const response = await Passkeys.register({ name });

        if (!response.id) {
            throw new Error('The passkey was registered but no passkey record was returned.');
        }

        showMessage(successMessage, 'Passkey added successfully.', 'success');
        window.setTimeout(() => window.location.reload(), 900);
    } catch (error) {
        showMessage(errorMessage, errorText(error));
        registerButton.disabled = false;
        registerButton.innerHTML = '<i class="bi bi-plus-lg"></i> Add passkey';
    }
});


