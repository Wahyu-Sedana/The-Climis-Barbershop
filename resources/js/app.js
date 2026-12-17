const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.getElementById('mobile-menu');

if (menuToggle && mobileMenu) {
    const setMenuOpen = (isOpen) => {
        mobileMenu.classList.toggle('hidden', !isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.querySelector('[data-menu-icon-open]')?.classList.toggle('hidden', isOpen);
        menuToggle.querySelector('[data-menu-icon-close]')?.classList.toggle('hidden', !isOpen);
    };

    menuToggle.addEventListener('click', () => {
        setMenuOpen(mobileMenu.classList.contains('hidden'));
    });

    mobileMenu.querySelectorAll('[data-menu-link]').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });
}
