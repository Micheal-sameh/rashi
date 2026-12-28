    <!-- Add Quantity Modal (Modern) -->
    <x-modal id="addQuantityModal" content-class="border-0 shadow-lg rounded-4">
        <div class="modal-header border-0 bg-gradient-primary text-white rounded-top-4 py-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white bg-opacity-25 rounded-circle p-2">
                    <i class="fa fa-plus-circle fa-lg"></i>
                </div>
                <div>
                    <h5 class="modal-title mb-0 fw-bold">{{ __('messages.add_quantity') }}</h5>
                    <small class="opacity-75">{{ __('messages.increase_reward_stock') }}</small>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                aria-label="{{ __('messages.close') }}"></button>
        </div>
        <div class="modal-body p-4">
            <x-form-field col="mb-4" for="add_quantity" label-class="form-label fw-semibold mb-2">
                <x-slot:label>
                    {{ __('messages.quantity_to_add') }}
                    <span class="text-muted">({{ __('messages.minimum_1_unit') }})</span>
                </x-slot>

                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-light border-0">
                        <i class="fa fa-box text-primary"></i>
                    </span>
                    <input type="number" class="form-control border-0 bg-light rounded-end" id="add_quantity"
                        name="quantity" placeholder="0" min="1" style="height: 56px;">
                    <span class="input-group-text bg-light border-0">{{ __('messages.units') }}</span>
                </div>
            </x-form-field>
        </div>
        <div class="modal-footer border-0 p-4 pt-0">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 py-2"
                data-bs-dismiss="modal">
                {{ __('messages.cancel') }}
            </button>
            <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold"
                id="updateQuantityBtn" onclick="updateQuantity()">
                <i class="fa fa-save me-1"></i>
                {{ __('messages.update_quantity') }}
            </button>
        </div>
    </x-modal>

    <x-image-viewer />

    <!-- Confirmation Modal (Modern) -->
    <x-modal id="confirmModal" content-class="border-0 shadow-lg rounded-4">
        <div class="modal-header border-0 bg-gradient-warning text-dark rounded-top-4 py-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-dark bg-opacity-10 rounded-circle p-2">
                    <i class="fa fa-exclamation-triangle fa-lg"></i>
                </div>
                <div>
                    <h5 class="modal-title mb-0 fw-bold">{{ __('messages.confirmation_required') }}</h5>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
        </div>
        <div class="modal-body p-4">
            <div class="text-center mb-4">
                <i class="fa fa-question-circle fa-3x text-warning mb-3"></i>
                <p class="fs-5 mb-0" id="confirmModalBody"></p>
            </div>
        </div>
        <div class="modal-footer border-0 p-4 pt-0">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 py-2 flex-fill"
                data-bs-dismiss="modal">
                {{ __('messages.cancel') }}
            </button>
            <button type="button" class="btn btn-danger rounded-pill px-4 py-2 flex-fill fw-semibold"
                id="confirmModalYesBtn">
                <i class="fa fa-check me-1"></i>
                {{ __('messages.confirm') }}
            </button>
        </div>
    </x-modal>

    <!-- Notification Toast Container -->
    <div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-4" style="z-index: 1080;"></div>
