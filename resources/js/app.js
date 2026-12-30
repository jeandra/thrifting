//
const navToggle = document.querySelector('[data-admin-nav-toggle]');
const navSidebar = document.getElementById('admin-sidebar');
const navBackdrop = document.querySelector('[data-admin-nav-backdrop]');

if (navToggle && navSidebar) {
    const setNavOpen = (open) => {
        navSidebar.classList.toggle('hidden', !open);
        navSidebar.classList.toggle('flex', open);
        navBackdrop?.classList.toggle('hidden', !open);
        navToggle.setAttribute('aria-expanded', String(open));
    };

    navToggle.addEventListener('click', () => {
        setNavOpen(navSidebar.classList.contains('hidden'));
    });

    navBackdrop?.addEventListener('click', () => setNavOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !navSidebar.classList.contains('hidden')) {
            setNavOpen(false);
            navToggle.focus();
        }
    });
}
