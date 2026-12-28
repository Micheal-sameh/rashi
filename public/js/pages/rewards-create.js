document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('rewardForm');
    const imageInput = document.getElementById('image');
    const imageDrop = document.getElementById('imageDrop');
    const imagePreview = document.getElementById('imagePreview');
    const submitButton = document.getElementById('submitButton');
    const spinner = submitButton.querySelector('.spinner-border');
    const successModal = new bootstrap.Modal(document.getElementById('successModal'));

    function setError(field, message) {
        const box = form.querySelector(`[data-error="${field}"]`);
        if (box) box.textContent = message;

        const control = field === 'image' ? imageDrop : form.elements[field];
        control?.classList?.toggle('is-invalid', Boolean(message));
    }

    function clearErrors() {
        form.querySelectorAll('[data-error]').forEach((box) => setError(box.dataset.error, ''));
    }

    // The picked file is checked here, so a bad one never stays in the input.
    function showImage() {
        const file = imageInput.files[0];
        let problem = '';

        if (file && !['image/png', 'image/jpeg'].includes(file.type)) problem = pageData.pleaseSelectImageFile;
        else if (file && file.size > 5 * 1024 * 1024) problem = pageData.fileSizeExceeds5mb;
        if (problem) imageInput.value = '';

        setError('image', problem);
        URL.revokeObjectURL(imagePreview.src);

        const chosen = imageInput.files[0];
        imagePreview.hidden = !chosen;
        imageDrop.classList.toggle('has-image', Boolean(chosen));
        if (chosen) imagePreview.src = URL.createObjectURL(chosen);
        else imagePreview.removeAttribute('src');
    }

    imageInput.addEventListener('change', showImage);

    ['dragenter', 'dragover'].forEach((name) => imageDrop.addEventListener(name, (event) => {
        event.preventDefault();
        imageDrop.classList.add('dragover');
    }));

    imageDrop.addEventListener('dragleave', (event) => {
        if (!imageDrop.contains(event.relatedTarget)) imageDrop.classList.remove('dragover');
    });

    imageDrop.addEventListener('drop', (event) => {
        event.preventDefault();
        imageDrop.classList.remove('dragover');
        if (!event.dataTransfer.files.length) return;

        // Into the input itself, so the dropped file is submitted with the form.
        // One picture only, so what is previewed is what gets sent.
        const one = new DataTransfer();
        one.items.add(event.dataTransfer.files[0]);
        imageInput.files = one.files;
        showImage();
    });

    function updateSummary() {
        const { name, points, quantity } = form.elements;
        const audience = ['group_id', 'service_id']
            .map((field) => form.elements[field])
            .filter((select) => select?.value)
            .map((select) => select.options[select.selectedIndex].text.trim());

        document.getElementById('summaryName').textContent = name.value.trim() || pageData.rewardName;
        document.getElementById('summaryPoints').textContent = points.value || 0;
        document.getElementById('summaryQuantity').textContent = quantity.value || 0;
        document.getElementById('summaryAudience').textContent = audience.join(' · ') || pageData.everyone;
    }

    form.addEventListener('input', (event) => {
        if (event.target.name !== 'image') setError(event.target.name, '');
        updateSummary();
    });
    form.addEventListener('change', updateSummary);

    // Runs for the Reset button and for "Create another"; the fields are cleared after this event.
    form.addEventListener('reset', () => setTimeout(() => {
        clearErrors();
        showImage();
        updateSummary();
    }));

    function validate() {
        clearErrors();

        if (!form.elements.name.value.trim()) setError('name', pageData.pleaseFillThisField);
        ['points', 'quantity'].forEach((field) => {
            const value = Number(form.elements[field].value);
            if (!Number.isInteger(value) || value < 1) setError(field, pageData.enterWholeNumberAboveZero);
        });
        if (!imageInput.files.length) setError('image', pageData.pleaseSelectImageFile);
    }

    function focusFirstError() {
        const invalid = form.querySelector('.is-invalid');
        if (!invalid) return;

        const target = invalid === imageDrop ? imageInput : invalid;
        target.focus({ preventScroll: true });
        invalid.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

    function setBusy(busy) {
        submitButton.disabled = busy;
        spinner.hidden = !busy;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        validate();
        if (form.querySelector('.is-invalid')) return focusFirstError();

        const body = new FormData(form);
        setBusy(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            const data = await response.json().catch(() => ({}));

            if (response.status === 422 && data.errors) {
                Object.entries(data.errors).forEach(([field, messages]) => setError(field, messages[0]));
                focusFirstError();
            } else if (response.ok && data.success) {
                spinner.hidden = true;
                successModal.show();
                return; // Stays disabled, so the same reward cannot be sent twice.
            } else {
                showToast(data.message ? escapeHtml(data.message) : pageData.failedToCreateReward, 'danger');
            }
        } catch (error) {
            console.error(error);
            showToast(pageData.errorOccurred, 'danger');
        }

        setBusy(false);
    });

    // However the popup is closed, the form starts over.
    document.getElementById('successModal').addEventListener('hidden.bs.modal', () => {
        form.reset();
        setBusy(false);
        form.elements.name.focus();
    });
    document.getElementById('createAnother').addEventListener('click', () => successModal.hide());

    updateSummary();
});
