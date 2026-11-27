/**
 * Disclosure button for the mobile menu (C-5): aria-expanded + aria-controls, Esc closes.
 */
export function initMobileMenu() {
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-menu-toggle]');
        if (!toggle) return;
        const menu = document.getElementById(toggle.getAttribute('aria-controls'));
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (menu) menu.hidden = !open;
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const toggle = document.querySelector('[data-menu-toggle][aria-expanded="true"]');
        if (!toggle) return;
        toggle.setAttribute('aria-expanded', 'false');
        document.getElementById(toggle.getAttribute('aria-controls')).hidden = true;
        toggle.focus();
    });
}
