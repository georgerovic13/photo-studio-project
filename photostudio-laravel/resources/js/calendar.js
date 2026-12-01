import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';

const el = document.getElementById('studioCalendar');

if (el) {
    const modalElement = document.getElementById('blockModal');
    const blockModal = modalElement ? window.bootstrap.Modal.getOrCreateInstance(modalElement) : null;
    const dateField = document.getElementById('blockDate');
    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        initialView: 'dayGridMonth',
        height: 'auto',
        firstDay: 1,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay',
        },
        buttonText: {
            today: 'Today',
            month: 'Month',
            week: 'Week',
            day: 'Day',
        },
        events: el.dataset.eventsUrl,
        eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
        slotLabelFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
        eventClick: (info) => {
            if (info.event.url) {
                info.jsEvent.preventDefault();
                window.location.href = info.event.url;
            }
        },
        dateClick: (info) => {
            if (!blockModal) return;
            dateField.value = info.dateStr;
            blockModal.show();
        },
        datesSet: () => {},
    });

    calendar.render();

    document.querySelectorAll('[data-open-block-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            if (dateField.dateValue) {
                dateField.value = dateField.dateValue;
            }
            blockModal?.show();
        });
    });
}
