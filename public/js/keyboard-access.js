// Lets the keyboard use clickable elements that are not buttons or links, on every dashboard page.
document.addEventListener('DOMContentLoaded', () => {
    const clickable = '.zoomable-image, .group-name-clickable, '
        + 'img[onclick], span.popup-close, span.close, span.image-close';
    const makeFocusable = () => {
        document.querySelectorAll(clickable).forEach((el) => {
            if (el.hasAttribute('tabindex')) return;
            el.tabIndex = 0;
            el.setAttribute('role', 'button');
        });
        // Sortable headers keep their column header role.
        document.querySelectorAll('th[onclick]:not([tabindex])').forEach((el) => { el.tabIndex = 0; });
    };
    makeFocusable();
    new MutationObserver(makeFocusable).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('keydown', (e) => {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches?.(`${clickable}, th[onclick]`)) {
            e.preventDefault();
            e.target.click();
        }
    });
});
