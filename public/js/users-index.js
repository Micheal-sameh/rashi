// Users list: live filtering, sorting and the profile image preview.
(() => {
    const form = document.getElementById('userFilters');
    const wrapper = document.getElementById('userTableWrapper');
    const exportLink = document.getElementById('exportUsers');
    const dialog = document.getElementById('userImageDialog');

    let debounceTimer;
    let request;

    function buildQuery() {
        const query = new URLSearchParams();
        for (const [key, value] of new FormData(form)) {
            if (value.trim()) query.set(key, value.trim());
        }
        if (!query.has('sort_by')) query.delete('direction');

        return query;
    }

    const withQuery = (url, query) => (query.toString() ? `${url}?${query}` : url);

    async function applyFilters() {
        clearTimeout(debounceTimer);
        // A slower, older response must not overwrite a newer one.
        request?.abort();
        const current = (request = new AbortController());

        const query = buildQuery();
        const partial = new URLSearchParams(query);
        partial.set('is_filter', '1');
        wrapper.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(withQuery(form.action, partial), { signal: current.signal });
            // An expired session redirects to the login page, which must not land inside the table.
            if (response.redirected) return window.location.reload();
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const focusedSort = wrapper.contains(document.activeElement) ? document.activeElement.dataset.sort : null;
            wrapper.innerHTML = await response.text();
            if (focusedSort) wrapper.querySelector(`[data-sort="${focusedSort}"]`)?.focus();

            history.replaceState(null, '', withQuery(form.action, query));
            exportLink.href = withQuery(exportLink.dataset.baseUrl, query);
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error(error);
            alert(form.dataset.errorMessage);
        } finally {
            if (request === current) wrapper.removeAttribute('aria-busy');
        }
    }

    function applySort(column) {
        const { sort_by: sortBy, direction } = form.elements;
        direction.value = sortBy.value === column && direction.value === 'asc' ? 'desc' : 'asc';
        sortBy.value = column;
        applyFilters();
    }

    function openImage({ image, name }) {
        const img = dialog.querySelector('img');
        img.src = image;
        img.alt = name;
        dialog.showModal();
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });

    form.addEventListener('input', (event) => {
        if (event.target.name !== 'name') return;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyFilters, 500);
    });

    form.addEventListener('change', (event) => {
        if (event.target.tagName === 'SELECT') applyFilters();
    });

    // Delegated, because the table is replaced on every filter.
    wrapper.addEventListener('click', (event) => {
        const sort = event.target.closest('[data-sort]');
        if (sort) return applySort(sort.dataset.sort);

        const avatar = event.target.closest('[data-image]');
        if (avatar) openImage(avatar.dataset);
    });

    // A click on the backdrop targets the dialog element itself.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
