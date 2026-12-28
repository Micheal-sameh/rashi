(() => {
    const dialog = document.getElementById('imageViewer');
    const img = dialog.querySelector('img');

    // Delegated, so buttons added later (a reloaded table) work too.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-preview]');
        if (!trigger) return;

        img.src = trigger.dataset.preview;
        img.alt = trigger.dataset.previewTitle || '';
        dialog.showModal();
    });

    // A click on the backdrop targets the dialog element itself.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
