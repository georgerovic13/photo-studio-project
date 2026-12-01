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
