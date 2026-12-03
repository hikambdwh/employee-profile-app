import './table-sort';
// Optional admin entry. Existing navigation handlers in app.js keep their contract.
// This module only adds accessibility state to the new admin shell.
document.addEventListener('DOMContentLoaded', () => {
    const shell = document.querySelector('[data-admin-workspace]');
    if (!shell) return;

    const sidebar = shell.querySelector('#admin-sidebar');
    const body = shell.querySelector('.admin-body');
    const skipLink = shell.querySelector('.admin-skip-link');
    const toggle = shell.querySelector('[data-sidebar-toggle]');
    const close = sidebar?.querySelector('[data-sidebar-close]');
    if (!sidebar || !body || !toggle) return;

    const desktop = window.matchMedia('(min-width: 1024px)');
    let wasMobileOpen = false;
    let returnFocus = null;

    const syncState = () => {
        const mobileOpen = !desktop.matches && shell.classList.contains('is-mobile-open');
        const expanded = desktop.matches ? !shell.classList.contains('is-collapsed') : mobileOpen;
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', desktop.matches
            ? (expanded ? 'Collapse sidebar' : 'Expand sidebar')
            : (mobileOpen ? 'Close navigation' : 'Open navigation'));
        sidebar.inert = !desktop.matches && !mobileOpen;
        sidebar.setAttribute('aria-hidden', String(sidebar.inert));
        body.inert = mobileOpen;
        if (skipLink) skipLink.inert = mobileOpen;

        if (mobileOpen && !wasMobileOpen) {
            returnFocus = document.activeElement;
            close?.focus();
        } else if (!mobileOpen && wasMobileOpen) {
            // Desktop resize hides the mobile close control; restore a visible target.
            (returnFocus instanceof HTMLElement && returnFocus.isConnected ? returnFocus : toggle).focus();
        }
        wasMobileOpen = mobileOpen;
    };

    new MutationObserver(syncState).observe(shell, { attributes: true, attributeFilter: ['class'] });
    desktop.addEventListener('change', syncState);
    sidebar.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !wasMobileOpen) return;
        const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not(:disabled), [tabindex="0"]'))
            .filter((element) => element.getClientRects().length > 0);
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    syncState();
});
