const setup = document.querySelector('[data-two-factor-setup]');
const showSetupButton = document.querySelector('[data-show-two-factor-setup]');
const setupDetails = document.querySelector('[data-two-factor-setup-details]');
const recoveryButton = document.querySelector('[data-recovery-codes]');
const errorMessage = document.querySelector('[data-security-error]');

function showError(message) {
    if (!errorMessage) return;

    errorMessage.textContent = message;
    errorMessage.hidden = false;
}

async function getJson(url) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (response.redirected) {
        window.location.assign(response.url);
        return null;
    }

    if (!response.ok) {
        throw new Error(`The security information could not be loaded (${response.status}).`);
    }

    return response.json();
}

showSetupButton?.addEventListener('click', async () => {
    if (!(setup instanceof HTMLElement) || !(setupDetails instanceof HTMLElement)) return;

    showSetupButton.disabled = true;
    errorMessage.hidden = true;

    try {
        const [qr, secret] = await Promise.all([
            getJson(setup.dataset.qrUrl),
            getJson(setup.dataset.secretUrl),
        ]);

        if (!qr || !secret) return;

        if (typeof qr.svg !== 'string' || typeof secret.secretKey !== 'string') {
            throw new Error('The authenticator setup response was incomplete.');
        }

        const qrImage = document.querySelector('[data-two-factor-qr]');
        const secretKey = document.querySelector('[data-two-factor-secret]');

        if (!(qrImage instanceof HTMLImageElement) || !(secretKey instanceof HTMLElement)) {
            throw new Error('The authenticator setup panel is unavailable.');
        }

        const imageUrl = URL.createObjectURL(new Blob([qr.svg], { type: 'image/svg+xml' }));
        qrImage.src = imageUrl;
        qrImage.onload = () => URL.revokeObjectURL(imageUrl);
        secretKey.textContent = secret.secretKey;
        setupDetails.hidden = false;
    } catch (error) {
        showError(error instanceof Error ? error.message : 'The authenticator setup could not be loaded.');
    } finally {
        showSetupButton.disabled = false;
    }
});

recoveryButton?.addEventListener('click', async () => {
    const recoveryList = document.querySelector('[data-recovery-code-list]');
    if (!(recoveryList instanceof HTMLElement)) return;

    recoveryButton.disabled = true;
    errorMessage.hidden = true;

    try {
        const codes = await getJson(recoveryButton.dataset.recoveryCodesUrl);
        if (!Array.isArray(codes) || !codes.every((code) => typeof code === 'string')) {
            throw new Error('The recovery-code response was invalid.');
        }

        recoveryList.replaceChildren();

        codes.forEach((code) => {
            const item = document.createElement('li');
            item.textContent = code;
            recoveryList.append(item);
        });

        recoveryList.hidden = false;
    } catch (error) {
        showError(error instanceof Error ? error.message : 'The recovery codes could not be loaded.');
    } finally {
        recoveryButton.disabled = false;
    }
});
