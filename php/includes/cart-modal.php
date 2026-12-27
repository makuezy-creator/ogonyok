<div class="cart-overlay" id="cart-overlay"></div>

<aside class="cart-sidebar" id="cart-sidebar">
    <div class="cart-header">
        <h3>Корзина</h3>
        <button type="button" class="cart-close" id="cart-close" aria-label="Закрыть корзину">&times;</button>
    </div>

    <div class="cart-items" id="cart-items">
        <p class="cart-empty">Корзина пуста</p>
    </div>

    <div class="cart-footer" id="cart-footer" style="display: none;">
        <div class="cart-total">
            <span>Итого:</span>
            <span id="cart-total-price">0 ₽</span>
        </div>
        <button type="button" class="cart-order-btn">Перейти к оформлению</button>
    </div>
</aside>

<div class="checkout-modal" id="checkout-modal">
    <div class="checkout-modal__content">
        <div class="checkout-modal__header">
            <h3>Оформление заказа</h3>
            <button type="button" id="checkout-close" aria-label="Закрыть оформление заказа">&times;</button>
        </div>
        <div id="checkout-form-container"></div>
        <button type="button" class="checkout-confirm-btn" id="checkout-confirm-btn">Подтвердить заказ</button>
    </div>
</div>

<div class="cart-modal" id="cart-modal">
    <div class="cart-modal__content">
        <div class="cart-modal__icon" aria-hidden="true">✓</div>
        <h3>Заказ оформлен!</h3>
        <p>Мы свяжемся с вами в ближайшее время для подтверждения заказа.</p>
        <button type="button" class="cart-modal__btn">Отлично</button>
    </div>
</div>