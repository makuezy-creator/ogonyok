'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const categoryButtons = document.querySelectorAll('.category-btn');
    const categoryContents = document.querySelectorAll('.category-content');
    const searchInput = document.querySelector('.search input');

    let searchQuery = '';
    let searchTimeout = null;

    const buttonTimers = new WeakMap();

    function animateCards(cards, delay = 45) {
        cards.forEach((card, index) => {
            if (card.hidden) return;

            card.animate(
                [
                    { opacity: 0 },
                    { opacity: 1 }
                ],
                {
                    duration: 350,
                    delay: Math.min(index * delay, 450),
                    easing: 'ease-out',
                    fill: 'none'
                }
            );
        });
    }

    function filterProducts(category, animate = false) {
        const cards = category.querySelectorAll('.product-card');
        let visibleCount = 0;
        const visibleCards = [];

        cards.forEach(card => {
            const title =
                card.querySelector('h3')?.textContent?.trim() || '';

            const matches = title
                .toLocaleLowerCase('ru')
                .includes(searchQuery);

            card.hidden = !matches;

            if (matches) {
                visibleCount++;
                visibleCards.push(card);
            }
        });

        let emptyMessage = category.querySelector('.menu-search-empty');

        if (visibleCount === 0 && cards.length > 0) {
            if (!emptyMessage) {
                emptyMessage = document.createElement('p');

                emptyMessage.className = 'menu-search-empty';
                emptyMessage.textContent = 'Ничего не найдено';

                emptyMessage.style.gridColumn = '1 / -1';
                emptyMessage.style.textAlign = 'center';

                category.appendChild(emptyMessage);
            }
        } else {
            emptyMessage?.remove();
        }

        if (animate && visibleCards.length > 0) {
            animateCards(visibleCards, 20);
        }
    }

    function activateCategory(button) {
        const targetId = button.dataset.category;
        const targetCategory = document.getElementById(targetId);

        if (!targetCategory) return;

        categoryButtons.forEach(item => {
            const isActive = item === button;

            item.classList.toggle('active', isActive);
            item.setAttribute('aria-selected', String(isActive));
        });

        categoryContents.forEach(category => {
            category.classList.toggle(
                'active',
                category === targetCategory
            );
        });

        filterProducts(targetCategory);

        animateCards(
            targetCategory.querySelectorAll('.product-card:not([hidden])')
        );
    }

    categoryButtons.forEach(button => {
        button.addEventListener('click', () => {
            activateCategory(button);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            searchQuery = searchInput.value
                .trim()
                .toLocaleLowerCase('ru');

            clearTimeout(searchTimeout);

            categoryContents.forEach(category => {
                filterProducts(category);
            });

            const activeCategory = document.querySelector(
                '.category-content.active'
            );

            if (!activeCategory) return;

            searchTimeout = window.setTimeout(() => {
                const visibleCards = activeCategory.querySelectorAll(
                    '.product-card:not([hidden])'
                );

                animateCards(visibleCards, 15);
            }, 100);
        });
    }

    document.querySelectorAll('.add-cart').forEach(button => {
        button.addEventListener('click', () => {
            const card = button.closest('.product-card');

            if (!card || button.disabled) return;

            const name =
                card.querySelector('h3')?.textContent?.trim();

            const priceText =
                card.querySelector('.price')?.textContent || '';

            const price = Number(
                priceText
                    .replace(/[^\d.,]/g, '')
                    .replace(',', '.')
            );

            const image =
                card.querySelector('.product-image img')
                    ?.getAttribute('src') || '';

            const productId = card.dataset.productId || null;

            if (
                !name ||
                !Number.isFinite(price) ||
                price < 0
            ) {
                console.error(
                    'Не удалось получить данные товара.'
                );
                return;
            }

            if (typeof window.addToCart !== 'function') {
                console.error(
                    'Функция addToCart не найдена. ' +
                    'Проверь подключение cart.js.'
                );
                return;
            }

            const added = window.addToCart(
                name,
                price,
                image,
                productId
            );

            if (!added) return;

            const previousTimer = buttonTimers.get(button);

            if (previousTimer) {
                clearTimeout(previousTimer);
            }

            if (!button.dataset.originalContent) {
                button.dataset.originalContent = button.innerHTML;
            }

            button.classList.add('added');

            button.innerHTML = `
                <span class="added-check" aria-hidden="true">✓</span>
                <span class="added-text">Добавлено в корзину</span>
            `;

            button.setAttribute(
                'aria-label',
                'Добавлено в корзину'
            );

            const timer = window.setTimeout(() => {
                if (!button.isConnected) return;

                button.innerHTML = button.dataset.originalContent;
                button.classList.remove('added');
                button.removeAttribute('aria-label');

                buttonTimers.delete(button);
            }, 1500);

            buttonTimers.set(button, timer);
        });
    });

    const initialButton = document.querySelector(
        '.category-btn.active'
    );

    if (initialButton) {
        activateCategory(initialButton);
    }
});