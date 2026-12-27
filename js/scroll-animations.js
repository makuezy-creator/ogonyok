document.addEventListener('DOMContentLoaded', () => {
    const aboutSection = document.querySelector('.about');

    if (!aboutSection) {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        aboutSection.classList.add('is-visible');
        return;
    }

    if (!('IntersectionObserver' in window)) {
        aboutSection.classList.add('is-visible');
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.15
    });

    observer.observe(aboutSection);
});