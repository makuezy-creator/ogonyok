'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    const revealElements = document.querySelectorAll('[data-reveal]');

    /**---ОТКЛЮЧЕНИЕ АНИМАЦИЙ ПРИ НАСТРОЙКЕ СИСТЕМЫ**---*/

    if (reduceMotion) {
        revealElements.forEach(element => {
            element.classList.add('is-visible');
        });

        return;
    }

    /**---ЭЛЕМЕНТЫ ДЛЯ АНИМАЦИИ ПРИ ОТКРЫТИИ СТРАНИЦЫ**---*/

    const pageElements = document.querySelectorAll(
        '.promo-slide.active .promo-content > *, ' +
        '.menu-hero__content > *, ' +
        '.about-hero__content > *, ' +
        '.contacts-hero__content > *, ' +
        '.booking-hero__content > *, ' +
        '.hero__content > *, ' +
        '.hero-content > *, ' +

        '#login-view:not([style*="display: none"]) .auth-header > *, ' +
        '#login-view:not([style*="display: none"]) .auth-form > *, ' +
        '#login-view:not([style*="display: none"]) .auth-link-text, ' +

        '#profile-view:not([style*="display: none"]) .profile-sidebar > *, ' +
        '#profile-view:not([style*="display: none"]) .profile-content > .profile-section, ' +

        '#register-title, ' +
        '.auth-container > .auth-header > p, ' +
        '#register-form > .form-group, ' +
        '#register-form > .auth-btn, ' +
        '.auth-container > .auth-link-text, ' +

        '.booking-wrapper > .booking-title, ' +
        '.booking-wrapper > .booking-subtitle, ' +
        '#table-booking-form > .form-group, ' +
        '#table-booking-form > .booking-submit-btn'
    );

    /**---ПОСЛЕДОВАТЕЛЬНОЕ ПОЯВЛЕНИЕ ЭЛЕМЕНТОВ**---*/

    pageElements.forEach((element, index) => {
        const animation = element.animate(
            [
                {
                    opacity: 0,
                    transform: 'translateY(24px)'
                },
                {
                    opacity: 1,
                    transform: 'translateY(0)'
                }
            ],
            {
                duration: 700,
                delay: 100 + index * 100,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'both'
            }
        );

        animation.onfinish = () => {
            animation.cancel();
        };
    });

    /**---ПОЯВЛЕНИЕ БЛОКОВ ПРИ ПРОКРУТКЕ**---*/

    if (!revealElements.length) {
        return;
    }

    const observer = new IntersectionObserver(
        entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.12,
            rootMargin: '0px 0px -35px 0px'
        }
    );

    revealElements.forEach(element => {
        observer.observe(element);
    });
});