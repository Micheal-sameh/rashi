(() => {
    const popup = document.getElementById('detailsPopup');
    const body = popup.querySelector('[data-details-body]');

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-details]');
        if (!link) return;

        const img = document.createElement('img');
        img.src = link.dataset.image;
        img.alt = link.dataset.name;
        img.className = 'img-fluid mb-2';
        img.style.maxHeight = '200px';
        body.replaceChildren(img, document.createElement('br'));

        for (const [label, value] of JSON.parse(link.dataset.details)) {
            const strong = document.createElement('strong');
            strong.textContent = `${label}:`;
            body.append(strong, ` ${value ?? ''}`, document.createElement('br'));
        }

        bootstrap.Modal.getOrCreateInstance(popup).show();
    });
})();
