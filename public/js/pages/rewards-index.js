document.addEventListener('DOMContentLoaded', () => {
    const addModalElement = document.getElementById('addQuantityModal');
    const addModal = new bootstrap.Modal(addModalElement);
    const addForm = document.getElementById('addQuantityForm');
    const quantityInput = document.getElementById('add_quantity');
    const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const confirmButton = document.getElementById('confirmButton');
    let card = null;
    let busy = false;

    // Shown after the reload that follows every change.
    const notice = sessionStorage.getItem('rewardNotice');
    if (notice) {
        sessionStorage.removeItem('rewardNotice');
        showToast(notice, 'success');
    }

    // The page is reloaded afterwards, so badge, stock, buttons and totals all match the server.
    async function send(path, body, done, failed, button) {
        if (busy) return; // A second click would add the stock twice.
        busy = true;
        button.disabled = true;

        try {
            const response = await fetch(`/admin/rewards/${card.dataset.id}/${path}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: body && JSON.stringify(body),
            });
            const data = await response.json().catch(() => ({}));

            if (response.ok && data.success) {
                sessionStorage.setItem('rewardNotice', done);
                window.location.reload();
                return;
            }
            showToast(data.message ? escapeHtml(data.message) : failed, 'danger');
        } catch (error) {
            console.error(error);
            showToast(pageData.errorOccurred, 'danger');
        }

        busy = false;
        button.disabled = false;
    }

    document.querySelector('.rewards-grid')?.addEventListener('click', (event) => {
        const action = event.target.closest('[data-action]')?.dataset.action;
        if (!action) return;

        card = event.target.closest('[data-id]');
        document.querySelectorAll('[data-reward-name]').forEach((element) => (element.textContent = card.dataset.name));

        if (action === 'add') {
            addForm.reset();
            quantityInput.classList.remove('is-invalid');
            addModal.show();
            return;
        }

        const cancelling = action === 'cancel';
        document.getElementById('confirmQuestion').textContent = cancelling ? pageData.confirmCancelReward : pageData.confirmActivateReward;
        document.getElementById('confirmWarning').hidden = !cancelling;
        confirmButton.className = `btn ${cancelling ? 'btn-danger' : 'btn-primary'}`;
        confirmButton.dataset.action = action;
        confirmModal.show();
    });

    // Only once the popup is on screen can the field take focus.
    addModalElement.addEventListener('shown.bs.modal', () => quantityInput.focus());

    addForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const quantity = Number(quantityInput.value);
        const valid = Number.isInteger(quantity) && quantity > 0;
        quantityInput.classList.toggle('is-invalid', !valid);
        if (!valid) return;

        send('add-quantity', { quantity }, pageData.quantityUpdatedSuccessfully, pageData.failedUpdateQuantity,
            addForm.querySelector('[type="submit"]'));
    });

    confirmButton.addEventListener('click', () => {
        const cancelling = confirmButton.dataset.action === 'cancel';
        send(confirmButton.dataset.action, null,
            cancelling ? pageData.rewardCancelledSuccessfully : pageData.rewardActivatedSuccessfully,
            cancelling ? pageData.failedCancelReward : pageData.failedActivateReward,
            confirmButton);
    });
});
