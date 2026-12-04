import * as bootstrap from 'bootstrap';
import 'bootstrap-icons/font/bootstrap-icons.css';
import './main';

window.bootstrap = bootstrap;

if (document.getElementById('bookingWizard')) {
    import('./booking-wizard');
}

if (document.getElementById('studioCalendar')) {
    import('./calendar');
}

if (document.querySelector('[data-passkey-login], [data-passkey-register]')) {
    import('./passkeys');
}

if (document.querySelector('[data-two-factor-setup], [data-recovery-codes]')) {
    import('./account-security');
}

if (document.querySelector('[data-two-factor-toggle]')) {
    import('./two-factor-challenge');
}
