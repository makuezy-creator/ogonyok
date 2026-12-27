document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('table-booking-form');
    const dateInput = document.getElementById('booking-date');
    const calendarPopup = document.getElementById('custom-calendar-popup');
    const dateWrapper = document.querySelector('.custom-date-input-wrapper');
    const timeSelect = document.getElementById('booking-time');
    const slotsLoading = document.getElementById('slots-loading');
    const chipsContainer = document.getElementById('booking-time-slots');
    const guestsInput = document.getElementById('booking-guests');
    const modal = document.getElementById('booking-success-modal');
    const modalBtn = document.getElementById('booking-modal-btn');
    const modalOverlay = document.querySelector('.booking-modal__overlay');

    const MAX_BOOKING_DAYS = 7;
    const MIN_GUESTS = 1;
    const MAX_GUESTS = 6;

    const ALLOWED_TIMES = Array.from(
        { length: 14 },
        (_, index) => `${String(index + 10).padStart(2, '0')}:00`
    );

    const monthNames = [
        'Январь',
        'Февраль',
        'Март',
        'Апрель',
        'Май',
        'Июнь',
        'Июль',
        'Август',
        'Сентябрь',
        'Октябрь',
        'Ноябрь',
        'Декабрь'
    ];

    const getToday = () => {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return today;
    };

    const getMaxDate = () => {
        const maxDate = getToday();
        maxDate.setDate(maxDate.getDate() + MAX_BOOKING_DAYS);
        return maxDate;
    };

    const formatDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    };

    const parseDate = (value) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return null;
        }

        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day);

        if (
            date.getFullYear() !== year
            || date.getMonth() !== month - 1
            || date.getDate() !== day
        ) {
            return null;
        }

        date.setHours(0, 0, 0, 0);

        return date;
    };

    const isDateAllowed = (value) => {
        const date = parseDate(value);

        if (!date) {
            return false;
        }

        return date >= getToday() && date <= getMaxDate();
    };

    const isTimeAllowed = (date, time) => {
        if (!isDateAllowed(date) || !ALLOWED_TIMES.includes(time)) {
            return false;
        }

        const selectedDate = parseDate(date);
        const [hours, minutes] = time.split(':').map(Number);

        selectedDate.setHours(hours, minutes, 0, 0);

        return selectedDate > new Date();
    };

    const setError = (element, message) => {
        if (!element) {
            return;
        }

        const group = element.closest('.form-group');

        if (!group) {
            return;
        }

        group.classList.toggle('invalid', Boolean(message));

        const error = group.querySelector('.error-message');

        if (error) {
            error.textContent = message;
        }
    };

    const clearTimeSlots = (message = '— сначала выберите дату —') => {
        if (timeSelect) {
            timeSelect.innerHTML = '';

            const option = document.createElement('option');
            option.value = '';
            option.textContent = message;
            option.selected = true;
            option.disabled = true;

            timeSelect.appendChild(option);
            timeSelect.disabled = true;
        }

        if (chipsContainer) {
            chipsContainer.replaceChildren();

            const placeholder = document.createElement('div');
            placeholder.className = 'time-slots-placeholder';
            placeholder.textContent = message;

            chipsContainer.appendChild(placeholder);
        }
    };

    if (window.currentUser) {
        const nameInput = document.getElementById('booking-name');
        const phoneInput = document.getElementById('booking-phone');
        const emailInput = document.getElementById('booking-email');

        if (nameInput && !nameInput.value) {
            nameInput.value = window.currentUser.name || '';
        }

        if (phoneInput && !phoneInput.value) {
            phoneInput.value = window.currentUser.phone || '';
        }

        if (emailInput && !emailInput.value) {
            emailInput.value = window.currentUser.email || '';
        }
    }

    let currentYear = getToday().getFullYear();
    let currentMonth = getToday().getMonth();

    function renderCustomCalendar(year, month) {
        if (!calendarPopup || !dateInput) {
            return;
        }

        calendarPopup.replaceChildren();

        const today = getToday();
        const maxDate = getMaxDate();

        const firstDayIndex = (new Date(year, month, 1).getDay() + 6) % 7;
        const totalDays = new Date(year, month + 1, 0).getDate();
        const previousMonthDays = new Date(year, month, 0).getDate();

        const header = document.createElement('div');
        header.className = 'calendar-header';

        const title = document.createElement('h4');
        title.textContent = `${monthNames[month]} ${year}`;

        const previousButton = document.createElement('button');
        previousButton.type = 'button';
        previousButton.className = 'calendar-nav-btn';
        previousButton.textContent = '←';
        previousButton.setAttribute('aria-label', 'Предыдущий месяц');

        const nextButton = document.createElement('button');
        nextButton.type = 'button';
        nextButton.className = 'calendar-nav-btn';
        nextButton.textContent = '→';
        nextButton.setAttribute('aria-label', 'Следующий месяц');

        const firstAllowedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        const lastAllowedMonth = new Date(maxDate.getFullYear(), maxDate.getMonth(), 1);
        const displayedMonth = new Date(year, month, 1);

        previousButton.disabled = displayedMonth <= firstAllowedMonth;
        nextButton.disabled = displayedMonth >= lastAllowedMonth;

        previousButton.addEventListener('click', (event) => {
            event.stopPropagation();

            if (previousButton.disabled) {
                return;
            }

            currentMonth--;

            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }

            renderCustomCalendar(currentYear, currentMonth);
        });

        nextButton.addEventListener('click', (event) => {
            event.stopPropagation();

            if (nextButton.disabled) {
                return;
            }

            currentMonth++;

            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }

            renderCustomCalendar(currentYear, currentMonth);
        });

        header.append(previousButton, title, nextButton);
        calendarPopup.appendChild(header);

        const grid = document.createElement('div');
        grid.className = 'calendar-grid';

        ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'].forEach((weekday) => {
            const element = document.createElement('div');
            element.className = 'calendar-weekday';
            element.textContent = weekday;
            grid.appendChild(element);
        });

        for (let index = firstDayIndex; index > 0; index--) {
            const element = document.createElement('div');
            element.className = 'calendar-day disabled other-month';
            element.textContent = previousMonthDays - index + 1;
            grid.appendChild(element);
        }

        const selectedDate = parseDate(dateInput.value);

        for (let day = 1; day <= totalDays; day++) {
            const element = document.createElement('div');
            element.className = 'calendar-day';
            element.textContent = day;

            const date = new Date(year, month, day);
            date.setHours(0, 0, 0, 0);

            const allowed = date >= today && date <= maxDate;

            if (!allowed) {
                element.classList.add('disabled');
                grid.appendChild(element);
                continue;
            }

            if (date.getTime() === today.getTime()) {
                element.classList.add('today');
            }

            if (
                selectedDate
                && date.getTime() === selectedDate.getTime()
            ) {
                element.classList.add('selected');
            }

            element.setAttribute('role', 'button');
            element.setAttribute('tabindex', '0');
            element.setAttribute('aria-label', formatDate(date));

            const selectDate = (event) => {
                event.stopPropagation();

                dateInput.value = formatDate(date);
                dateInput.dispatchEvent(new Event('change'));

                calendarPopup.classList.remove('active');
            };

            element.addEventListener('click', selectDate);

            element.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectDate(event);
                }
            });

            grid.appendChild(element);
        }

        const totalCells = firstDayIndex + totalDays;
        const remainder = totalCells % 7;

        if (remainder > 0) {
            for (let day = 1; day <= 7 - remainder; day++) {
                const element = document.createElement('div');
                element.className = 'calendar-day disabled other-month';
                element.textContent = day;
                grid.appendChild(element);
            }
        }

        calendarPopup.appendChild(grid);
    }

    if (dateInput && dateWrapper && calendarPopup) {
        dateWrapper.addEventListener('click', (event) => {
            event.stopPropagation();

            const isOpening = !calendarPopup.classList.contains('active');

            calendarPopup.classList.toggle('active');

            if (!isOpening) {
                return;
            }

            const selectedDate = parseDate(dateInput.value);

            if (selectedDate && isDateAllowed(dateInput.value)) {
                currentYear = selectedDate.getFullYear();
                currentMonth = selectedDate.getMonth();
            } else {
                const today = getToday();
                currentYear = today.getFullYear();
                currentMonth = today.getMonth();
            }

            renderCustomCalendar(currentYear, currentMonth);
        });

        document.addEventListener('click', (event) => {
            if (
                !calendarPopup.contains(event.target)
                && !dateWrapper.contains(event.target)
            ) {
                calendarPopup.classList.remove('active');
            }
        });
    }

    async function loadSlots(date) {
        if (!timeSelect || !isDateAllowed(date)) {
            clearTimeSlots('— выберите допустимую дату —');
            return;
        }

        timeSelect.disabled = true;

        if (slotsLoading) {
            slotsLoading.style.display = 'inline';
        }

        if (chipsContainer) {
            chipsContainer.innerHTML =
                '<div class="time-slots-placeholder">⏳ Загружаем доступные слоты...</div>';
        }

        timeSelect.innerHTML = '<option value="">⏳ Загрузка...</option>';

        try {
            const response = await fetch(
                `php/api/booking.php?action=get_available_slots&date=${encodeURIComponent(date)}`,
                {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json'
                    }
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success || !Array.isArray(data.slots)) {
                throw new Error(data.message || 'Не удалось загрузить время.');
            }

            const slotsByTime = new Map();

            data.slots.forEach((slot) => {
                if (
                    !slot
                    || typeof slot.time !== 'string'
                    || !ALLOWED_TIMES.includes(slot.time)
                ) {
                    return;
                }

                const available = slot.available === true
                    && isTimeAllowed(date, slot.time);

                slotsByTime.set(slot.time, {
                    time: slot.time,
                    available
                });
            });

            const slots = ALLOWED_TIMES.map((time) => {
                return slotsByTime.get(time) || {
                    time,
                    available: false
                };
            });

            timeSelect.replaceChildren();

            if (chipsContainer) {
                chipsContainer.replaceChildren();
            }

            const availableCount = slots.filter((slot) => slot.available).length;

            if (availableCount === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = '— нет доступного времени —';
                option.disabled = true;
                option.selected = true;

                timeSelect.appendChild(option);

                if (chipsContainer) {
                    const placeholder = document.createElement('div');
                    placeholder.className = 'time-slots-placeholder';
                    placeholder.textContent = '— нет доступного времени —';
                    chipsContainer.appendChild(placeholder);
                }

                return;
            }

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '— выберите время —';
            placeholder.disabled = true;
            placeholder.selected = true;

            timeSelect.appendChild(placeholder);

            slots.forEach((slot) => {
                const option = document.createElement('option');
                option.value = `${slot.time}:00`;
                option.textContent = slot.time;
                option.disabled = !slot.available;

                timeSelect.appendChild(option);

                if (!chipsContainer) {
                    return;
                }

                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'time-slot-chip';
                chip.textContent = slot.time;
                chip.disabled = !slot.available;

                if (!slot.available) {
                    chip.classList.add('disabled');
                }

                chip.addEventListener('click', () => {
                    if (!isTimeAllowed(date, slot.time)) {
                        return;
                    }

                    chipsContainer.querySelectorAll('.time-slot-chip').forEach((item) => {
                        item.classList.remove('selected');
                    });

                    chip.classList.add('selected');
                    timeSelect.value = `${slot.time}:00`;
                    timeSelect.dispatchEvent(new Event('change'));
                });

                chipsContainer.appendChild(chip);
            });

            timeSelect.disabled = false;
        } catch (error) {
            clearTimeSlots('— ошибка загрузки слотов —');
            console.error('Ошибка загрузки доступного времени:', error);
        } finally {
            if (slotsLoading) {
                slotsLoading.style.display = 'none';
            }
        }
    }

    if (dateInput) {
        dateInput.addEventListener('change', () => {
            const date = dateInput.value;

            setError(
                dateInput,
                date && !isDateAllowed(date)
                    ? 'Выберите дату в пределах ближайших 7 дней'
                    : ''
            );

            if (isDateAllowed(date)) {
                loadSlots(date);
            } else {
                clearTimeSlots();
            }
        });
    }

    if (timeSelect) {
        timeSelect.addEventListener('change', () => {
            const date = dateInput ? dateInput.value : '';
            const time = timeSelect.value.slice(0, 5);

            setError(
                timeSelect,
                timeSelect.value && !isTimeAllowed(date, time)
                    ? 'Выберите допустимое время бронирования'
                    : ''
            );

            if (chipsContainer) {
                chipsContainer.querySelectorAll('.time-slot-chip').forEach((chip) => {
                    chip.classList.toggle(
                        'selected',
                        chip.textContent === time && Boolean(timeSelect.value)
                    );
                });
            }
        });
    }

    const phoneInput = document.getElementById('booking-phone');

    if (phoneInput) {
        phoneInput.addEventListener('input', (event) => {
            let value = event.target.value.replace(/\D/g, '');

            if (value.startsWith('7') || value.startsWith('8')) {
                value = value.substring(1);
            }

            value = value.substring(0, 10);

            let formatted = '';

            if (value.length > 0) {
                formatted = '+7 (' + value.substring(0, 3);
            }

            if (value.length >= 4) {
                formatted += ') ' + value.substring(3, 6);
            }

            if (value.length >= 7) {
                formatted += '-' + value.substring(6, 8);
            }

            if (value.length >= 9) {
                formatted += '-' + value.substring(8, 10);
            }

            event.target.value = formatted;
        });
    }

    if (guestsInput) {
        guestsInput.addEventListener('input', () => {
            const value = guestsInput.value;

            if (value === '') {
                setError(guestsInput, '');
                return;
            }

            const guests = Number(value);

            setError(
                guestsInput,
                Number.isInteger(guests)
                    && guests >= MIN_GUESTS
                    && guests <= MAX_GUESTS
                    ? ''
                    : 'Укажите целое число гостей от 1 до 6'
            );
        });
    }

    if (form) {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            let isValid = true;

            const nameInput = document.getElementById('booking-name');
            const phone = document.getElementById('booking-phone');
            const email = document.getElementById('booking-email');
            const guests = document.getElementById('booking-guests');
            const date = document.getElementById('booking-date');
            const time = document.getElementById('booking-time');
            const comment = document.getElementById('booking-comment');

            const nameValue = nameInput.value.trim();
            const phoneValue = phone.value.trim();
            const emailValue = email.value.trim();
            const guestsValue = Number(guests.value);
            const dateValue = date.value;
            const timeValue = time.value.slice(0, 5);

            const checks = [
                {
                    element: nameInput,
                    valid: nameValue.length >= 2,
                    message: 'Имя должно содержать не менее 2 символов'
                },
                {
                    element: phone,
                    valid: /^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/.test(phoneValue),
                    message: 'Введите корректный номер телефона'
                },
                {
                    element: email,
                    valid: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue),
                    message: 'Введите корректный адрес электронной почты'
                },
                {
                    element: guests,
                    valid: Number.isInteger(guestsValue)
                        && guestsValue >= MIN_GUESTS
                        && guestsValue <= MAX_GUESTS,
                    message: 'Укажите количество гостей от 1 до 6'
                },
                {
                    element: date,
                    valid: isDateAllowed(dateValue),
                    message: 'Выберите дату в пределах ближайших 7 дней'
                },
                {
                    element: time,
                    valid: isTimeAllowed(dateValue, timeValue),
                    message: 'Выберите свободное время с 10:00 до 22:00'
                }
            ];

            checks.forEach((check) => {
                if (!check.valid) {
                    isValid = false;
                    setError(check.element, check.message);
                } else {
                    setError(check.element, '');
                }
            });

            if (!isValid) {
                form.querySelectorAll('.form-group.invalid').forEach((group) => {
                    group.classList.remove('shake-animation');
                    void group.offsetWidth;
                    group.classList.add('shake-animation');
                });

                return;
            }

            const submitButton = form.querySelector('.booking-submit-btn');

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Отправляем...';
            }

            try {
                const response = await fetch('php/api/booking.php?action=create', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({
                        name: nameValue,
                        phone: phoneValue,
                        email: emailValue,
                        guests_count: guestsValue,
                        booking_date: dateValue,
                        booking_time: time.value,
                        comment: comment ? comment.value.trim() : ''
                    })
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Не удалось создать бронирование.');
                }

                if (modal) {
                    modal.classList.add('active');
                    modal.setAttribute('aria-hidden', 'false');
                }

                form.reset();
                clearTimeSlots();

                if (calendarPopup) {
                    calendarPopup.classList.remove('active');
                }

                form.querySelectorAll('.form-group.invalid').forEach((group) => {
                    group.classList.remove('invalid');
                });

                form.querySelectorAll('.error-message').forEach((error) => {
                    error.textContent = '';
                });
            } catch (error) {
                alert(error.message || 'Ошибка сети. Попробуйте позже.');

                if (dateInput && isDateAllowed(dateInput.value)) {
                    await loadSlots(dateInput.value);
                }
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Подтвердить бронирование';
                }
            }
        });
    }

    const closeModal = () => {
        if (modal) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }
    };

    if (modalBtn) {
        modalBtn.addEventListener('click', closeModal);
    }

    if (modalOverlay) {
        modalOverlay.addEventListener('click', closeModal);
    }

    clearTimeSlots();
});