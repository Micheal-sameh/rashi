    <script>
        let currentRewardId = null;
        let currentModal = null;
        let quantityInFlight = false;
        const statusInFlight = new Set();

        function openImageModal(rewardId) {
            const imageModal = new bootstrap.Modal(document.getElementById('imageModal' + rewardId));
            imageModal.show();
        }

        function addQuantity(rewardId) {
            currentRewardId = rewardId;
            document.getElementById('add_quantity').value = '';
            currentModal = new bootstrap.Modal(document.getElementById('addQuantityModal'));
            currentModal.show();
            document.getElementById('add_quantity').focus();
        }

        function updateQuantity() {
            const quantityToAdd = document.getElementById('add_quantity').value;
            const inputElement = document.getElementById('add_quantity');

            if (!quantityToAdd || isNaN(quantityToAdd) || quantityToAdd < 1) {
                inputElement.classList.add('is-invalid');
                showToast('{{ __('messages.enter_valid_quantity') }}', 'danger');
                return;
            }

            inputElement.classList.remove('is-invalid');

            // A second click would add the stock twice.
            if (quantityInFlight) return;
            quantityInFlight = true;
            const saveButton = document.getElementById('updateQuantityBtn');
            saveButton.disabled = true;
            saveButton.insertAdjacentHTML('beforeend',
                '<span class="spinner-border spinner-border-sm ms-2" aria-hidden="true"></span>');

            fetch(`/admin/rewards/${currentRewardId}/add-quantity`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                    body: JSON.stringify({
                        quantity: parseInt(quantityToAdd)
                    })
                })
                .then(res => res.json().then(data => {
                    if (!res.ok) throw new Error(data.message);
                    return data;
                }))
                .then(data => {
                    if (data.success) {
                        // Update desktop view
                        const desktopQuantity = document.getElementById(`quantity-${data.reward.id}`);
                        if (desktopQuantity) {
                            desktopQuantity.textContent = data.reward.quantity;
                            animateValue(desktopQuantity, parseInt(desktopQuantity.textContent) - parseInt(
                                quantityToAdd), data.reward.quantity, 500);
                        }

                        // Update mobile view
                        const mobileQuantity = document.getElementById(`quantity-mobile-${data.reward.id}`);
                        if (mobileQuantity) {
                            mobileQuantity.textContent = data.reward.quantity;
                            animateValue(mobileQuantity, parseInt(mobileQuantity.textContent) - parseInt(quantityToAdd),
                                data.reward.quantity, 500);
                        }

                        currentModal.hide();
                        showSuccessMessage('{{ __('messages.quantity_updated_successfully') }}', quantityToAdd);
                    } else {
                        showToast(data.message ? escapeHtml(data.message) : '{{ __('messages.failed_update_quantity') }}', 'danger');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast(err.message ? escapeHtml(err.message) : '{{ __('messages.error_occurred') }}', 'danger');
                })
                .finally(() => {
                    quantityInFlight = false;
                    saveButton.disabled = false;
                    saveButton.querySelector('.spinner-border')?.remove();
                });
        }

        function activateReward(rewardId) {
            changeRewardStatus(rewardId, {
                action: 'activate',
                confirmMessage: '{{ __('messages.confirm_activate_reward') }}',
                successMessage: '{{ __('messages.reward_activated_successfully') }}',
                successType: 'success',
                failureMessage: '{{ __('messages.failed_activate_reward') }}',
                // Enable action buttons for ACTIVE status
                updateButtons: enableActionButtons,
            });
        }

        function cancelReward(rewardId) {
            changeRewardStatus(rewardId, {
                action: 'cancel',
                confirmMessage: '{{ __('messages.confirm_cancel_reward') }}',
                successMessage: '{{ __('messages.reward_cancelled_successfully') }}',
                successType: 'warning',
                failureMessage: '{{ __('messages.failed_cancel_reward') }}',
                updateButtons: disableActionButtons,
            });
        }

        // Confirm, then PUT /rewards/{id}/{action} and refresh the row/card status in place.
        function changeRewardStatus(rewardId, options) {
            const rewardName = document.querySelector(`#reward-row-${rewardId} h6`)?.textContent ||
                document.querySelector(`#reward-card-${rewardId} h6`)?.textContent;

            // rewardName comes from textContent (already decoded), so it must be escaped
            // again before it goes into the modal's innerHTML.
            showConfirmModal(
                `${options.confirmMessage}<br><strong>"${escapeHtml(rewardName)}"</strong>?`,
                () => {
                    if (statusInFlight.has(rewardId)) return;
                    statusInFlight.add(rewardId);
                    const badges = document.querySelectorAll(`#status-badge-${rewardId}, #status-badge-mobile-${rewardId}`);
                    badges.forEach(badge => badge.setAttribute('aria-busy', 'true'));
                    badges.forEach(badge => badge.style.opacity = '0.4');

                    fetch(`/admin/rewards/${rewardId}/${options.action}`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content'),
                            }
                        })
                        .then(res => res.json().then(data => {
                            if (!res.ok) throw new Error(data.message);
                            return data;
                        }))
                        .then(data => {
                            if (data.success) {
                                updateStatusBadges(rewardId, data.reward.status, data.status_text);
                                options.updateButtons(rewardId);
                                showSuccessMessage(options.successMessage, null, options.successType);
                            } else {
                                showToast(data.message ? escapeHtml(data.message) : options.failureMessage, 'danger');
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            showToast(err.message ? escapeHtml(err.message) : '{{ __('messages.error_occurred') }}', 'danger');
                        })
                        .finally(() => {
                            statusInFlight.delete(rewardId);
                            badges.forEach(badge => {
                                badge.removeAttribute('aria-busy');
                                badge.style.opacity = '';
                            });
                        });
                }
            );
        }

        function updateStatusBadges(rewardId, status, statusText) {
            const statusConfig = {
                {{ \App\Enums\RewardStatus::ACTIVE }}: {
                    class: 'bg-success-subtle text-success',
                    icon: 'check-circle'
                },
                {{ \App\Enums\RewardStatus::CANCELLED }}: {
                    class: 'bg-danger-subtle text-danger',
                    icon: 'times-circle'
                },
                {{ \App\Enums\RewardStatus::INACTIVE }}: {
                    class: 'bg-secondary-subtle text-secondary',
                    icon: 'pause-circle'
                },
            };

            const config = statusConfig[status] || statusConfig[{{ \App\Enums\RewardStatus::INACTIVE }}];

            // Update desktop badge
            const desktopBadge = document.getElementById(`status-badge-${rewardId}`);
            if (desktopBadge) {
                desktopBadge.className =
                    `badge d-inline-flex align-items-center gap-1 px-3 py-2 rounded-pill ${config.class}`;
                desktopBadge.innerHTML = `<i class="fa fa-${config.icon} fa-xs"></i> ${escapeHtml(statusText)}`;
            }

            // Update mobile badge
            const mobileBadge = document.getElementById(`status-badge-mobile-${rewardId}`);
            if (mobileBadge) {
                mobileBadge.className =
                    `badge d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill ${config.class}`;
                mobileBadge.innerHTML = `<i class="fa fa-${config.icon} fa-xs"></i>`;
            }
        }

        function disableActionButtons(rewardId) {
            // Desktop
            const desktopRow = document.getElementById(`reward-row-${rewardId}`);
            if (desktopRow) {
                const actionsCell = desktopRow.querySelector('td:last-child');
                if (actionsCell) {
                    actionsCell.innerHTML = `
                        <span class="text-muted">{{ __('messages.no_actions_available') }}</span>
                    `;
                }
            }

            // Mobile
            const mobileCard = document.getElementById(`reward-card-${rewardId}`);
            if (mobileCard) {
                const actionsDiv = mobileCard.querySelector('.d-flex.gap-2');
                if (actionsDiv) {
                    actionsDiv.innerHTML = `
                        <div class="text-center py-2 w-100">
                            <span class="text-muted">{{ __('messages.no_actions_available') }}</span>
                        </div>
                    `;
                }
            }
        }

        function enableActionButtons(rewardId) {
            // Desktop
            const desktopRow = document.getElementById(`reward-row-${rewardId}`);
            if (desktopRow) {
                const actionsCell = desktopRow.querySelector('td:last-child');
                if (actionsCell) {
                    actionsCell.innerHTML = `
                        <div class="d-flex justify-content-end gap-2">
                            <button
                                class="btn btn-sm btn-outline-primary rounded-pill px-3 d-flex align-items-center gap-1"
                                onclick="addQuantity(${rewardId})">
                                <i class="fa fa-plus"></i>
                                <span>{{ __('messages.add') }}</span>
                            </button>
                            <button
                                class="btn btn-sm btn-outline-danger rounded-pill px-3 d-flex align-items-center gap-1"
                                onclick="cancelReward(${rewardId})">
                                <i class="fa fa-times"></i>
                                <span>{{ __('messages.cancel') }}</span>
                            </button>
                        </div>
                    `;
                }
            }

            // Mobile
            const mobileCard = document.getElementById(`reward-card-${rewardId}`);
            if (mobileCard) {
                const actionsContainer = mobileCard.querySelector('.flex-grow-1');
                if (actionsContainer) {
                    const existingActions = actionsContainer.querySelector('.d-flex.gap-2:last-child');
                    if (existingActions) {
                        existingActions.innerHTML = `
                            <button
                                class="btn btn-sm btn-primary rounded-pill flex-fill d-flex align-items-center justify-content-center gap-1 py-2"
                                onclick="addQuantity(${rewardId})">
                                <i class="fa fa-plus"></i>
                                <span>{{ __('messages.add_quantity') }}</span>
                            </button>
                            <button
                                class="btn btn-sm btn-outline-danger rounded-pill flex-fill d-flex align-items-center justify-content-center gap-1 py-2"
                                onclick="cancelReward(${rewardId})">
                                <i class="fa fa-times"></i>
                                <span>{{ __('messages.cancel') }}</span>
                            </button>
                        `;
                    }
                }
            }
        }

        function showConfirmModal(message, onConfirm) {
            const modalBody = document.getElementById('confirmModalBody');
            const yesBtn = document.getElementById('confirmModalYesBtn');

            modalBody.innerHTML = message;

            // Clone and replace button to remove previous event listeners
            const newYesBtn = yesBtn.cloneNode(true);
            yesBtn.parentNode.replaceChild(newYesBtn, yesBtn);

            newYesBtn.addEventListener('click', () => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
                modal.hide();
                onConfirm();
            });

            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();
        }

        function showToast(message, type = 'success', duration = 3000) {
            const container = document.getElementById('toastContainer');
            if (!container) return;

            const toastId = 'toast-' + Date.now();
            const toastEl = document.createElement('div');
            toastEl.id = toastId;
            toastEl.className = `toast border-0 shadow-lg rounded-3`;
            toastEl.setAttribute('role', 'alert');
            toastEl.setAttribute('aria-live', 'assertive');
            toastEl.setAttribute('aria-atomic', 'true');

            const bgClass = type === 'success' ? 'bg-success' :
                type === 'danger' ? 'bg-danger' :
                type === 'warning' ? 'bg-warning' : 'bg-info';

            toastEl.innerHTML = `
                <div class="toast-header border-0 text-white ${bgClass} rounded-top-3">
                    <strong class="me-auto">
                        <i class="fa fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'times-circle' : 'info-circle'} me-2"></i>
                        ${type === 'success' ? '{{ __('messages.success') }}' : type === 'danger' ? '{{ __('messages.error') }}' : '{{ __('messages.warning') }}'}
                    </strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="{{ __('messages.close') }}"></button>
                </div>
                <div class="toast-body bg-white">
                    ${message}
                </div>
            `;

            container.appendChild(toastEl);
            const toast = new bootstrap.Toast(toastEl, {
                delay: duration
            });
            toast.show();

            toastEl.addEventListener('hidden.bs.toast', () => {
                toastEl.remove();
            });
        }

        function showSuccessMessage(message, quantity = null, type = 'success') {
            let fullMessage = message;
            if (quantity) {
                fullMessage = `${message} (+${quantity} {{ __('messages.units_added') }})`;
            }
            showToast(fullMessage, type);
        }

        function animateValue(element, start, end, duration) {
            if (start === end) return;

            const range = end - start;
            const startTime = performance.now();

            function updateValue(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const current = Math.floor(start + (range * progress));

                element.textContent = current;

                if (progress < 1) {
                    requestAnimationFrame(updateValue);
                }
            }

            requestAnimationFrame(updateValue);
        }

        // Initialize tooltips and search functionality
        document.addEventListener('DOMContentLoaded', () => {
            // Tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(el => new bootstrap.Tooltip(el));

            // Search functionality
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    const rows = document.querySelectorAll('[id^="reward-row-"], [id^="reward-card-"]');

                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                });
            }
        });
    </script>
