/**
 * Клиентский скрипт панели администратора.
 * Вкладки, меню, категории, заказы, бронирования, уведомления и графики.
 */
'use strict';

const ADMIN_TAB_STORAGE_KEY = 'ogonyek_admin_tab';
const ITEMS_PER_PAGE = 6;
let modalCallback = null;
let currentMenuPage = 1;

/* Уведомления */
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const icons = {
        success: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>',
        error: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>',
        warning: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>',
        info: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>'
    };

    const normalizedType = Object.hasOwn(icons, type) ? type : 'info';
    const toast = document.createElement('div');
    toast.className = `toast toast--${normalizedType}`;

    const icon = document.createElement('div');
    icon.className = 'toast__icon';
    icon.innerHTML = icons[normalizedType];

    const body = document.createElement('div');
    body.className = 'toast__body';
    body.textContent = String(message ?? '');

    toast.append(icon, body);
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('active'));

    setTimeout(() => {
        toast.classList.remove('active');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

/* Модальное окно */
function showConfirm(message, onConfirm, title = 'Подтверждение') {
    openModal(title, message, onConfirm);
}

function openModal(title, message, callback = null, options = {}) {
    const modal = document.getElementById('confirm-modal');
    if (!modal) return;

    const titleEl = document.getElementById('confirm-modal-title');
    const messageEl = document.getElementById('confirm-modal-message');
    const cancelBtn = document.getElementById('confirm-modal-cancel');
    const confirmBtn = document.getElementById('confirm-modal-confirm');

    if (titleEl) titleEl.textContent = String(title ?? '');
    if (messageEl) messageEl.textContent = String(message ?? '');
    if (cancelBtn) cancelBtn.style.display = options.hideCancel ? 'none' : '';

    if (confirmBtn) {
        confirmBtn.textContent = options.confirmText || 'Да, продолжить';
        confirmBtn.disabled = Boolean(options.disabled);
    }

    modalCallback = typeof callback === 'function' ? callback : null;
    modal.classList.add('active');
}

function closeModal() {
    document.getElementById('confirm-modal')?.classList.remove('active');
    modalCallback = null;
}

function handleModalConfirm() {
    const callback = modalCallback;
    closeModal();
    callback?.();
}

/* Общие утилиты */
async function fetchJson(url, options = {}) {
    const response = await fetch(url, options);
    let data;

    try {
        data = await response.json();
    } catch {
        throw new Error('Сервер вернул некорректный ответ.');
    }

    if (!response.ok) {
        throw new Error(data?.message || `Ошибка HTTP ${response.status}.`);
    }

    return data;
}

function showApiError(error, prefix = 'Ошибка') {
    showToast(
        `${prefix}: ${error instanceof Error ? error.message : String(error)}`,
        'error'
    );
}

function getValue(id) {
    return document.getElementById(id)?.value ?? '';
}

function setValue(id, value) {
    const element = document.getElementById(id);
    if (element) element.value = value ?? '';
}

function storageGet(key, fallback = null) {
    try {
        return localStorage.getItem(key) ?? fallback;
    } catch {
        return fallback;
    }
}

function storageSet(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Панель продолжает работать, если localStorage недоступен.
    }
}

function storageRemove(key) {
    try {
        localStorage.removeItem(key);
    } catch {
        // Игнорируем недоступность localStorage.
    }
}

function resetImagePreview() {
    const fileInput = document.getElementById('prod-image');
    const preview = document.getElementById('file-preview');
    const image = document.getElementById('file-preview-img');
    const name = document.getElementById('file-preview-name');
    const size = document.getElementById('file-preview-size');

    if (fileInput) fileInput.value = '';
    preview?.classList.remove('active');
    image?.removeAttribute('src');

    if (name) name.textContent = '';
    if (size) size.textContent = '';
}

function resetCategorySelect() {
    const wrapper = document.getElementById('category-select-wrapper');

    wrapper?.querySelectorAll('.custom-select-option').forEach(option => {
        option.classList.remove('selected');
    });

    const triggerText = wrapper?.querySelector('.custom-select-trigger-text');

    if (triggerText) {
        triggerText.textContent = 'Выберите категорию...';
    }

    setValue('prod-category', '');
}

/* Инициализация */
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('confirm-modal-cancel')
        ?.addEventListener('click', closeModal);

    document.getElementById('confirm-modal-confirm')
        ?.addEventListener('click', handleModalConfirm);

    document.getElementById('confirm-modal')
        ?.addEventListener('click', event => {
            if (event.target === event.currentTarget) {
                closeModal();
            }
        });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeModal();
        }
    });

    const savedTab = storageGet(ADMIN_TAB_STORAGE_KEY, 'dashboard-tab');

    switchTab(
        document.getElementById(savedTab)
            ? savedTab
            : 'dashboard-tab'
    );

    initMenuPagination();
    initCustomSelects();
    initCharts();
    initDragAndDrop();
    initAuthForms();
    initCategoriesLogic();
});

/* Вкладки */
function switchTab(tabId) {
    const target = document.getElementById(tabId);

    if (!target?.classList.contains('tab-content')) return;

    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.toggle('active', tab === target);
    });

    const tabIds = [
        'dashboard-tab',
        'menu-tab',
        'categories-tab',
        'orders-tab',
        'bookings-tab'
    ];

    const activeIndex = tabIds.indexOf(tabId);

    document.querySelectorAll('.nav-tab').forEach((button, index) => {
        button.classList.toggle('active', index === activeIndex);
    });

    storageSet(ADMIN_TAB_STORAGE_KEY, tabId);
}

/* Drag-and-drop загрузка изображения */
function initDragAndDrop() {
    const zone = document.getElementById('file-upload-zone');
    const input = document.getElementById('prod-image');
    const preview = document.getElementById('file-preview');
    const removeBtn = document.getElementById('file-preview-remove');

    if (!zone || !input) return;

    zone.addEventListener('click', event => {
        if (removeBtn?.contains(event.target) || preview?.contains(event.target)) {
            return;
        }

        input.click();
    });

    input.addEventListener('change', () => {
        handleFileSelect(input.files?.[0]);
    });

    ['dragenter', 'dragover'].forEach(name => {
        zone.addEventListener(name, event => {
            event.preventDefault();
            event.stopPropagation();
            zone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(name => {
        zone.addEventListener(name, event => {
            event.preventDefault();
            event.stopPropagation();
            zone.classList.remove('dragover');
        });
    });

    zone.addEventListener('drop', event => {
        const files = event.dataTransfer?.files;

        if (!files?.length) return;

        try {
            input.files = files;
        } catch {
            showToast(
                'Не удалось выбрать файл. Попробуйте нажать на область загрузки.',
                'error'
            );
            return;
        }

        handleFileSelect(files[0]);
    });

    removeBtn?.addEventListener('click', event => {
        event.stopPropagation();
        resetImagePreview();
    });
}

function handleFileSelect(file) {
    if (!file) return;

    const input = document.getElementById('prod-image');
    const preview = document.getElementById('file-preview');
    const image = document.getElementById('file-preview-img');
    const name = document.getElementById('file-preview-name');
    const size = document.getElementById('file-preview-size');

    if (!file.type.startsWith('image/')) {
        showToast('Пожалуйста, выберите файл изображения.', 'error');

        if (input) input.value = '';

        return;
    }

    if (name) name.textContent = file.name;

    if (size) {
        size.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} МБ`;
    }

    const reader = new FileReader();

    reader.addEventListener('load', event => {
        if (image && typeof event.target?.result === 'string') {
            image.src = event.target.result;
        }

        preview?.classList.add('active');
    });

    reader.addEventListener('error', () => {
        showToast('Не удалось прочитать изображение.', 'error');
        resetImagePreview();
    });

    reader.readAsDataURL(file);
}

/* Выход и управление блюдами */
function initAuthForms() {
    document.getElementById('logout-btn')?.addEventListener('click', () => {
        showConfirm(
            'Вы действительно хотите выйти из панели управления?',
            async () => {
                storageRemove('ogonyok_currentUser');

                if (typeof window.clearClientCart === 'function') {
                    window.clearClientCart();
                }

                try {
                    const data = await fetchJson(
                        'php/api/auth.php?action=logout'
                    );

                    if (data.success) {
                        window.location.href = 'index.php';
                    } else {
                        showToast(
                            data.message || 'Не удалось выйти из панели.',
                            'error'
                        );
                    }
                } catch (error) {
                    showApiError(error, 'Ошибка выхода');
                }
            },
            'Выход из панели'
        );
    });

    const form = document.getElementById('add-product-form');

    form?.addEventListener('submit', async event => {
        event.preventDefault();

        const id = getValue('prod-id').trim();
        const categoryId = Number.parseInt(getValue('prod-category'), 10);
        const name = getValue('prod-name').trim();
        const price = Number.parseFloat(getValue('prod-price'));
        const description = getValue('prod-desc').trim();
        const imageInput = document.getElementById('prod-image');

        if (!Number.isInteger(categoryId) || categoryId <= 0) {
            showToast('Выберите категорию блюда.', 'warning');
            return;
        }

        if (!name) {
            showToast('Укажите название блюда.', 'warning');
            return;
        }

        if (!Number.isFinite(price) || price < 0) {
            showToast('Укажите корректную цену блюда.', 'warning');
            return;
        }

        const submitBtn = document.getElementById('prod-submit-btn');

        if (submitBtn) submitBtn.disabled = true;

        try {
            let imagePath = getValue('prod-existing-image');

            if (imageInput?.files?.length) {
                const formData = new FormData();

                formData.append('image', imageInput.files[0]);

                const uploaded = await fetchJson('php/api/upload.php', {
                    method: 'POST',
                    body: formData
                });

                if (!uploaded.success || !uploaded.image_path) {
                    throw new Error(
                        uploaded.message || 'Не удалось загрузить изображение.'
                    );
                }

                imagePath = uploaded.image_path;
            } else if (!id && !imagePath) {
                showToast(
                    'Пожалуйста, выберите изображение блюда.',
                    'warning'
                );
                return;
            }

            const payload = {
                id: id ? Number.parseInt(id, 10) : null,
                category_id: categoryId,
                name,
                price,
                description,
                image_path: imagePath
            };

            const action = id ? 'update' : 'add';

            const data = await fetchJson(
                `php/api/products.php?action=${action}`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                }
            );

            if (!data.success) {
                throw new Error(
                    data.message || 'Не удалось сохранить блюдо.'
                );
            }

            showToast(
                id
                    ? 'Блюдо успешно обновлено!'
                    : 'Блюдо успешно добавлено в меню!',
                'success'
            );

            setTimeout(() => window.location.reload(), 1200);
        } catch (error) {
            showApiError(error, 'Не удалось сохранить блюдо');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    document.getElementById('prod-cancel-btn')
        ?.addEventListener('click', function () {
            setValue('prod-id', '');

            form?.reset();

            setValue('prod-existing-image', '');
            resetCategorySelect();
            resetImagePreview();

            document.getElementById('prod-image')
                ?.setAttribute('required', 'required');

            const title = document.getElementById('product-form-title');
            const submitBtn = document.getElementById('prod-submit-btn');

            if (title) title.textContent = 'Добавить новое блюдо';
            if (submitBtn) submitBtn.textContent = 'Добавить в меню';

            this.style.display = 'none';
        });
}

function editProduct(button) {
    const row = button?.closest('tr');

    if (!row) return;

    const id = row.getAttribute('data-id') || '';
    const categoryId = row.getAttribute('data-category-id') || '';
    const imagePath = row.getAttribute('data-image') || '';

    setValue('prod-id', id);
    setValue('prod-name', row.getAttribute('data-name') || '');
    setValue('prod-price', row.getAttribute('data-price') || '');
    setValue('prod-desc', row.getAttribute('data-desc') || '');
    setValue('prod-existing-image', imagePath);
    setValue('prod-category', categoryId);

    const wrapper = document.getElementById('category-select-wrapper');
    const triggerText = wrapper?.querySelector('.custom-select-trigger-text');

    let categoryName = 'Выберите категорию...';

    wrapper?.querySelectorAll('.custom-select-option').forEach(option => {
        const selected = option.getAttribute('data-value') === categoryId;

        option.classList.toggle('selected', selected);

        if (selected) {
            categoryName = option.textContent;
        }
    });

    if (triggerText) {
        triggerText.textContent = categoryName;
    }

    const input = document.getElementById('prod-image');

    if (input) {
        input.value = '';
        input.removeAttribute('required');
    }

    const preview = document.getElementById('file-preview');
    const image = document.getElementById('file-preview-img');
    const name = document.getElementById('file-preview-name');
    const size = document.getElementById('file-preview-size');

    if (imagePath) {
        if (image) image.src = imagePath;

        if (name) {
            name.textContent = imagePath.split('/').pop() || 'Изображение блюда';
        }

        if (size) size.textContent = 'Существующее изображение';

        preview?.classList.add('active');
    } else {
        resetImagePreview();
    }

    const title = document.getElementById('product-form-title');
    const submitBtn = document.getElementById('prod-submit-btn');
    const cancelBtn = document.getElementById('prod-cancel-btn');

    if (title) title.textContent = 'Редактировать блюдо';
    if (submitBtn) submitBtn.textContent = 'Сохранить изменения';
    if (cancelBtn) cancelBtn.style.display = 'inline-block';

    document.getElementById('product-form-card')
        ?.scrollIntoView({ behavior: 'smooth' });
}

async function deleteProduct(id) {
    showConfirm(
        'Вы действительно хотите удалить это блюдо из меню?',
        async () => {
            try {
                const data = await fetchJson(
                    `php/api/products.php?action=delete&id=${encodeURIComponent(id)}`,
                    { method: 'POST' }
                );

                if (!data.success) {
                    throw new Error(data.message || 'Не удалось удалить блюдо.');
                }

                showToast(data.message || 'Блюдо удалено.', 'success');

                setTimeout(() => window.location.reload(), 1000);
            } catch (error) {
                showApiError(error, 'Ошибка удаления блюда');
            }
        },
        'Удаление блюда'
    );
}

/* Статусы заказов и бронирований */
async function updateOrderStatus(id, status) {
    try {
        const data = await fetchJson(
            'php/api/orders.php?action=update_status',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id, status })
            }
        );

        if (!data.success) {
            throw new Error(
                data.message || 'Не удалось обновить статус заказа.'
            );
        }

        showToast(`Статус заказа #${id} успешно обновлён!`, 'success');
    } catch (error) {
        showApiError(error, 'Ошибка обновления заказа');
    }
}

async function updateBookingStatus(id, status) {
    try {
        const data = await fetchJson(
            'php/api/booking.php?action=update_status',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id, status })
            }
        );

        if (!data.success) {
            throw new Error(
                data.message || 'Не удалось обновить статус бронирования.'
            );
        }

        showToast('Статус бронирования успешно обновлён!', 'success');
    } catch (error) {
        showApiError(error, 'Ошибка обновления бронирования');
    }
}

/* Пагинация меню */
function initMenuPagination() {
    const tbody = document.querySelector('#products-table tbody');

    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr'));
    const totalPages = Math.max(1, Math.ceil(rows.length / ITEMS_PER_PAGE));

    const pages = document.getElementById('menu-pagination-pages');
    const pagination = document.getElementById('menu-pagination');
    const prev = document.getElementById('menu-prev-btn');
    const next = document.getElementById('menu-next-btn');

    function renderControls() {
        if (!pages) return;

        pages.replaceChildren();

        if (totalPages <= 1) {
            if (pagination) pagination.style.display = 'none';
            return;
        }

        if (pagination) pagination.style.display = 'flex';

        if (prev) prev.disabled = currentMenuPage === 1;
        if (next) next.disabled = currentMenuPage === totalPages;

        for (let page = 1; page <= totalPages; page++) {
            const button = document.createElement('button');

            button.type = 'button';
            button.className =
                `pagination-page-btn${page === currentMenuPage ? ' active' : ''}`;
            button.textContent = String(page);

            button.addEventListener('click', () => showPage(page));

            pages.appendChild(button);
        }
    }

    function showPage(page) {
        currentMenuPage = Math.min(Math.max(1, page), totalPages);

        const start = (currentMenuPage - 1) * ITEMS_PER_PAGE;

        rows.forEach((row, index) => {
            row.style.display =
                index >= start && index < start + ITEMS_PER_PAGE ? '' : 'none';
        });

        renderControls();
    }

    if (prev) {
        prev.onclick = () => {
            if (currentMenuPage > 1) {
                showPage(currentMenuPage - 1);
            }
        };
    }

    if (next) {
        next.onclick = () => {
            if (currentMenuPage < totalPages) {
                showPage(currentMenuPage + 1);
            }
        };
    }

    showPage(currentMenuPage);
}

/* Кастомные селекты */
function initCustomSelects() {
    document.querySelectorAll('.custom-select-container').forEach(container => {
        const trigger = container.querySelector('.custom-select-trigger');
        const triggerText = container.querySelector('.custom-select-trigger-text');
        const options = container.querySelectorAll('.custom-select-option');

        trigger?.addEventListener('click', event => {
            event.stopPropagation();

            document.querySelectorAll('.custom-select-container').forEach(other => {
                if (other !== container) {
                    other.classList.remove('open');
                }
            });

            container.classList.toggle('open');
        });

        options.forEach(option => {
            option.addEventListener('click', async event => {
                event.stopPropagation();

                const value = option.getAttribute('data-value') ?? '';

                if (triggerText) {
                    triggerText.textContent = option.textContent || '';
                }

                options.forEach(item => {
                    item.classList.toggle('selected', item === option);
                });

                if (container.classList.contains('status-select-container')) {
                    const type = container.getAttribute('data-type');
                    const id = Number.parseInt(
                        container.getAttribute('data-id'),
                        10
                    );

                    container.setAttribute('data-status', value);

                    if (Number.isInteger(id)) {
                        if (type === 'order') {
                            await updateOrderStatus(id, value);
                        }

                        if (type === 'booking') {
                            await updateBookingStatus(id, value);
                        }
                    }
                } else if (
                    container.classList.contains('category-select-container')
                ) {
                    const input = document.getElementById('prod-category');

                    if (input) {
                        input.value = value;
                        input.dispatchEvent(
                            new Event('input', { bubbles: true })
                        );
                        input.dispatchEvent(
                            new Event('change', { bubbles: true })
                        );
                    }
                }

                container.classList.remove('open');
            });
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.custom-select-container.open').forEach(
            container => container.classList.remove('open')
        );
    });
}

/* Графики Chart.js */
function initCharts() {
    if (typeof window.Chart !== 'function') return;

    const salesData = window.salesDynamicsData;
    const topDishes = window.topDishesData;
    const font = 'Poppins';

    const salesCanvas = document.getElementById('salesDynamicsChart');

    if (salesCanvas && salesData && typeof salesData === 'object') {
        const context = salesCanvas.getContext('2d');

        if (context) {
            const gradient = context.createLinearGradient(0, 0, 0, 250);

            gradient.addColorStop(0, 'rgba(253, 101, 0, 0.4)');
            gradient.addColorStop(1, 'rgba(253, 101, 0, 0)');

            new Chart(salesCanvas, {
                type: 'line',
                data: {
                    labels: Object.keys(salesData),
                    datasets: [{
                        label: 'Выручка (₽)',
                        data: Object.values(salesData).map(value => Number(value) || 0),
                        borderColor: '#FD6500',
                        borderWidth: 3,
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#FD6500',
                        pointBorderColor: '#141414',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(20,20,20,.95)',
                            titleFont: {
                                family: font,
                                size: 12
                            },
                            bodyFont: {
                                family: font,
                                size: 13,
                                weight: 'bold'
                            },
                            borderColor: 'rgba(253,101,0,.3)',
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false,
                            callbacks: {
                                label: context =>
                                    `${Number(context.parsed.y || 0).toLocaleString('ru-RU')} ₽`
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(255,255,255,.04)'
                            },
                            ticks: {
                                color: '#a0a0a0',
                                font: {
                                    family: font,
                                    size: 11
                                }
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(255,255,255,.04)'
                            },
                            ticks: {
                                color: '#a0a0a0',
                                font: {
                                    family: font,
                                    size: 11
                                },
                                callback: value =>
                                    `${Number(value).toLocaleString('ru-RU')} ₽`
                            }
                        }
                    }
                }
            });
        }
    }

    const topCanvas = document.getElementById('topDishesChart');

    if (topCanvas && Array.isArray(topDishes)) {
        new Chart(topCanvas, {
            type: 'bar',
            data: {
                labels: topDishes.map(
                    dish => String(dish.name ?? 'Без названия')
                ),
                datasets: [{
                    label: 'Продано порций',
                    data: topDishes.map(dish => Number(dish.qty) || 0),
                    backgroundColor: '#FD6500',
                    hoverBackgroundColor: '#e05600',
                    borderRadius: 5,
                    borderSkipped: false
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(20,20,20,.95)',
                        titleFont: {
                            family: font,
                            size: 12
                        },
                        bodyFont: {
                            family: font,
                            size: 13,
                            weight: 'bold'
                        },
                        borderColor: 'rgba(253,101,0,.3)',
                        borderWidth: 1,
                        padding: 10,
                        displayColors: false,
                        callbacks: {
                            label: context =>
                                `Продано: ${context.parsed.x} шт.`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255,255,255,.04)'
                        },
                        ticks: {
                            color: '#a0a0a0',
                            font: {
                                family: font,
                                size: 11
                            },
                            precision: 0
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#f3f3f3',
                            font: {
                                family: font,
                                size: 12,
                                weight: '500'
                            }
                        }
                    }
                }
            }
        });
    }
}

/* Категории */
function initCategoriesLogic() {
    const nameInput = document.getElementById('cat-name');
    const slugInput = document.getElementById('cat-slug');

    if (nameInput && slugInput) {
        nameInput.addEventListener('input', () => {
            slugInput.value = generateSlugJS(nameInput.value);
        });
    }

    const form = document.getElementById('category-form');

    form?.addEventListener('submit', async event => {
        event.preventDefault();

        const id = getValue('cat-id').trim();
        const name = getValue('cat-name').trim();
        const slug = getValue('cat-slug').trim();
        const sortOrder = Number.parseInt(getValue('cat-sort'), 10);

        if (!name || !slug) {
            showToast(
                'Укажите название и URL-идентификатор категории.',
                'warning'
            );
            return;
        }

        if (!Number.isInteger(sortOrder)) {
            showToast(
                'Укажите корректный порядок сортировки.',
                'warning'
            );
            return;
        }

        const button = document.getElementById('cat-submit-btn');

        if (button) button.disabled = true;

        try {
            const action = id ? 'update' : 'add';

            const payload = {
                id: id ? Number.parseInt(id, 10) : null,
                name,
                slug,
                sort_order: sortOrder
            };

            const data = await fetchJson(
                `php/api/categories.php?action=${action}`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                }
            );

            if (!data.success) {
                throw new Error(
                    data.message || 'Не удалось сохранить категорию.'
                );
            }

            showToast(data.message || 'Категория сохранена.', 'success');

            setTimeout(() => window.location.reload(), 1200);
        } catch (error) {
            showApiError(error, 'Ошибка сохранения категории');
        } finally {
            if (button) button.disabled = false;
        }
    });

    document.getElementById('cat-cancel-btn')
        ?.addEventListener('click', function () {
            setValue('cat-id', '');

            form?.reset();

            const title = document.getElementById('category-form-title');
            const button = document.getElementById('cat-submit-btn');

            if (title) {
                title.textContent = 'Добавить новую категорию';
            }

            if (button) {
                button.textContent = 'Добавить категорию';
            }

            this.style.display = 'none';
        });
}

function generateSlugJS(value) {
    const map = {
        а: 'a',
        б: 'b',
        в: 'v',
        г: 'g',
        д: 'd',
        е: 'e',
        ё: 'yo',
        ж: 'zh',
        з: 'z',
        и: 'i',
        й: 'y',
        к: 'k',
        л: 'l',
        м: 'm',
        н: 'n',
        о: 'o',
        п: 'p',
        р: 'r',
        с: 's',
        т: 't',
        у: 'u',
        ф: 'f',
        х: 'h',
        ц: 'ts',
        ч: 'ch',
        ш: 'sh',
        щ: 'shch',
        ъ: '',
        ы: 'y',
        ь: '',
        э: 'e',
        ю: 'yu',
        я: 'ya'
    };

    return String(value ?? '')
        .toLowerCase()
        .split('')
        .map(char => map[char] ?? char)
        .join('')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/[\s-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function editCategory(button) {
    const row = button?.closest('tr');

    if (!row) return;

    setValue('cat-id', row.getAttribute('data-id') || '');
    setValue('cat-name', row.getAttribute('data-name') || '');
    setValue('cat-slug', row.getAttribute('data-slug') || '');
    setValue('cat-sort', row.getAttribute('data-sort') || '0');

    const title = document.getElementById('category-form-title');
    const submitBtn = document.getElementById('cat-submit-btn');
    const cancelBtn = document.getElementById('cat-cancel-btn');

    if (title) title.textContent = 'Редактировать категорию';
    if (submitBtn) submitBtn.textContent = 'Сохранить изменения';
    if (cancelBtn) cancelBtn.style.display = 'inline-block';

    document.getElementById('category-form')
        ?.scrollIntoView({ behavior: 'smooth' });
}

async function deleteCategory(id) {
    showConfirm(
        'Вы действительно хотите удалить эту категорию? В ней не должно быть блюд.',
        async () => {
            try {
                const data = await fetchJson(
                    `php/api/categories.php?action=delete&id=${encodeURIComponent(id)}`,
                    { method: 'POST' }
                );

                if (!data.success) {
                    throw new Error(
                        data.message || 'Не удалось удалить категорию.'
                    );
                }

                showToast(data.message || 'Категория удалена.', 'success');

                setTimeout(() => window.location.reload(), 1000);
            } catch (error) {
                showApiError(error, 'Ошибка удаления категории');
            }
        },
        'Удаление категории'
    );
}

/* Архивация */
async function archiveRecords(action, title, question, progressMessage) {
    showConfirm(
        question,
        async () => {
            openModal(title, progressMessage, null, {
                hideCancel: true,
                confirmText: 'Выполняется...',
                disabled: true
            });

            try {
                const data = await fetchJson(
                    `php/api/admin.php?action=${action}`,
                    { method: 'POST' }
                );

                openModal(
                    'Готово',
                    data.message || 'Операция завершена.',
                    () => window.location.reload(),
                    {
                        hideCancel: true,
                        confirmText: 'Отлично'
                    }
                );
            } catch (error) {
                openModal(
                    'Ошибка',
                    error instanceof Error ? error.message : String(error),
                    closeModal,
                    {
                        hideCancel: true,
                        confirmText: 'Закрыть'
                    }
                );
            }
        },
        title
    );
}

function resetOrders() {
    archiveRecords(
        'archive_orders',
        'Архивация заказов',
        'Перенести все заказы в архив?',
        'Заказы архивируются. Пожалуйста, подождите...'
    );
}

function resetBookings() {
    archiveRecords(
        'archive_bookings',
        'Архивация бронирований',
        'Перенести все бронирования в архив?',
        'Бронирования архивируются. Пожалуйста, подождите...'
    );
}

/* Восстановление */
async function restoreProduct(id) {
    showConfirm(
        'Вы действительно хотите восстановить это блюдо в меню?',
        async () => {
            try {
                const data = await fetchJson(
                    `php/api/products.php?action=restore&id=${encodeURIComponent(id)}`,
                    { method: 'POST' }
                );

                if (!data.success) {
                    throw new Error(
                        data.message || 'Не удалось восстановить блюдо.'
                    );
                }

                showToast(data.message || 'Блюдо восстановлено.', 'success');

                setTimeout(() => window.location.reload(), 1000);
            } catch (error) {
                showApiError(error, 'Ошибка восстановления блюда');
            }
        },
        'Восстановление блюда'
    );
}

async function restoreCategory(id) {
    showConfirm(
        'Вы действительно хотите восстановить эту категорию меню?',
        async () => {
            try {
                const data = await fetchJson(
                    `php/api/categories.php?action=restore&id=${encodeURIComponent(id)}`,
                    { method: 'POST' }
                );

                if (!data.success) {
                    throw new Error(
                        data.message || 'Не удалось восстановить категорию.'
                    );
                }

                showToast(data.message || 'Категория восстановлена.', 'success');

                setTimeout(() => window.location.reload(), 1000);
            } catch (error) {
                showApiError(error, 'Ошибка восстановления категории');
            }
        },
        'Восстановление категории'
    );
}