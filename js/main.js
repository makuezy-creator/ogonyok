'use strict';

function initMobileMenu() {
    const burger = document.querySelector('.burger');
    const mobileMenu = document.querySelector('.mobile-menu');

    if (!burger || !mobileMenu) return;

    function closeMenu() {
        burger.classList.remove('active');
        mobileMenu.classList.remove('active');
        document.body.classList.remove('lock');
        burger.setAttribute('aria-expanded', 'false');
    }

    burger.addEventListener('click', () => {
        const isOpen = !mobileMenu.classList.contains('active');

        burger.classList.toggle('active', isOpen);
        mobileMenu.classList.toggle('active', isOpen);
        document.body.classList.toggle('lock', isOpen);

        burger.setAttribute('aria-expanded', String(isOpen));
    });

    mobileMenu.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 992) {
            closeMenu();
        }
    });
}

function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', event => {
            const href = anchor.getAttribute('href');

            if (!href || href === '#') return;

            let target;

            try {
                target = document.querySelector(href);
            } catch {
                return;
            }

            if (!target) return;

            event.preventDefault();

            target.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    ? 'auto'
                    : 'smooth',
                block: 'start'
            });
        });
    });
}

function initHeaderScroll() {
    const header = document.querySelector('.header');

    if (!header) return;

    let previousState = null;
    let ticking = false;

    function updateHeader() {
        const isScrolled = window.scrollY > 30;

        if (previousState !== isScrolled) {
            header.style.background = isScrolled
                ? 'rgba(0, 0, 0, .98)'
                : 'rgba(0, 0, 0, .95)';

            header.style.boxShadow = isScrolled
                ? '0 5px 20px rgba(0, 0, 0, .4)'
                : 'none';

            previousState = isScrolled;
        }

        ticking = false;
    }

    window.addEventListener('scroll', () => {
        if (ticking) return;

        ticking = true;
        window.requestAnimationFrame(updateHeader);
    }, { passive: true });

    updateHeader();
}

function getCartStorageKey() {
    const user = window.currentUser;

    return user && user.id != null
        ? `ogonyok_cart_${user.id}`
        : 'ogonyok_cart_guest';
}

function getCartItems() {
    try {
        const key = getCartStorageKey();
        const storedCart = localStorage.getItem(key);

        if (!storedCart) return [];

        const cart = JSON.parse(storedCart);

        return Array.isArray(cart) ? cart : [];
    } catch (error) {
        console.error('Не удалось загрузить корзину:', error);
        return [];
    }
}

function updateMobileCartCount() {
    const cart = getCartItems();

    const count = cart.reduce((sum, item) => {
        const quantity = Number(item?.qty);

        if (!Number.isFinite(quantity) || quantity <= 0) {
            return sum;
        }

        return sum + quantity;
    }, 0);

    document.querySelectorAll('.mobile-cart__count').forEach(element => {
        element.textContent = String(count);
        element.setAttribute('aria-label', `Товаров в корзине: ${count}`);
    });
}

function cleanupSessionStorage() {
    if (window.currentUser) return;

    try {
        localStorage.removeItem('ogonyok_currentUser');
    } catch (error) {
        console.error('Не удалось очистить данные сессии:', error);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initSmoothScroll();
    initHeaderScroll();
    cleanupSessionStorage();
    updateMobileCartCount();
});

window.addEventListener('storage', event => {
    if (event.key === getCartStorageKey()) {
        updateMobileCartCount();
    }
});

window.updateMobileCartCount = updateMobileCartCount;