'use strict';

let cart = [];
let cartInitialized = false;
let cartBusy = false;
let addressLoadPromise = null;

const MAX_ITEM_QUANTITY = 10;
const MAX_CART_QUANTITY = 50;

const cartToggle = document.getElementById('cart-toggle');
const mobileCartButton = document.getElementById('mobile-cart-btn');
const cartSidebar = document.getElementById('cart-sidebar');
const cartOverlay = document.getElementById('cart-overlay');
const cartClose = document.getElementById('cart-close');
const cartItemsEl = document.getElementById('cart-items');
const cartTotalEl = document.getElementById('cart-total-price');
const cartFooter = document.getElementById('cart-footer');
const cartOrderBtn = document.querySelector('.cart-order-btn');
const cartCountEls = document.querySelectorAll('.cart-count');

const checkoutModal = document.getElementById('checkout-modal');
const checkoutClose = document.getElementById('checkout-close');
const checkoutFormContainer = document.getElementById('checkout-form-container');
const checkoutConfirmBtn = document.getElementById('checkout-confirm-btn');
const successModal = document.getElementById('cart-modal');

const CART_GUEST_KEY = 'ogonyok_cart_guest';
const CART_USER_PREFIX = 'ogonyok_cart_';

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);
}

function getCurrentCartKey() {
    const user = window.currentUser;

    return user && user.id != null
        ? `${CART_USER_PREFIX}${user.id}`
        : CART_GUEST_KEY;
}

function readStoredCart(key = getCurrentCartKey()) {
    try {
        const stored = localStorage.getItem(key);

        if (!stored) return [];

        const parsed = JSON.parse(stored);

        if (!Array.isArray(parsed)) return [];

        return parsed
            .map(item => ({
                id: item.id != null && item.id !== ''
                    ? Number(item.id)
                    : null,
                name: String(item.name ?? ''),
                price: Number(item.price),
                image: String(item.image ?? ''),
                qty: Math.floor(Number(item.qty))
            }))
            .filter(item =>
                item.name &&
                Number.isFinite(item.price) &&
                item.price >= 0 &&
                Number.isFinite(item.qty) &&
                item.qty > 0
            );
    } catch (error) {
        console.error('Не удалось прочитать корзину:', error);
        return [];
    }
}

function writeStoredCart() {
    try {
        localStorage.setItem(getCurrentCartKey(), JSON.stringify(cart));
    } catch (error) {
        console.error('Не удалось сохранить корзину:', error);
    }
}

function formatPrice(value) {
    return new Intl.NumberFormat('ru-RU', {
        maximumFractionDigits: 2
    }).format(value);
}

function getCartTotalQuantity() {
    return cart.reduce((total, item) => total + item.qty, 0);
}

function showCartLimitMessage(message) {
    let notification = document.getElementById('cart-limit-notification');

    if (!notification) {
        notification = document.createElement('div');
        notification.id = 'cart-limit-notification';
        notification.className = 'cart-limit-notification';
        notification.setAttribute('role', 'status');
        notification.setAttribute('aria-live', 'polite');
        document.body.appendChild(notification);
    }

    notification.textContent = message;
    notification.classList.add('active');

    clearTimeout(notification.hideTimeout);

    notification.hideTimeout = setTimeout(() => {
        notification.classList.remove('active');
    }, 3000);
}

function enforceCartLimits(items) {
    if (!Array.isArray(items)) return [];

    let totalQuantity = 0;
    const limitedCart = [];

    for (const item of items) {
        const quantity = Math.floor(Number(item.qty));

        if (!Number.isFinite(quantity) || quantity <= 0) {
            continue;
        }

        const allowedQuantity = Math.min(
            quantity,
            MAX_ITEM_QUANTITY,
            MAX_CART_QUANTITY - totalQuantity
        );

        if (allowedQuantity <= 0) {
            break;
        }

        limitedCart.push({
            ...item,
            qty: allowedQuantity
        });

        totalQuantity += allowedQuantity;

        if (totalQuantity >= MAX_CART_QUANTITY) {
            break;
        }
    }

    return limitedCart;
}

function updateCartCounters() {
    const totalItems = getCartTotalQuantity();

    cartCountEls.forEach(element => {
        element.textContent = String(totalItems);
        element.dataset.count = String(totalItems);
        element.style.display = totalItems > 0 ? 'flex' : 'none';
    });

    document.querySelectorAll('.mobile-cart__count').forEach(element => {
        element.textContent = String(totalItems);
        element.setAttribute('aria-label', `Товаров в корзине: ${totalItems}`);
    });

    if (typeof window.updateMobileCartCount === 'function') {
        window.updateMobileCartCount();
    }
}

function setBodyScrollLock() {
    const cartIsOpen = cartSidebar?.classList.contains('active');
    const checkoutIsOpen = checkoutModal?.classList.contains('active');
    const successIsOpen = successModal?.classList.contains('active');

    document.body.style.overflow =
        cartIsOpen || checkoutIsOpen || successIsOpen
            ? 'hidden'
            : '';
}

function openCart() {
    cartSidebar?.classList.add('active');
    cartOverlay?.classList.add('active');
    setBodyScrollLock();
}

function closeCart() {
    cartSidebar?.classList.remove('active');
    cartOverlay?.classList.remove('active');
    setBodyScrollLock();
}

function openCheckout() {
    if (!checkoutModal) return;

    checkoutModal.classList.add('active');
    setBodyScrollLock();
}

function closeCheckout() {
    checkoutModal?.classList.remove('active');
    setBodyScrollLock();
}

function closeSuccessModal() {
    successModal?.classList.remove('active');
    setBodyScrollLock();
}

cartToggle?.addEventListener('click', openCart);

mobileCartButton?.addEventListener('click', event => {
    event.preventDefault();
    openCart();
});

cartClose?.addEventListener('click', closeCart);
cartOverlay?.addEventListener('click', closeCart);
checkoutClose?.addEventListener('click', closeCheckout);

checkoutModal?.addEventListener('click', event => {
    if (event.target === checkoutModal) {
        closeCheckout();
    }
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        closeCart();
        closeCheckout();
        closeSuccessModal();
    }
});

function addToCart(name, price, image, productId) {
    const normalizedName = String(name ?? '').trim();
    const normalizedPrice = Number(price);
    const normalizedId = productId != null && productId !== ''
        ? Number(productId)
        : null;

    if (
        !normalizedName ||
        !Number.isFinite(normalizedPrice) ||
        normalizedPrice < 0
    ) {
        console.error('Невозможно добавить товар: некорректные данные.');
        return false;
    }

    const existingItem = cart.find(item =>
        normalizedId != null && item.id != null
            ? Number(item.id) === normalizedId
            : item.name === normalizedName
    );

    if (existingItem && existingItem.qty >= MAX_ITEM_QUANTITY) {
        showCartLimitMessage(
            `Можно добавить не более ${MAX_ITEM_QUANTITY} штук одного блюда.`
        );
        return false;
    }

    if (getCartTotalQuantity() >= MAX_CART_QUANTITY) {
        showCartLimitMessage(
            `В корзине может быть не более ${MAX_CART_QUANTITY} товаров.`
        );
        return false;
    }

    if (existingItem) {
        existingItem.qty += 1;
    } else {
        cart.push({
            id: Number.isInteger(normalizedId) && normalizedId > 0
                ? normalizedId
                : null,
            name: normalizedName,
            price: normalizedPrice,
            image: String(image ?? ''),
            qty: 1
        });
    }

    saveCart();
    renderCart();

    return true;
}

function removeFromCart(index) {
    if (!Number.isInteger(index) || !cart[index]) return;

    cart.splice(index, 1);

    saveCart();
    renderCart();
}

function changeQty(index, delta) {
    if (!Number.isInteger(index) || !cart[index]) return;

    const change = Number(delta);

    if (!Number.isFinite(change) || !Number.isInteger(change)) {
        return;
    }

    if (change > 0) {
        if (cart[index].qty >= MAX_ITEM_QUANTITY) {
            showCartLimitMessage(
                `Можно заказать не более ${MAX_ITEM_QUANTITY} штук одного блюда.`
            );
            return;
        }

        if (getCartTotalQuantity() >= MAX_CART_QUANTITY) {
            showCartLimitMessage(
                `В корзине может быть не более ${MAX_CART_QUANTITY} товаров.`
            );
            return;
        }
    }

    cart[index].qty += change;

    if (cart[index].qty <= 0) {
        cart.splice(index, 1);
    }

    saveCart();
    renderCart();
}

function saveCart() {
    writeStoredCart();
    updateCartCounters();

    if (!window.currentUser) return;

    fetch('php/api/cart.php?action=save', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ cart })
    }).catch(error => {
        console.error('Не удалось синхронизировать корзину с сервером:', error);
    });
}

function getAddressText(address) {
    let text = `${address.label || 'Адрес'}: ул. ${address.street || ''}, д. ${address.house || ''}`;

    if (address.apartment) {
        text += `, кв./офис ${address.apartment}`;
    }

    return text;
}

function renderAddressForm() {
    if (!cartFooter || !checkoutFormContainer) return;

    cartFooter.querySelector('.cart-address-form')?.remove();
    cartFooter.querySelector('.cart-auth-warning')?.remove();

    if (!window.currentUser) {
        const warning = document.createElement('div');

        warning.className = 'cart-auth-warning';
        warning.innerHTML = `
            <p>Для оформления заказа необходимо войти в аккаунт.</p>
            <a href="login.php">Войти</a>
        `;

        cartFooter.insertBefore(warning, cartFooter.firstChild);

        if (cartOrderBtn) {
            cartOrderBtn.disabled = true;
        }

        checkoutFormContainer.replaceChildren();
        return;
    }

    if (cartOrderBtn) {
        cartOrderBtn.disabled = cart.length === 0 || cartBusy;
    }

    const addresses = Array.isArray(window.currentUser.addresses)
        ? window.currentUser.addresses
        : [];

    const form = document.createElement('div');

    form.className = 'cart-address-form';

    const addressOptions = addresses.map(address => `
        <div
            class="custom-select-option"
            data-value="${escapeHTML(address.id)}"
        >${escapeHTML(getAddressText(address))}</div>
    `).join('');

    const firstAddress = addresses[0] || null;

    form.innerHTML = `
        <h4>Адрес доставки</h4>

        ${firstAddress ? `
            <div class="cart-address-select-wrap">
                <span class="cart-address-select-label" id="cart-address-select-label">
                    Выберите адрес доставки:
                </span>

                <div class="custom-select-container" id="cart-address-custom-select">
                    <button
                        type="button"
                        class="custom-select-trigger"
                        aria-labelledby="cart-address-select-label"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <span class="custom-select-trigger-text">${escapeHTML(getAddressText(firstAddress))}</span>
                        <span class="custom-select-arrow"></span>
                    </button>

                    <div class="custom-select-options">
                        ${addressOptions}
                        <div class="custom-select-option" data-value="new">
                            + Новый адрес...
                        </div>
                    </div>

                    <input
                        type="hidden"
                        id="cart-address-select"
                        value="${escapeHTML(firstAddress.id)}"
                    >
                </div>
            </div>
        ` : ''}

        <div id="cart-new-address-fields" style="display: ${firstAddress ? 'none' : 'block'};">
            <div class="cart-address-field">
                <input
                    type="text"
                    id="cart-city"
                    placeholder="Город"
                    value="Ухта"
                    required
                    readonly
                >
            </div>

            <div class="cart-address-field">
                <input
                    type="text"
                    id="cart-street"
                    placeholder="Улица (например: Ленина)"
                    autocomplete="street-address"
                    required
                >
            </div>

            <div class="cart-address-grid">
                <input
                    type="text"
                    id="cart-house"
                    placeholder="Дом"
                    required
                >

                <input
                    type="text"
                    id="cart-entrance"
                    placeholder="Подъезд"
                >

                <input
                    type="text"
                    id="cart-apartment"
                    placeholder="Кв./Офис"
                >
            </div>

            <div class="cart-address-field">
                <input
                    type="text"
                    id="cart-address-label"
                    placeholder="Название адреса (например: Дом)"
                >
            </div>

            <label class="cart-save-address">
                <input type="checkbox" id="cart-save-profile" checked>
                <span class="custom-checkbox"></span>
                Сохранить адрес в профиле
            </label>
        </div>

        <div class="cart-comment-field">
            <textarea
                id="cart-comment"
                placeholder="Примечание к доставке (например: домофон 15#)"
            ></textarea>
        </div>
    `;

    checkoutFormContainer.replaceChildren(form);

    const customSelect = form.querySelector('#cart-address-custom-select');
    const hiddenInput = form.querySelector('#cart-address-select');
    const newAddressFields = form.querySelector('#cart-new-address-fields');

    if (customSelect && hiddenInput && newAddressFields) {
        const trigger = customSelect.querySelector('.custom-select-trigger');
        const triggerText = customSelect.querySelector('.custom-select-trigger-text');
        const optionsContainer = customSelect.querySelector('.custom-select-options');

        trigger?.addEventListener('click', event => {
            event.stopPropagation();

            const isOpen = customSelect.classList.toggle('open');
            trigger.setAttribute('aria-expanded', String(isOpen));
        });

        customSelect.querySelectorAll('.custom-select-option').forEach(option => {
            if (option.dataset.value === hiddenInput.value) {
                option.classList.add('selected');
            }

            option.addEventListener('click', event => {
                event.stopPropagation();

                customSelect.querySelectorAll('.custom-select-option').forEach(item => {
                    item.classList.toggle('selected', item === option);
                });

                hiddenInput.value = option.dataset.value || '';
                triggerText.textContent = option.textContent.trim();

                customSelect.classList.remove('open');
                trigger?.setAttribute('aria-expanded', 'false');

                newAddressFields.style.display =
                    hiddenInput.value === 'new' ? 'block' : 'none';

                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        document.addEventListener('click', event => {
            if (!customSelect.contains(event.target)) {
                customSelect.classList.remove('open');
                trigger?.setAttribute('aria-expanded', 'false');
            }
        });

        optionsContainer?.addEventListener('click', event => {
            event.stopPropagation();
        });
    }

    ['cart-street', 'cart-house'].forEach(id => {
        const field = form.querySelector(`#${id}`);

        field?.addEventListener('input', () => {
            field.style.borderColor = '';
        });
    });
}

function renderCart() {
    updateCartCounters();

    if (cartTotalEl) {
        const total = cart.reduce(
            (sum, item) => sum + item.price * item.qty,
            0
        );

        cartTotalEl.textContent = `${formatPrice(total)} ₽`;
    }

    if (cartItemsEl) {
        if (cart.length === 0) {
            cartItemsEl.innerHTML = '<p class="cart-empty">Корзина пуста</p>';
        } else {
            cartItemsEl.innerHTML = cart.map((item, index) => {
                const canIncrease =
                    item.qty < MAX_ITEM_QUANTITY &&
                    getCartTotalQuantity() < MAX_CART_QUANTITY;

                return `
                    <div class="cart-item">
                        <div class="cart-item__image">
                            <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}">
                        </div>

                        <div class="cart-item__info">
                            <div class="cart-item__name">
                                ${escapeHTML(item.name)}
                            </div>

                            <div class="cart-item__price">
                                ${formatPrice(item.price * item.qty)} ₽
                            </div>
                        </div>

                        <div class="cart-item__actions">
                            <div class="cart-item__qty">
                                <button
                                    type="button"
                                    onclick="changeQty(${index}, -1)"
                                    aria-label="Уменьшить количество"
                                >−</button>

                                <span>${item.qty}</span>

                                <button
                                    type="button"
                                    onclick="changeQty(${index}, 1)"
                                    aria-label="Увеличить количество"
                                    ${canIncrease ? '' : 'disabled'}
                                >+</button>
                            </div>

                            <button
                                type="button"
                                class="cart-item__remove"
                                onclick="removeFromCart(${index})"
                            >Удалить</button>
                        </div>
                    </div>
                `;
            }).join('');
        }
    }

    if (cartFooter) {
        cartFooter.style.display = cart.length > 0 ? 'block' : 'none';

        if (cart.length > 0) {
            renderAddressForm();
        } else {
            cartFooter.querySelector('.cart-address-form')?.remove();
            cartFooter.querySelector('.cart-auth-warning')?.remove();

            if (cartOrderBtn) {
                cartOrderBtn.disabled = true;
            }

            checkoutFormContainer?.replaceChildren();
        }
    }
}

cartOrderBtn?.addEventListener('click', () => {
    if (cart.length === 0 || cartBusy) return;

    if (!window.currentUser) {
        alert('Пожалуйста, войдите в систему, чтобы оформить заказ.');
        return;
    }

    closeCart();
    openCheckout();
});

async function parseResponse(response) {
    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.message || 'Ошибка сервера.');
    }

    return data;
}

async function submitOrder() {
    if (cartBusy || cart.length === 0) return;

    if (!window.currentUser) {
        alert('Пожалуйста, войдите в систему, чтобы оформить заказ.');
        return;
    }

    const totalQuantity = getCartTotalQuantity();

    if (totalQuantity > MAX_CART_QUANTITY) {
        showCartLimitMessage(
            `В одном заказе можно оформить не более ${MAX_CART_QUANTITY} товаров.`
        );
        return;
    }

    if (cart.some(item =>
        !Number.isInteger(item.qty) ||
        item.qty < 1 ||
        item.qty > MAX_ITEM_QUANTITY
    )) {
        showCartLimitMessage(
            `Количество одного блюда не должно превышать ${MAX_ITEM_QUANTITY} штук.`
        );
        return;
    }

    const selectEl = document.getElementById('cart-address-select');
    const commentEl = document.getElementById('cart-comment');
    const comment = commentEl?.value.trim() || '';

    let addressId;
    let addressData = null;

    if (selectEl && selectEl.value !== 'new') {
        addressId = Number(selectEl.value);

        if (!Number.isInteger(addressId) || addressId <= 0) {
            alert('Пожалуйста, выберите корректный адрес доставки.');
            return;
        }
    } else {
        const streetEl = document.getElementById('cart-street');
        const houseEl = document.getElementById('cart-house');
        const entranceEl = document.getElementById('cart-entrance');
        const apartmentEl = document.getElementById('cart-apartment');
        const labelEl = document.getElementById('cart-address-label');
        const saveProfileEl = document.getElementById('cart-save-profile');

        const street = streetEl?.value.trim() || '';
        const house = houseEl?.value.trim() || '';

        let hasError = false;

        if (!street) {
            if (streetEl) streetEl.style.borderColor = '#ff3838';
            hasError = true;
        }

        if (!house) {
            if (houseEl) houseEl.style.borderColor = '#ff3838';
            hasError = true;
        }

        if (hasError) {
            alert('Пожалуйста, заполните обязательные поля адреса: улицу и дом.');
            return;
        }

        addressId = 'new';

        addressData = {
            label: labelEl?.value.trim() || '',
            street,
            house,
            entrance: entranceEl?.value.trim() || '',
            apartment: apartmentEl?.value.trim() || '',
            save_to_profile: saveProfileEl?.checked ?? false
        };
    }

    const items = cart.map(item => ({
        product_id: item.id,
        quantity: item.qty
    }));

    if (items.some(item =>
        !Number.isInteger(Number(item.product_id)) ||
        Number(item.product_id) <= 0 ||
        !Number.isInteger(item.quantity) ||
        item.quantity <= 0
    )) {
        alert('Не удалось оформить заказ: проверьте товары в корзине и добавьте их заново через меню.');
        return;
    }

    cartBusy = true;

    if (checkoutConfirmBtn) {
        checkoutConfirmBtn.disabled = true;
        checkoutConfirmBtn.textContent = 'Отправка...';
    }

    if (cartOrderBtn) {
        cartOrderBtn.disabled = true;
        cartOrderBtn.textContent = 'Оформляем...';
    }

    try {
        const body = {
            address_id: addressId,
            comment,
            items
        };

        if (addressData) {
            body.address_data = addressData;
        }

        const response = await fetch('php/api/orders.php?action=create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(body)
        });

        const data = await parseResponse(response);

        if (!data.success) {
            throw new Error(data.message || 'Не удалось оформить заказ.');
        }

        if (successModal) {
            const paragraph = successModal.querySelector('p');

            if (paragraph) {
                paragraph.textContent = '';

                const content = document.createElement('span');
                content.innerHTML = `
                    Заказ №${escapeHTML(data.order_id)} успешно оформлен.<br>
                    Адрес доставки: <strong>${escapeHTML(data.address)}</strong><br>
                    Сумма: <strong>${formatPrice(Number(data.total_price))} ₽</strong><br><br>
                    Мы свяжемся с вами для подтверждения.
                `;

                paragraph.appendChild(content);
            }

            successModal.classList.add('active');
            setBodyScrollLock();
        } else {
            alert(`Заказ №${data.order_id} успешно оформлен.`);
        }

        cart = [];
        writeStoredCart();

        if (window.currentUser) {
            try {
                await fetch('php/api/cart.php?action=save', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ cart })
                });
            } catch (error) {
                console.error('Не удалось синхронизировать очищенную корзину:', error);
            }
        }

        renderCart();

        window.setTimeout(() => {
            closeSuccessModal();
            closeCheckout();
            closeCart();
        }, 3000);
    } catch (error) {
        console.error('Ошибка оформления заказа:', error);
        alert(error.message || 'Ошибка сети. Попробуйте позже.');
    } finally {
        cartBusy = false;

        if (checkoutConfirmBtn) {
            checkoutConfirmBtn.disabled = false;
            checkoutConfirmBtn.textContent = 'Подтвердить заказ';
        }

        if (cartOrderBtn) {
            cartOrderBtn.disabled = cart.length === 0 || !window.currentUser;
            cartOrderBtn.textContent = 'Перейти к оформлению';
        }
    }
}

checkoutConfirmBtn?.addEventListener('click', submitOrder);

document.addEventListener('click', event => {
    if (
        event.target.closest('.cart-modal__btn') ||
        event.target === successModal
    ) {
        closeSuccessModal();
    }
});

async function loadAddresses() {
    if (!window.currentUser) return;

    if (addressLoadPromise) {
        return addressLoadPromise;
    }

    addressLoadPromise = (async () => {
        try {
            const response = await fetch('php/api/addresses.php?action=list');
            const data = await parseResponse(response);

            if (data.success && Array.isArray(data.addresses)) {
                window.currentUser.addresses = data.addresses;
                renderCart();
            }
        } catch (error) {
            console.error('Не удалось загрузить адреса:', error);
        } finally {
            addressLoadPromise = null;
        }
    })();

    return addressLoadPromise;
}

async function initCart() {
    if (cartInitialized) return;

    cartInitialized = true;

    if (window.currentUser) {
        try {
            const response = await fetch('php/api/cart.php?action=get');
            const data = await parseResponse(response);

            cart = data.success && Array.isArray(data.cart)
                ? normalizeCart(data.cart)
                : readStoredCart();
        } catch (error) {
            console.error('Не удалось загрузить корзину с сервера:', error);
            cart = readStoredCart();
        }
    } else {
        cart = readStoredCart(CART_GUEST_KEY);
    }

    const originalQuantity = getCartTotalQuantity();

    cart = enforceCartLimits(cart);

    if (getCartTotalQuantity() !== originalQuantity) {
        console.warn(
            'Количество товаров в корзине ограничено допустимым лимитом.'
        );
    }

    writeStoredCart();
    renderCart();

    if (localStorage.getItem('ogonyok_openCart') === 'true') {
        localStorage.removeItem('ogonyok_openCart');
        window.setTimeout(openCart, 300);
    }

    loadAddresses();
}

function normalizeCart(items) {
    if (!Array.isArray(items)) return [];

    return items.map(item => ({
        id: item.id != null
            ? Number(item.id)
            : item.product_id != null
                ? Number(item.product_id)
                : null,
        name: String(item.name ?? ''),
        price: Number(item.price),
        image: String(item.image ?? item.image_path ?? ''),
        qty: Math.floor(Number(item.qty ?? item.quantity))
    })).filter(item =>
        item.name &&
        Number.isFinite(item.price) &&
        item.price >= 0 &&
        Number.isInteger(item.qty) &&
        item.qty > 0
    );
}

window.addToCart = addToCart;
window.removeFromCart = removeFromCart;
window.changeQty = changeQty;
window.openCart = openCart;
window.closeCart = closeCart;

window.clearClientCart = function () {
    cart = [];
    saveCart();
    renderCart();
};

window.addEventListener('storage', event => {
    if (event.key === getCurrentCartKey()) {
        cart = enforceCartLimits(readStoredCart());
        saveCart();
        renderCart();
    }
});

initCart();