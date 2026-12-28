// A row or card with data-href opens its details page when clicked. Delegated, so
// rows loaded later (filtering, sorting) work too.
(() => {
    // Anything that already does something on click keeps doing only that.
    const own = 'a, button, input, select, textarea, label, form, .modal, [data-details], [data-preview]';

    const open = (event) => {
        const row = event.target.closest('[data-href]');
        if (!row || event.target.closest(own)) return;
        // Selecting a name or a code to copy it is not a click on the row.
        if (window.getSelection().toString()) return;

        if (event.ctrlKey || event.metaKey || event.button === 1) window.open(row.dataset.href, '_blank');
        else window.location.assign(row.dataset.href);
    };

    document.addEventListener('click', open);
    document.addEventListener('auxclick', (event) => {
        if (event.button === 1) open(event);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-href]')) window.location.assign(event.target.dataset.href);
    });
})();
