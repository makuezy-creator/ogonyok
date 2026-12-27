'use strict';

let confirmCallback = null;
let confirmPreviousFocus = null;

document.addEventListener('DOMContentLoaded', () => {
    updateNavbarUser();

    initLogoutButtons();

    const authContainer = document.querySelector('.auth-container');

    if (window.currentUser && authContainer) {
        authContainer.classList.add('profile-mode');
    }

    initPasswordToggles();
    initPhoneMasks();
    initRegistrationForm();
    initLoginForm();
    initProfile();
    initAddressForm();
    initConfirmModal();
});

function initLogoutButtons() {
    document.addEventListener('click', event => {
        const logoutButton = event.target.closest(
            '#header-logout-btn, #mobile-logout-btn'
        );

        if (!logoutButton) return;

        event.preventDefault();

        if (typeof window.triggerLogoutFlow === 'function') {
            window.triggerLogoutFlow();
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('.password-toggle').forEach(button => {
        if (button.dataset.initialized === 'true') return;
        button.dataset.initialized = 'true';

        const wrapper = button.closest('.password-wrapper');
        const input = wrapper?.querySelector('input');

        if (!input) return;

        button.setAttribute('aria-label', 'Показать пароль');
        button.setAttribute('aria-pressed', 'false');

        button.addEventListener('click', event => {
            event.preventDefault();

            const showPassword = input.type === 'password';

            input.type = showPassword ? 'text' : 'password';

            button.setAttribute(
                'aria-label',
                showPassword ? 'Скрыть пароль' : 'Показать пароль'
            );

            button.setAttribute('aria-pressed', String(showPassword));

            button.innerHTML = showPassword
                ? `
                    <svg viewBox="0 0 24 24"
                         width="20"
                         height="20"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                `
                : `
                    <svg viewBox="0 0 24 24"
                         width="20"
                         height="20"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                `;
        });
    });
}

function formatRussianPhone(value) {
    let digits = String(value || '').replace(/\D/g, '');

    if (digits.startsWith('7') || digits.startsWith('8')) {
        digits = digits.slice(1);
    }

    digits = digits.slice(0, 10);

    if (!digits.length) return '';

    let formatted = '+7 (' + digits.slice(0, 3);

    if (digits.length >= 3) {
        formatted += ')';
    }

    if (digits.length > 3) {
        formatted += ' ' + digits.slice(3, 6);
    }

    if (digits.length > 6) {
        formatted += '-' + digits.slice(6, 8);
    }

    if (digits.length > 8) {
        formatted += '-' + digits.slice(8, 10);
    }

    return formatted;
}

function initPhoneMasks() {
    document.querySelectorAll(
        '#register-phone, #profile-edit-phone'
    ).forEach(input => {
        if (input.dataset.phoneMaskInitialized === 'true') return;
        input.dataset.phoneMaskInitialized = 'true';

        input.setAttribute('inputmode', 'tel');
        input.setAttribute('autocomplete', 'tel');

        input.addEventListener('input', () => {
            const oldValue = input.value;
            const cursorPosition = input.selectionStart ?? oldValue.length;

            const digitsBeforeCursor = oldValue
                .slice(0, cursorPosition)
                .replace(/\D/g, '')
                .replace(/^[78]/, '')
                .length;

            const formatted = formatRussianPhone(oldValue);

            input.value = formatted;

            let newCursor = 0;
            let digitsCount = 0;

            while (newCursor < formatted.length) {
                if (/\d/.test(formatted[newCursor])) {
                    digitsCount++;
                }

                newCursor++;

                if (digitsCount >= digitsBeforeCursor) break;
            }

            if (document.activeElement === input) {
                input.setSelectionRange(newCursor, newCursor);
            }
        });

        input.addEventListener('keydown', event => {
            if (
                event.key === 'Backspace' &&
                input.selectionStart === input.selectionEnd &&
                input.selectionStart <= 4
            ) {
                event.preventDefault();
                input.value = '';
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });

        if (input.value.trim()) {
            input.value = formatRussianPhone(input.value);
        }
    });
}

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) &&
        email.length <= 254;
}

function validateRussianPhone(phone) {
    return /^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/.test(phone);
}

function clearFormErrors(form) {
    if (!form) return;

    form.querySelectorAll('.form-group').forEach(group => {
        group.classList.remove('invalid', 'shake-animation');

        const error = group.querySelector('.error-message');

        if (error) {
            error.textContent = '';
        }

        group.querySelector('input, textarea, select')
            ?.removeAttribute('aria-invalid');
    });

    form.querySelector('.auth-form-message')?.remove();
}

function showFieldError(input, message) {
    const group = input?.closest('.form-group');

    if (!group) return;

    group.classList.add('invalid');

    input.setAttribute('aria-invalid', 'true');

    const error = group.querySelector('.error-message');

    if (error) {
        error.textContent = message;
    }
}

function shakeGroup(group) {
    if (!group) return;

    group.classList.remove('shake-animation');

    void group.offsetWidth;

    group.classList.add('shake-animation');
}

function shakeInvalidGroups(form) {
    if (!form) return;

    form.querySelectorAll('.form-group.invalid').forEach(shakeGroup);
}

function showFormMessage(form, message) {
    if (!form) return;

    let messageElement = form.querySelector('.auth-form-message');

    if (!messageElement) {
        messageElement = document.createElement('p');
        messageElement.className = 'auth-form-message';
        messageElement.setAttribute('role', 'alert');
        messageElement.setAttribute('aria-live', 'assertive');

        form.prepend(messageElement);
    }

    messageElement.textContent = message;
}

async function parseApiResponse(response) {
    let data;

    try {
        data = await response.json();
    } catch {
        const error = new Error('Сервер вернул некорректный ответ.');
        error.status = response.status;
        throw error;
    }

    if (!response.ok) {
        const error = new Error(
            data?.message || `Ошибка сервера: HTTP ${response.status}`
        );

        error.status = response.status;
        error.data = data;

        throw error;
    }

    return data;
}

function initRegistrationForm() {
    const form = document.getElementById('register-form');

    if (!form || form.dataset.initialized === 'true') return;
    form.dataset.initialized = 'true';

    const nameEl = document.getElementById('register-name');
    const emailEl = document.getElementById('register-email');
    const phoneEl = document.getElementById('register-phone');
    const passwordEl = document.getElementById('register-password');
    const confirmEl = document.getElementById('register-confirm');
    const submitBtn = form.querySelector('[type="submit"]');

    if (!nameEl || !emailEl || !phoneEl || !passwordEl || !confirmEl) {
        console.error('Регистрация: не найдены обязательные поля формы.');
        return;
    }

    nameEl.maxLength = 100;
    emailEl.maxLength = 254;
    passwordEl.minLength = 6;
    passwordEl.maxLength = 128;
    confirmEl.maxLength = 128;

    nameEl.setAttribute('autocomplete', 'name');
    emailEl.setAttribute('autocomplete', 'email');
    passwordEl.setAttribute('autocomplete', 'new-password');
    confirmEl.setAttribute('autocomplete', 'new-password');

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (form.dataset.submitting === 'true') return;

        clearFormErrors(form);

        const name = nameEl.value.trim();
        const email = emailEl.value.trim().toLowerCase();
        const phone = phoneEl.value.trim();
        const password = passwordEl.value;
        const confirmPassword = confirmEl.value;

        let isValid = true;

        if (name.length < 2) {
            showFieldError(nameEl, 'Имя должно содержать не менее 2 символов.');
            isValid = false;
        } else if (name.length > 100) {
            showFieldError(nameEl, 'Имя не должно превышать 100 символов.');
            isValid = false;
        }

        if (!validateEmail(email)) {
            showFieldError(emailEl, 'Введите корректный E-mail.');
            isValid = false;
        }

        if (!validateRussianPhone(phone)) {
            showFieldError(
                phoneEl,
                'Введите телефон в формате +7 (XXX) XXX-XX-XX.'
            );
            isValid = false;
        }

        if (password.length < 6) {
            showFieldError(
                passwordEl,
                'Пароль должен содержать не менее 6 символов.'
            );
            isValid = false;
        } else if (password.length > 128) {
            showFieldError(
                passwordEl,
                'Пароль не должен превышать 128 символов.'
            );
            isValid = false;
        }

        if (confirmPassword !== password) {
            showFieldError(confirmEl, 'Пароли не совпадают.');
            isValid = false;
        }

        if (!isValid) {
            shakeInvalidGroups(form);

            form.querySelector('.form-group.invalid input')?.focus();

            return;
        }

        const originalButtonText = submitBtn?.textContent;

        form.dataset.submitting = 'true';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Регистрация...';
            submitBtn.setAttribute('aria-busy', 'true');
        }

        try {
            const response = await fetch('php/api/auth.php?action=register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name,
                    email,
                    phone,
                    password
                })
            });

            const data = await parseApiResponse(response);

            if (data.success) {
                window.location.href = 'index.php';
                return;
            }

            showRegistrationError(
                form,
                data.message || 'Не удалось зарегистрироваться.',
                { nameEl, emailEl, phoneEl, passwordEl }
            );
        } catch (error) {
            console.error('Ошибка регистрации:', error);

            if (error.data?.message) {
                showRegistrationError(
                    form,
                    error.data.message,
                    { nameEl, emailEl, phoneEl, passwordEl }
                );
            } else {
                showFormMessage(
                    form,
                    'Не удалось выполнить регистрацию. Проверьте соединение и попробуйте позже.'
                );
            }
        } finally {
            form.dataset.submitting = 'false';

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-busy');
                submitBtn.textContent = originalButtonText || 'Зарегистрироваться';
            }
        }
    });

    form.addEventListener('input', () => {
        form.querySelector('.auth-form-message')?.remove();
    });
}

function showRegistrationError(form, message, fields) {
    const normalizedMessage = String(message || 'Ошибка регистрации');

    let targetInput = fields.emailEl;

    if (/телефон|phone/i.test(normalizedMessage)) {
        targetInput = fields.phoneEl;
    } else if (/имя|name/i.test(normalizedMessage)) {
        targetInput = fields.nameEl;
    } else if (/парол|password/i.test(normalizedMessage)) {
        targetInput = fields.passwordEl;
    } else if (/e-?mail|почт|email|уже зарегистр|существует/i.test(normalizedMessage)) {
        targetInput = fields.emailEl;
    }

    showFieldError(targetInput, normalizedMessage);
    shakeGroup(targetInput.closest('.form-group'));
    targetInput.focus();
}

function initLoginForm() {
    const form = document.getElementById('login-form');

    if (!form || form.dataset.initialized === 'true') return;
    form.dataset.initialized = 'true';

    const emailEl = document.getElementById('login-email');
    const passwordEl = document.getElementById('login-password');
    const submitBtn = form.querySelector('[type="submit"]');

    if (!emailEl || !passwordEl) {
        console.error('Авторизация: не найдены обязательные поля формы.');
        return;
    }

    emailEl.setAttribute('autocomplete', 'email');
    passwordEl.setAttribute('autocomplete', 'current-password');

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (form.dataset.submitting === 'true') return;

        clearFormErrors(form);

        const email = emailEl.value.trim().toLowerCase();
        const password = passwordEl.value;

        let isValid = true;

        if (!validateEmail(email)) {
            showFieldError(emailEl, 'Введите корректный E-mail.');
            isValid = false;
        }

        if (!password) {
            showFieldError(passwordEl, 'Введите пароль.');
            isValid = false;
        }

        if (!isValid) {
            shakeInvalidGroups(form);
            form.querySelector('.form-group.invalid input')?.focus();
            return;
        }

        const originalButtonText = submitBtn?.textContent;

        form.dataset.submitting = 'true';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Входим...';
            submitBtn.setAttribute('aria-busy', 'true');
        }

        try {
            const response = await fetch('php/api/auth.php?action=login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            const data = await parseApiResponse(response);

            if (data.success) {
                window.location.href =
                    data.user?.role === 'admin' ? 'admin.php' : 'index.php';
                return;
            }

            const message = data.message || 'Неверный E-mail или пароль.';

            showFieldError(emailEl, message);
            showFieldError(passwordEl, message);
            shakeInvalidGroups(form);
            passwordEl.focus();
        } catch (error) {
            console.error('Ошибка авторизации:', error);

            if (error.data?.message) {
                showFieldError(emailEl, error.data.message);
                showFieldError(passwordEl, error.data.message);
                shakeInvalidGroups(form);
            } else {
                showFormMessage(
                    form,
                    'Не удалось выполнить вход. Проверьте соединение и попробуйте позже.'
                );
            }
        } finally {
            form.dataset.submitting = 'false';

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-busy');
                submitBtn.textContent = originalButtonText || 'Войти';
            }
        }
    });

    form.addEventListener('input', () => {
        form.querySelector('.auth-form-message')?.remove();
    });
}

function initProfile() {
    if (!window.currentUser) return;

    renderProfileAddresses();
    renderProfileOrders();
    renderProfileBookings();

    const user = window.currentUser;

    const nameEl = document.getElementById('profile-name');
    const emailEl = document.getElementById('profile-email');
    const phoneEl = document.getElementById('profile-phone');
    const avatarEl = document.getElementById('profile-avatar');

    updateProfileDisplay(user);

    const editBtn = document.getElementById('edit-profile-btn');
    const cancelBtn = document.getElementById('cancel-profile-btn');

    const infoView = document.getElementById('profile-info-view');
    const infoEdit = document.getElementById('profile-info-edit');

    const editEmailInput = document.getElementById('profile-edit-email');
    const editPhoneInput = document.getElementById('profile-edit-phone');

    if (editBtn && infoView && infoEdit) {
        editBtn.addEventListener('click', () => {
            infoView.style.display = 'none';
            infoEdit.style.display = 'flex';

            if (editEmailInput) {
                editEmailInput.value = window.currentUser.email || '';
            }

            if (editPhoneInput) {
                editPhoneInput.value = window.currentUser.phone || '';
            }

            clearFormErrors(infoEdit);
        });
    }

    if (cancelBtn && infoView && infoEdit) {
        cancelBtn.addEventListener('click', () => {
            infoEdit.style.display = 'none';
            infoView.style.display = 'flex';

            infoEdit.reset();
            clearFormErrors(infoEdit);

            if (editPhoneInput) {
                editPhoneInput.value = window.currentUser.phone || '';
            }
        });
    }

    if (!infoEdit || !editEmailInput || !editPhoneInput) return;

    const saveBtn = infoEdit.querySelector('[type="submit"]');

    infoEdit.addEventListener('submit', async event => {
        event.preventDefault();

        if (infoEdit.dataset.submitting === 'true') return;

        clearFormErrors(infoEdit);

        const email = editEmailInput.value.trim().toLowerCase();
        const phone = editPhoneInput.value.trim();

        let isValid = true;

        if (!validateEmail(email)) {
            showFieldError(editEmailInput, 'Введите корректный E-mail.');
            isValid = false;
        }

        if (!validateRussianPhone(phone)) {
            showFieldError(
                editPhoneInput,
                'Введите телефон в формате +7 (XXX) XXX-XX-XX.'
            );
            isValid = false;
        }

        if (!isValid) {
            shakeInvalidGroups(infoEdit);
            return;
        }

        const originalButtonText = saveBtn?.textContent;

        infoEdit.dataset.submitting = 'true';

        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Сохранение...';
        }

        try {
            const response = await fetch(
                'php/api/auth.php?action=update_profile',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email, phone })
                }
            );

            const data = await parseApiResponse(response);

            if (!data.success) {
                showFieldError(
                    editEmailInput,
                    data.message || 'Не удалось обновить профиль.'
                );

                shakeGroup(editEmailInput.closest('.form-group'));
                return;
            }

            if (data.user) {
                window.currentUser = data.user;
            } else {
                window.currentUser = {
                    ...window.currentUser,
                    email,
                    phone
                };
            }

            updateProfileDisplay(window.currentUser);
            updateNavbarUser();

            infoEdit.style.display = 'none';
            infoView.style.display = 'flex';
        } catch (error) {
            console.error('Ошибка обновления профиля:', error);

            showFormMessage(
                infoEdit,
                error.data?.message ||
                'Не удалось обновить профиль. Проверьте соединение и попробуйте позже.'
            );
        } finally {
            infoEdit.dataset.submitting = 'false';

            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = originalButtonText || 'Сохранить';
            }
        }
    });
}

function updateProfileDisplay(user) {
    if (!user) return;

    const nameEl = document.getElementById('profile-name');
    const emailEl = document.getElementById('profile-email');
    const phoneEl = document.getElementById('profile-phone');
    const avatarEl = document.getElementById('profile-avatar');

    if (nameEl) {
        nameEl.textContent = user.name || '';
    }

    if (emailEl) {
        emailEl.textContent = user.email || '';
    }

    if (phoneEl) {
        phoneEl.textContent = user.phone || 'телефон не указан';
    }

    if (avatarEl) {
        avatarEl.textContent = (user.name || '?').charAt(0).toUpperCase();
    }
}

function initAddressForm() {
    const form = document.getElementById('profile-address-form');
    const toggleBtn = document.getElementById('add-address-toggle-btn');
    const cancelBtn = document.getElementById('profile-address-cancel-btn');
    const titleEl = document.getElementById('address-form-title');

    if (toggleBtn && form) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = getComputedStyle(form).display === 'none';

            if (isHidden) {
                form.reset();
                clearFormErrors(form);

                form.style.display = 'flex';
                form.dataset.editId = '';

                if (titleEl) {
                    titleEl.textContent = 'Добавить новый адрес';
                }

                toggleBtn.textContent = 'Свернуть форму';
            } else {
                form.style.display = 'none';
                form.reset();
                form.dataset.editId = '';

                clearFormErrors(form);

                toggleBtn.textContent = '+ Добавить адрес';

                if (titleEl) {
                    titleEl.textContent = 'Добавить новый адрес';
                }
            }
        });
    }

    if (cancelBtn && form) {
        cancelBtn.addEventListener('click', () => {
            form.style.display = 'none';
            form.reset();
            form.dataset.editId = '';

            clearFormErrors(form);

            if (titleEl) {
                titleEl.textContent = 'Добавить новый адрес';
            }

            if (toggleBtn) {
                toggleBtn.textContent = '+ Добавить адрес';
            }
        });
    }

    if (!form || form.dataset.initialized === 'true') return;
    form.dataset.initialized = 'true';

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (form.dataset.submitting === 'true') return;

        const labelEl = document.getElementById('profile-address-label');
        const streetEl = document.getElementById('profile-street');
        const houseEl = document.getElementById('profile-house');
        const entranceEl = document.getElementById('profile-entrance');
        const apartmentEl = document.getElementById('profile-apartment');

        if (!labelEl || !streetEl || !houseEl || !entranceEl || !apartmentEl) {
            return;
        }

        clearFormErrors(form);

        const body = {
            label: labelEl.value.trim(),
            street: streetEl.value.trim(),
            house: houseEl.value.trim(),
            entrance: entranceEl.value.trim(),
            apartment: apartmentEl.value.trim()
        };

        if (!body.street || !body.house) {
            alert('Укажите улицу и номер дома.');
            return;
        }

        const editId = form.dataset.editId;
        const action = editId ? 'update' : 'add';

        if (editId) {
            const numericId = Number.parseInt(editId, 10);

            if (!Number.isInteger(numericId) || numericId <= 0) {
                alert('Некорректный идентификатор адреса.');
                return;
            }

            body.id = numericId;
        }

        const submitBtn = form.querySelector('[type="submit"]');
        const originalButtonText = submitBtn?.textContent;

        form.dataset.submitting = 'true';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Сохранение...';
        }

        try {
            const response = await fetch(
                `php/api/addresses.php?action=${action}`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(body)
                }
            );

            const data = await parseApiResponse(response);

            if (!data.success) {
                showFormMessage(
                    form,
                    data.message || 'Не удалось сохранить адрес.'
                );
                return;
            }

            form.reset();
            form.style.display = 'none';
            form.dataset.editId = '';

            clearFormErrors(form);

            if (toggleBtn) {
                toggleBtn.textContent = '+ Добавить адрес';
            }

            if (titleEl) {
                titleEl.textContent = 'Добавить новый адрес';
            }

            await renderProfileAddresses();
        } catch (error) {
            console.error('Ошибка сохранения адреса:', error);

            showFormMessage(
                form,
                error.data?.message ||
                'Не удалось сохранить адрес. Проверьте соединение и попробуйте позже.'
            );
        } finally {
            form.dataset.submitting = 'false';

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalButtonText || 'Сохранить';
            }
        }
    });
}

async function renderProfileAddresses() {
    const listEl = document.getElementById('profile-addresses-list');

    if (!listEl) return;

    listEl.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch('php/api/addresses.php?action=list', {
            headers: { 'Accept': 'application/json' }
        });

        const data = await parseApiResponse(response);

        if (!data.success) {
            listEl.innerHTML =
                '<p class="profile-orders-empty">Ошибка загрузки адресов.</p>';
            return;
        }

        const addresses = Array.isArray(data.addresses)
            ? data.addresses
            : [];

        if (!addresses.length) {
            listEl.innerHTML =
                '<p class="profile-orders-empty">У вас нет сохранённых адресов.</p>';
            return;
        }

        listEl.innerHTML = addresses.map(address => {
            const id = Number(address.id);

            if (!Number.isSafeInteger(id) || id <= 0) return '';

            const label = address.label || 'Адрес';
            const street = address.street || '';
            const house = address.house || '';
            const entrance = address.entrance || '';
            const apartment = address.apartment || '';

            let fullAddress = `ул. ${street}, д. ${house}`;

            if (entrance) {
                fullAddress += `, под. ${entrance}`;
            }

            if (apartment) {
                fullAddress += `, кв./офис ${apartment}`;
            }

            return `
                <div class="profile-address-card" data-id="${id}">
                    <div class="profile-address-card__info">
                        <span class="profile-address-card__label">${escapeHtml(label)}</span>
                        <div class="profile-address-card__text">${escapeHtml(fullAddress)}</div>
                    </div>
                    <div class="profile-address-card__actions">
                        <button type="button"
                                class="profile-address-card__btn profile-address-card__btn--edit"
                                data-action="edit"
                                data-id="${id}"
                                aria-label="Редактировать адрес">
                            Ред.
                        </button>
                        <button type="button"
                                class="profile-address-card__btn profile-address-card__btn--delete"
                                data-action="delete"
                                data-id="${id}"
                                aria-label="Удалить адрес">
                            Удал.
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        listEl.querySelectorAll('[data-action="edit"]').forEach(button => {
            button.addEventListener('click', () => {
                const address = addresses.find(
                    item => Number(item.id) === Number(button.dataset.id)
                );

                if (!address) return;

                window.editProfileAddress(
                    address.id,
                    address.label || '',
                    address.street || '',
                    address.house || '',
                    address.entrance || '',
                    address.apartment || ''
                );
            });
        });

        listEl.querySelectorAll('[data-action="delete"]').forEach(button => {
            button.addEventListener('click', () => {
                window.deleteProfileAddress(Number(button.dataset.id));
            });
        });
    } catch (error) {
        console.error('Ошибка загрузки адресов:', error);

        listEl.innerHTML =
            '<p class="profile-orders-empty">Не удалось загрузить адреса.</p>';
    } finally {
        listEl.removeAttribute('aria-busy');
    }
}

async function renderProfileOrders() {
    const listEl = document.getElementById('profile-orders-list');

    if (!listEl) return;

    listEl.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch('php/api/orders.php?action=list', {
            headers: { 'Accept': 'application/json' }
        });

        const data = await parseApiResponse(response);

        if (!data.success) {
            listEl.innerHTML =
                '<p class="profile-orders-empty">Ошибка загрузки заказов.</p>';
            return;
        }

        const orders = Array.isArray(data.orders) ? data.orders : [];

        if (!orders.length) {
            listEl.innerHTML =
                '<p class="profile-orders-empty">У вас нет прошлых заказов.</p>';
            return;
        }

        const statusMap = {
            pending: 'Принят',
            processing: 'Готовится',
            completed: 'Доставлен',
            cancelled: 'Отменён'
        };

        listEl.innerHTML = orders.map(order => {
            const orderId = Number(order.id);

            if (!Number.isSafeInteger(orderId) || orderId <= 0) return '';

            const items = Array.isArray(order.items) ? order.items : [];

            const itemsHtml = items.map(item => {
                const name = String(item.name || 'Товар');
                const qty = Math.max(0, Number(item.qty) || 0);
                const price = Math.max(0, Number(item.price) || 0);

                return `
                    <li>
                        <span>${escapeHtml(name)} × ${qty}</span>
                        <span>${(price * qty).toFixed(2)} ₽</span>
                    </li>
                `;
            }).join('');

            const status = statusMap[order.status] ||
                String(order.status || 'Неизвестен');

            const total = Math.max(0, Number.parseFloat(order.total_price) || 0);

            return `
                <div class="profile-order-card">
                    <div class="profile-order-card__header">
                        <div class="profile-order-card__meta">
                            <h4>Заказ #${orderId}</h4>
                            <span>${escapeHtml(String(order.date || ''))}</span>
                        </div>
                        <div class="profile-order-card__total">
                            <div class="price">${total.toFixed(2)} ₽</div>
                            <div class="status">${escapeHtml(status)}</div>
                        </div>
                    </div>
                    <div class="profile-order-card__details">
                        <ul class="profile-order-card__items">${itemsHtml}</ul>
                        <div class="profile-order-card__address">
                            <strong>Адрес:</strong>
                            ${escapeHtml(String(order.address || 'Не указан'))}
                            ${order.comment
                                ? `<br><strong>Примечание:</strong> «${escapeHtml(String(order.comment))}»`
                                : ''}
                        </div>
                    </div>
                    <button type="button"
                            class="profile-order-repeat-btn"
                            data-order-id="${orderId}">
                        Повторить заказ
                    </button>
                </div>
            `;
        }).join('');

        listEl.querySelectorAll('[data-order-id]').forEach(button => {
            button.addEventListener('click', () => {
                window.repeatProfileOrder(Number(button.dataset.orderId));
            });
        });
    } catch (error) {
        console.error('Ошибка загрузки заказов:', error);

        listEl.innerHTML =
            '<p class="profile-orders-empty">Не удалось загрузить заказы.</p>';
    } finally {
        listEl.removeAttribute('aria-busy');
    }
}

async function renderProfileBookings() {
    const listEl = document.getElementById('profile-bookings-list');

    if (!listEl) return;

    listEl.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(
            'php/api/booking.php?action=get_user_bookings',
            {
                headers: { 'Accept': 'application/json' }
            }
        );

        const data = await parseApiResponse(response);

        if (!data.success) {
            listEl.innerHTML =
                '<p class="profile-orders-empty">Ошибка загрузки бронирований.</p>';
            return;
        }

        const bookings = Array.isArray(data.bookings)
            ? data.bookings
            : [];

        if (!bookings.length) {
            listEl.innerHTML = `
                <div class="profile-bookings-empty">
                    <p>У вас нет бронирований столов.</p>
                </div>
            `;
            return;
        }

        const statusMap = {
            pending: {
                label: 'Ожидает',
                color: '#f59e0b',
                bg: 'rgba(245,158,11,.1)'
            },
            confirmed: {
                label: 'Подтверждено',
                color: '#00ca72',
                bg: 'rgba(0,202,114,.1)'
            },
            cancelled: {
                label: 'Отменено',
                color: '#ff4d4d',
                bg: 'rgba(255,77,77,.1)'
            }
        };

        listEl.innerHTML = bookings.map(booking => {
            const bookingId = Number(booking.id);

            if (!Number.isSafeInteger(bookingId) || bookingId <= 0) return '';

            const status = statusMap[booking.status] || {
                label: String(booking.status || 'Неизвестен'),
                color: '#878787',
                bg: 'rgba(135,135,135,.1)'
            };

            const guests = Math.max(0, Number(booking.guests_count) || 0);

            const guestsWord = guests === 1
                ? 'гость'
                : guests > 1 && guests < 5
                    ? 'гостя'
                    : 'гостей';

            return `
                <div class="profile-booking-card">
                    <div class="profile-booking-card__header">
                        <div class="profile-booking-card__meta">
                            <h4>Бронь #${bookingId}</h4>
                            <span>Создано: ${escapeHtml(String(booking.created_at_formatted || ''))}</span>
                        </div>
                        <span class="profile-booking-card__status"
                              style="color:${status.color};background:${status.bg}">
                            ${escapeHtml(status.label)}
                        </span>
                    </div>
                    <div class="profile-booking-card__details">
                        <div class="profile-booking-card__row">
                            <span class="profile-booking-card__icon">
                                <img src="./icons/calendar.svg" alt="" aria-hidden="true">
                            </span>
                            <span>
                                ${escapeHtml(String(booking.booking_date_formatted || ''))}
                                в ${escapeHtml(String(booking.booking_time_formatted || ''))}
                            </span>
                        </div>
                        <div class="profile-booking-card__row">
                            <span class="profile-booking-card__icon">
                                <img src="./icons/users.svg" alt="" aria-hidden="true">
                            </span>
                            <span>${guests} ${guestsWord}</span>
                        </div>
                        ${booking.comment ? `
                            <div class="profile-booking-card__row">
                                <span class="profile-booking-card__icon">
                                    <img src="./icons/comment.svg" alt="" aria-hidden="true">
                                </span>
                                <span class="profile-booking-card__comment">
                                    ${escapeHtml(String(booking.comment))}
                                </span>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
    } catch (error) {
        console.error('Ошибка загрузки бронирований:', error);

        listEl.innerHTML =
            '<p class="profile-orders-empty">Не удалось загрузить бронирования.</p>';
    } finally {
        listEl.removeAttribute('aria-busy');
    }
}

window.editProfileAddress = function (
    id,
    label,
    street,
    house,
    entrance,
    apartment
) {
    const form = document.getElementById('profile-address-form');

    if (!form) return;

    const numericId = Number(id);

    if (!Number.isSafeInteger(numericId) || numericId <= 0) return;

    const fields = {
        'profile-address-label': label,
        'profile-street': street,
        'profile-house': house,
        'profile-entrance': entrance,
        'profile-apartment': apartment
    };

    Object.entries(fields).forEach(([fieldId, value]) => {
        const field = document.getElementById(fieldId);

        if (field) {
            field.value = value || '';
        }
    });

    clearFormErrors(form);

    form.style.display = 'flex';
    form.dataset.editId = String(numericId);

    const title = document.getElementById('address-form-title');

    if (title) {
        title.textContent = 'Редактировать адрес';
    }

    const addBtn = document.getElementById('add-address-toggle-btn');

    if (addBtn) {
        addBtn.textContent = 'Свернуть форму';
    }

    form.scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'auto'
            : 'smooth',
        block: 'center'
    });
};

window.deleteProfileAddress = function (id) {
    const numericId = Number(id);

    if (!Number.isSafeInteger(numericId) || numericId <= 0) return;

    window.showConfirm(
        'Вы уверены, что хотите удалить этот адрес?',
        async () => {
            try {
                const response = await fetch(
                    `php/api/addresses.php?action=delete&id=${encodeURIComponent(numericId)}`,
                    {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' }
                    }
                );

                const data = await parseApiResponse(response);

                if (data.success) {
                    await renderProfileAddresses();
                } else {
                    alert(data.message || 'Не удалось удалить адрес.');
                }
            } catch (error) {
                console.error('Ошибка удаления адреса:', error);

                alert(
                    error.data?.message ||
                    'Не удалось удалить адрес. Проверьте соединение и попробуйте позже.'
                );
            }
        },
        'Удаление адреса'
    );
};

window.repeatProfileOrder = async function (orderId) {
    const numericOrderId = Number(orderId);

    if (!Number.isSafeInteger(numericOrderId) || numericOrderId <= 0) return;

    try {
        const response = await fetch('php/api/orders.php?action=list', {
            headers: { 'Accept': 'application/json' }
        });

        const data = await parseApiResponse(response);

        if (!data.success || !Array.isArray(data.orders)) {
            alert('Не удалось загрузить историю заказов.');
            return;
        }

        const order = data.orders.find(
            item => Number(item.id) === numericOrderId
        );

        if (!order) {
            alert('Заказ не найден.');
            return;
        }

        const items = Array.isArray(order.items) ? order.items : [];

        if (!items.length) {
            alert('В этом заказе нет товаров.');
            return;
        }

        const newCart = items.map(item => ({
            id: item.product_id,
            name: String(item.name || 'Товар'),
            price: Math.max(0, Number.parseFloat(item.price) || 0),
            image: item.image || 'images/steak-bg.webp',
            qty: Math.max(1, Number.parseInt(item.qty, 10) || 1)
        }));

        if (window.currentUser) {
            localStorage.setItem(
                `ogonyok_cart_${window.currentUser.id}`,
                JSON.stringify(newCart)
            );

            try {
                const cartResponse = await fetch('php/api/cart.php?action=save', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ cart: newCart })
                });

                if (!cartResponse.ok) {
                    console.error('Сервер не сохранил корзину.');
                }
            } catch (error) {
                console.error('Не удалось синхронизировать корзину:', error);
            }
        } else {
            localStorage.setItem(
                'ogonyok_cart_guest',
                JSON.stringify(newCart)
            );
        }

        localStorage.setItem('ogonyok_openCart', 'true');

        window.location.href = 'menu.php';
    } catch (error) {
        console.error('Ошибка повторения заказа:', error);

        alert('Не удалось повторить заказ. Попробуйте позже.');
    }
};

window.triggerLogoutFlow = function () {
    window.showConfirm(
        'Вы уверены, что хотите выйти из аккаунта?',
        async () => {
            try {
                const response = await fetch(
                    'php/api/auth.php?action=logout',
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    }
                );

                const data = await parseApiResponse(response);

                if (!data.success) {
                    throw new Error(
                        data.message || 'Не удалось выйти из аккаунта.'
                    );
                }

                localStorage.removeItem('ogonyek_currentUser');
                localStorage.removeItem('ogonyok_currentUser');

                if (typeof window.clearClientCart === 'function') {
                    window.clearClientCart();
                }

                window.location.replace('index.php');
            } catch (error) {
                console.error('Ошибка выхода из аккаунта:', error);

                alert(
                    error.message ||
                    'Не удалось выйти из аккаунта. Попробуйте ещё раз.'
                );
            }
        },
        'Выход из аккаунта'
    );
};

function updateNavbarUser() {
    const user = window.currentUser;

    const headerActions = document.querySelector('.header__actions');
    const mobileNav = document.querySelector('.mobile-nav');

    if (user) {
        if (headerActions) {
            headerActions.querySelector('.login-btn')?.remove();
            headerActions.querySelector('.profile-link-btn')?.remove();
            headerActions.querySelector('.logout-btn-header')?.remove();

            const profileLink = document.createElement('a');

            profileLink.href = user.role === 'admin'
                ? 'admin.php'
                : 'login.php';

            profileLink.className = 'profile-link-btn';

            const profileName = document.createElement('span');
            profileName.textContent = user.name || 'Профиль';

            profileLink.appendChild(profileName);

            const logoutBtn = document.createElement('button');

            logoutBtn.type = 'button';
            logoutBtn.className = 'logout-btn-header';
            logoutBtn.id = 'header-logout-btn';

            logoutBtn.innerHTML = `
                <img src="./icons/login.svg" alt="" aria-hidden="true">
                <span>Выйти</span>
            `;

            logoutBtn.addEventListener('click', event => {
                event.preventDefault();
                window.triggerLogoutFlow();
            });

            headerActions.append(profileLink, logoutBtn);
        }

        if (mobileNav) {
            mobileNav.querySelector('.mobile-login')?.remove();
            mobileNav.querySelector('.mobile-profile')?.remove();
            mobileNav.querySelector('.mobile-logout')?.remove();

            const profileLink = document.createElement('a');

            profileLink.href = user.role === 'admin'
                ? 'admin.php'
                : 'login.php';

            profileLink.className = 'mobile-profile';
            profileLink.textContent = user.name || 'Профиль';

            const logoutLink = document.createElement('a');

            logoutLink.href = '#';
            logoutLink.className = 'mobile-logout';
            logoutLink.textContent = 'Выйти';

            logoutLink.addEventListener('click', event => {
                event.preventDefault();
                window.triggerLogoutFlow();
            });

            mobileNav.append(profileLink, logoutLink);
        }

        return;
    }

    if (headerActions) {
        headerActions.querySelector('.profile-link-btn')?.remove();
        headerActions.querySelector('.logout-btn-header')?.remove();

        if (!headerActions.querySelector('.login-btn')) {
            const loginLink = document.createElement('a');

            loginLink.href = 'login.php';
            loginLink.className = 'login-btn';

            loginLink.innerHTML = `
                <img src="./icons/login.svg" alt="" aria-hidden="true">
                <span>Войти</span>
            `;

            headerActions.appendChild(loginLink);
        }
    }

    if (mobileNav) {
        mobileNav.querySelector('.mobile-profile')?.remove();
        mobileNav.querySelector('.mobile-logout')?.remove();

        if (!mobileNav.querySelector('.mobile-login')) {
            const loginLink = document.createElement('a');

            loginLink.href = 'login.php';
            loginLink.className = 'mobile-login';
            loginLink.textContent = 'Войти';

            mobileNav.appendChild(loginLink);
        }
    }
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initConfirmModal() {
    const modal = document.getElementById('confirm-modal');

    if (!modal || modal.dataset.initialized === 'true') return;
    modal.dataset.initialized = 'true';

    const cancelBtn = modal.querySelector('#confirm-modal-cancel');
    const confirmBtn = modal.querySelector('#confirm-modal-confirm');

    cancelBtn?.addEventListener('click', closeConfirmModal);
    confirmBtn?.addEventListener('click', acceptConfirmModal);

    modal.addEventListener('click', event => {
        if (event.target === modal) {
            closeConfirmModal();
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('active')) {
            closeConfirmModal();
        }
    });
}

function closeConfirmModal() {
    const modal = document.getElementById('confirm-modal');

    modal?.classList.remove('active');

    confirmCallback = null;

    if (confirmPreviousFocus?.isConnected) {
        confirmPreviousFocus.focus();
    }

    confirmPreviousFocus = null;
}

function acceptConfirmModal() {
    const callback = confirmCallback;

    closeConfirmModal();

    if (typeof callback === 'function') {
        Promise.resolve()
            .then(callback)
            .catch(error => {
                console.error('Ошибка выполнения подтверждённого действия:', error);
            });
    }
}

window.showConfirm = function (
    message,
    onConfirm,
    title = 'Подтверждение'
) {
    let modal = document.getElementById('confirm-modal');

    confirmPreviousFocus = document.activeElement;

    if (!modal) {
        modal = document.createElement('div');

        modal.className = 'confirm-modal';
        modal.id = 'confirm-modal';

        modal.innerHTML = `
            <div class="confirm-dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="confirm-modal-title"
                 aria-describedby="confirm-modal-message">

                <div class="confirm-dialog__header">
                    <div class="confirm-dialog__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                        </svg>
                    </div>

                    <div class="confirm-dialog__title"
                         id="confirm-modal-title"></div>
                </div>

                <div class="confirm-dialog__body"
                     id="confirm-modal-message"></div>

                <div class="confirm-dialog__footer">
                    <button type="button"
                            class="confirm-dialog__btn confirm-dialog__btn--cancel"
                            id="confirm-modal-cancel">
                        Отмена
                    </button>

                    <button type="button"
                            class="confirm-dialog__btn confirm-dialog__btn--confirm"
                            id="confirm-modal-confirm">
                        Да, продолжить
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        initConfirmModal();
    }

    const titleEl = modal.querySelector('#confirm-modal-title');
    const messageEl = modal.querySelector('#confirm-modal-message');

    if (titleEl) {
        titleEl.textContent = title;
    }

    if (messageEl) {
        messageEl.textContent = message;
    }

    confirmCallback = typeof onConfirm === 'function'
        ? onConfirm
        : null;

    modal.classList.add('active');

    modal.querySelector('#confirm-modal-cancel')?.focus();
};