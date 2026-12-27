document.addEventListener('DOMContentLoaded', () => {
    const slider = document.querySelector('.promo-slider');
    if (!slider) return;

    const slides = Array.from(slider.querySelectorAll('.promo-slide'));
    const dots = Array.from(slider.querySelectorAll('.promo-dot'));
    const prevButton = slider.querySelector('.promo-prev');
    const nextButton = slider.querySelector('.promo-next');
    const currentCounter = slider.querySelector('.promo-current');

    if (!slides.length || slides.length !== dots.length) return;

    let currentIndex = 0;
    let timer = null;
    const interval = 3000;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function showSlide(index) {
        currentIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            const active = i === currentIndex;
            slide.classList.toggle('active', active);
            slide.setAttribute('aria-hidden', String(!active));
        });

        dots.forEach((dot, i) => {
            const active = i === currentIndex;
            dot.classList.toggle('active', active);
            dot.setAttribute('aria-current', active ? 'true' : 'false');
        });

        if (currentCounter) {
            currentCounter.textContent = String(currentIndex + 1).padStart(2, '0');
        }
    }

    function stopAutoplay() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function startAutoplay() {
        stopAutoplay();

        if (reducedMotion.matches || document.hidden) return;

        timer = setInterval(() => {
            showSlide(currentIndex + 1);
        }, interval);
    }

    function goToSlide(index) {
        showSlide(index);
        startAutoplay();
    }

    if (prevButton) {
        prevButton.addEventListener('click', () => {
            goToSlide(currentIndex - 1);
        });
    }

    if (nextButton) {
        nextButton.addEventListener('click', () => {
            goToSlide(currentIndex + 1);
        });
    }

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            goToSlide(index);
        });
    });

    slider.addEventListener('mouseenter', stopAutoplay);
    slider.addEventListener('mouseleave', startAutoplay);
    slider.addEventListener('focusin', stopAutoplay);

    slider.addEventListener('focusout', event => {
        if (!slider.contains(event.relatedTarget)) {
            startAutoplay();
        }
    });

    document.addEventListener('visibilitychange', startAutoplay);
    reducedMotion.addEventListener('change', startAutoplay);

    showSlide(0);
    startAutoplay();
});