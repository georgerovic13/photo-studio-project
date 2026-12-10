import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';

const el = document.getElementById('studioCalendar');

if (el) {
    const modalElement = document.getElementById('blockModal');
    const blockModal = modalElement ? window.bootstrap.Modal.getOrCreateInstance(modalElement) : null;
    const dateField = document.getElementById('blockDate');
    const dayEventsPanel = document.getElementById('calendarDayEvents');
    const dayEventsTitle = document.getElementById('calendarDayEventsTitle');
    const dayEventsList = document.getElementById('calendarDayEventsList');
    const mobileCalendar = window.matchMedia('(max-width: 768px)');
    let selectedCalendarDate = null;

    const renderDayEvents = (dateString) => {
        const selectedDate = dateString.slice(0, 10);
        selectedCalendarDate = selectedDate;
        el.querySelectorAll('.fc-daygrid-day.fc-day-selected').forEach((dayCell) => {
            dayCell.classList.remove('fc-day-selected');
        });
        el.querySelector(`.fc-daygrid-day[data-date="${selectedDate}"]`)?.classList.add('fc-day-selected');
        const date = new Date(`${selectedDate}T12:00:00`);
        dayEventsTitle.textContent = date.toLocaleDateString(undefined, {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            year: 'numeric',
        });
        dayEventsList.replaceChildren();

        const events = calendar.getEvents().filter((event) => event.startStr.slice(0, 10) === selectedDate);

        if (events.length === 0) {
            const emptyItem = document.createElement('li');
            emptyItem.className = 'small text-muted';
            emptyItem.textContent = 'No events scheduled for this day.';
            dayEventsList.append(emptyItem);
        } else {
            events.forEach((event) => {
                const item = document.createElement('li');
                item.className = 'calendar-day-event';
                const content = event.url ? document.createElement('a') : document.createElement('span');

                if (event.url) {
                    content.href = event.url;
                }

                const startTime = event.allDay || !event.start
                    ? ''
                    : `${event.start.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} · `;
                content.textContent = `${startTime}${event.title}`;
                item.append(content);
                dayEventsList.append(item);
            });
        }

        dayEventsPanel.hidden = false;
    };

    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        initialView: mobileCalendar.matches ? 'timeGridDay' : 'dayGridMonth',
        height: 'auto',
        firstDay: 1,
        longPressDelay: 0,
        selectLongPressDelay: 0,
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
        eventDisplay: 'block',
        eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
        slotLabelFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
        eventContent: (info) => {
            if (!mobileCalendar.matches || info.view.type !== 'dayGridMonth') {
                return true;
            }

            const dot = document.createElement('span');
            dot.className = 'mobile-calendar-event-dot';
            dot.style.backgroundColor = info.event.backgroundColor || info.event.borderColor || '#9c7638';
            dot.setAttribute('aria-hidden', 'true');

            return { domNodes: [dot] };
        },
        eventDidMount: (info) => {
            if (mobileCalendar.matches && info.view.type === 'dayGridMonth') {
                info.el.setAttribute('aria-label', info.event.title);
            }
        },
        eventClick: (info) => {
            if (info.event.url) {
                info.jsEvent.preventDefault();
                window.location.href = info.event.url;
            }
        },
        dateClick: (info) => {
            const selectedDate = info.dateStr.slice(0, 10);

            if (mobileCalendar.matches) {
                if (dateField) {
                    dateField.value = selectedDate;
                }
                renderDayEvents(selectedDate);
                return;
            }

            if (!blockModal || !dateField) return;
            dateField.value = selectedDate;
            blockModal.show();
        },
    });

    calendar.render();

    mobileCalendar.addEventListener('change', (event) => {
        calendar.changeView(event.matches ? 'timeGridDay' : 'dayGridMonth');
        dayEventsPanel.hidden = true;
        selectedCalendarDate = null;
    });

    dayEventsPanel.querySelector('[data-calendar-day-add-block]')?.addEventListener('click', () => {
        if (dateField && selectedCalendarDate) {
            dateField.value = selectedCalendarDate;
        }
        blockModal?.show();
    });

    document.querySelectorAll('[data-open-block-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            if (dateField.dateValue) {
                dateField.value = dateField.dateValue;
            }
            blockModal?.show();
        });
    });
}
