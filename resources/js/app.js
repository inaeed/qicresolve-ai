import './qic/workspace.js';

const sidebarButtonSelector = '[data-menu][aria-controls="qic-sidebar"]';
const mobileViewport = window.matchMedia('(max-width: 760px)');

function setMobileSidebar(open, restoreFocus = true) {
    const sidebar = document.getElementById('qic-sidebar');
    const menuButton = document.querySelector(sidebarButtonSelector);
    if (!sidebar || !menuButton) return;

    sidebar.classList.toggle('is-open', open);
    menuButton.setAttribute('aria-expanded', String(open));

    if (open) {
        sidebar.querySelector('[data-qic-sidebar-close]')?.focus();
    } else if (restoreFocus) {
        menuButton.focus();
    }
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const sidebar = document.getElementById('qic-sidebar');
    if (!sidebar) return;

    const expandButton = event.target.closest('[data-qic-sidebar-expand]');
    if (expandButton) {
        const expanded = sidebar.classList.toggle('is-expanded');
        const label = expanded ? 'Ringkas menu' : 'Tampilkan label menu';
        expandButton.setAttribute('aria-expanded', String(expanded));
        expandButton.setAttribute('aria-label', label);
        expandButton.title = label;
        return;
    }

    if (event.target.closest(sidebarButtonSelector)) {
        setMobileSidebar(!sidebar.classList.contains('is-open'));
    } else if (event.target.closest('[data-qic-sidebar-close]')) {
        setMobileSidebar(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.querySelector('#qic-sidebar.is-open')) {
        setMobileSidebar(false);
    }
});

mobileViewport.addEventListener('change', () => setMobileSidebar(false, false));
