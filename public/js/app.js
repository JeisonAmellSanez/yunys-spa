function printSection(section) {
    document.body.dataset.print = section;
    window.print();
}

document.querySelectorAll('[data-worker-filter-form]').forEach(function (form) {
    var service = form.querySelector('[data-service-category-select]');
    var worker = form.querySelector('[data-worker-specialties-select]');
    if (!service || !worker) {
        return;
    }

    function filterWorkers() {
        var selectedService = service.options[service.selectedIndex];
        var category = selectedService ? selectedService.dataset.category || '' : '';
        Array.prototype.forEach.call(worker.options, function (option) {
            if (!option.value) {
                option.hidden = false;
                option.disabled = false;
                return;
            }
            var specialties = JSON.parse(option.dataset.specialties || '[]');
            var eligible = category !== '' && specialties.indexOf(category) !== -1;
            option.hidden = !eligible;
            option.disabled = !eligible;
            if (!eligible && option.selected) {
                worker.value = '';
            }
        });
    }

    service.addEventListener('change', filterWorkers);
    filterWorkers();
});

var publicBookingForm = document.querySelector('[data-public-booking-form]');
if (publicBookingForm) {
    var publicBookingService = publicBookingForm.querySelector('[data-service-category-select]');
    if (publicBookingService) {
        document.querySelectorAll('[data-book-service]').forEach(function (button) {
            button.addEventListener('click', function () {
                publicBookingService.value = button.dataset.bookService;
                publicBookingService.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }
}

document.querySelectorAll('[data-user-creation-form]').forEach(function (form) {
    var role = form.querySelector('[data-account-role]');
    var fields = form.querySelector('[data-worker-fields]');
    if (!role || !fields) {
        return;
    }
    var controls = fields.querySelectorAll('select, input');
    function toggleSpecialties() {
        var isWorker = role.value === 'worker';
        fields.hidden = !isWorker;
        controls.forEach(function (control) {
            control.disabled = !isWorker;
        });
    }
    role.addEventListener('change', toggleSpecialties);
    toggleSpecialties();
});

document.querySelectorAll('[data-appointment-time-form]').forEach(function (form) {
    var dateInput = form.querySelector('[data-appointment-date]');
    var start = form.querySelector('[data-appointment-start]');
    var end = form.querySelector('[data-appointment-end]');
    if (!dateInput || !start || !end) {
        return;
    }

    function synchronizeAppointmentTimes() {
        var firstAllowedStart = '';
        Array.prototype.forEach.call(start.options, function (option) {
            if (!option.value) {
                option.disabled = false;
                return;
            }
            option.disabled = dateInput.min !== '' &&
                dateInput.value === dateInput.min &&
                dateInput.dataset.minimumTime !== undefined &&
                option.value < dateInput.dataset.minimumTime;
            if (!option.disabled && !firstAllowedStart) {
                firstAllowedStart = option.value;
            }
        });
        if (!start.value || start.options[start.selectedIndex].disabled) {
            start.value = firstAllowedStart;
        }

        var firstAllowedEnd = '';
        var lastAllowedEnd = '';
        Array.prototype.forEach.call(end.options, function (option) {
            if (!option.value) {
                option.disabled = false;
                return;
            }
            option.disabled = !start.value || option.value <= start.value;
            if (!option.disabled && !firstAllowedEnd) {
                firstAllowedEnd = option.value;
            }
            if (!option.disabled) {
                lastAllowedEnd = option.value;
            }
        });
        if (start.value && (!end.value || end.value <= start.value || end.options[end.selectedIndex].disabled)) {
            var startParts = start.value.split(':');
            var suggestedMinutes = (Number(startParts[0]) * 60) + Number(startParts[1]) + 60;
            var closingParts = lastAllowedEnd.split(':');
            var closingMinutes = (Number(closingParts[0]) * 60) + Number(closingParts[1]);
            suggestedMinutes = Math.min(suggestedMinutes, closingMinutes);
            var pad = function (value) { return String(value).padStart(2, '0'); };
            var suggestedEnd = pad(Math.floor(suggestedMinutes / 60)) + ':' + pad(suggestedMinutes % 60);
            end.value = Array.prototype.some.call(end.options, function (option) {
                return option.value === suggestedEnd && !option.disabled;
            }) ? suggestedEnd : firstAllowedEnd;
        }
    }

    dateInput.addEventListener('change', synchronizeAppointmentTimes);
    start.addEventListener('change', synchronizeAppointmentTimes);
    synchronizeAppointmentTimes();
});

document.querySelectorAll('[data-booking-date]').forEach(function (dateInput) {
    var form = dateInput.form;
    var start = form ? form.querySelector('[data-booking-start-time]') : null;
    var end = form ? form.querySelector('[data-booking-end-time]') : null;
    var specialToggle = form ? form.querySelector('[data-special-hours-toggle]') : null;
    var specialFields = form ? form.querySelector('[data-special-hours-fields]') : null;
    var extraCharge = form ? form.querySelector('[data-extra-charge]') : null;
    if (!start || !end || !specialToggle || !specialFields || !extraCharge) {
        return;
    }

    function synchronizeSchedule() {
        var specialHours = specialToggle.checked;
        specialFields.hidden = !specialHours;
        extraCharge.disabled = !specialHours;
        var firstAllowedStart = '';
        Array.prototype.forEach.call(start.options, function (option) {
            if (!option.value) {
                option.disabled = false;
                return;
            }
            option.disabled = (!specialHours && option.dataset.specialOnly === '1') ||
                (dateInput.value === dateInput.min && option.value < dateInput.dataset.minimumTime);
            if (!option.disabled && !firstAllowedStart) {
                firstAllowedStart = option.value;
            }
        });
        if (!start.value || start.options[start.selectedIndex].disabled) {
            start.value = firstAllowedStart;
        }

        var firstAllowedEnd = '';
        var lastAllowedEnd = '';
        Array.prototype.forEach.call(end.options, function (option) {
            if (!option.value) {
                option.disabled = false;
                return;
            }
            option.disabled = (!specialHours && option.dataset.specialOnly === '1') ||
                !start.value || option.value <= start.value;
            if (!option.disabled && !firstAllowedEnd) {
                firstAllowedEnd = option.value;
            }
            if (!option.disabled) {
                lastAllowedEnd = option.value;
            }
        });
        if (start.value && (!end.value || end.value <= start.value || end.options[end.selectedIndex].disabled)) {
            var parts = start.value.split(':');
            var suggestedMinutes = (Number(parts[0]) * 60) + Number(parts[1]) + 60;
            var closingParts = lastAllowedEnd.split(':');
            var closingMinutes = (Number(closingParts[0]) * 60) + Number(closingParts[1]);
            suggestedMinutes = Math.min(suggestedMinutes, closingMinutes);
            var pad = function (value) { return String(value).padStart(2, '0'); };
            var suggestedEnd = pad(Math.floor(suggestedMinutes / 60)) + ':' + pad(suggestedMinutes % 60);
            end.value = Array.prototype.some.call(end.options, function (option) {
                return option.value === suggestedEnd && !option.disabled;
            }) ? suggestedEnd : firstAllowedEnd;
        }
    }

    dateInput.addEventListener('change', synchronizeSchedule);
    start.addEventListener('change', synchronizeSchedule);
    specialToggle.addEventListener('change', synchronizeSchedule);
    synchronizeSchedule();
});

window.addEventListener('afterprint', function () {
    delete document.body.dataset.print;
});
