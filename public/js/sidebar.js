// Sidebar behaviour: mobile drawer, back button, collapsible sections.
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('toggleSidebar');
    const back = document.getElementById('backButton');

    // Brand logo fallback: swap a broken image for the app's initial. The
    // letter comes from a data attribute and is set via textContent, so no
    // server value is ever interpolated into script.
    const logo = document.querySelector('.brand-inner img[data-fallback]');
    if (logo) {
        const showFallback = () => {
            const span = document.createElement('span');
            span.className = 'brand-logo-fallback';
            span.textContent = logo.dataset.fallback;
            logo.replaceWith(span);
        };
        logo.addEventListener('error', showFallback, { once: true });
        // Image may have already failed before this script attached the listener.
        if (logo.complete && logo.naturalWidth === 0) showFallback();
    }

    // Narrow "icons only" sidebar on wide screens; the choice is remembered.
    // The class is already on <html> if it was saved (see the layout's head).
    const rail = document.getElementById('sidebarRailToggle');
    const syncRail = () => {
        const narrow = document.documentElement.classList.contains('sidebar-rail');
        const label = narrow ? rail.dataset.expand : rail.dataset.collapse;
        rail.setAttribute('aria-expanded', String(!narrow));
        rail.setAttribute('aria-label', label);
        rail.title = label;
    };
    if (rail) {
        syncRail();
        rail.addEventListener('click', () => {
            const narrow = document.documentElement.classList.toggle('sidebar-rail');
            localStorage.setItem('sidebarRail', narrow ? '1' : '0');
            syncRail();
        });
    }

    toggle?.addEventListener('click', () => sidebar?.classList.toggle('show'));
    back?.addEventListener('click', () => window.history.back());

    // Collapsible sidebar sections — state persisted per-section, but the
    // section containing the current page is always forced open so users
    // never lose track of where they are.
    document.querySelectorAll('.nav-section').forEach((section) => {
        const id = section.dataset.section;
        const toggleBtn = section.querySelector('.nav-section-toggle');
        const storageKey = `sidebarSectionCollapsed:${id}`;
        const hasActiveLink = !!section.querySelector('.nav-section-list a.active');

        const setCollapsed = (collapsed) => {
            section.classList.toggle('collapsed', collapsed);
            toggleBtn?.setAttribute('aria-expanded', String(!collapsed));
        };

        setCollapsed(!hasActiveLink && localStorage.getItem(storageKey) === '1');

        toggleBtn?.addEventListener('click', () => {
            const collapsed = !section.classList.contains('collapsed');
            setCollapsed(collapsed);
            localStorage.setItem(storageKey, collapsed ? '1' : '0');
        });
    });

    document.addEventListener('click', e => {
        if (window.innerWidth < 992 && sidebar && !sidebar.contains(e.target) && !toggle?.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    });
});
