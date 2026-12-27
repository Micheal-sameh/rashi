    <!-- Add Quantity Modal (Modern) -->
    <div class="modal fade" id="addQuantityModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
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
                    <div class="mb-4">
                        <label for="add_quantity" class="form-label fw-semibold mb-2">
                            {{ __('messages.quantity_to_add') }}
                            <span class="text-muted">({{ __('messages.minimum_1_unit') }})</span>
                        </label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light border-0">
                                <i class="fa fa-box text-primary"></i>
                            </span>
                            <input type="number" class="form-control border-0 bg-light rounded-end" id="add_quantity"
                                name="quantity" placeholder="0" min="1" style="height: 56px;">
                            <span class="input-group-text bg-light border-0">{{ __('messages.units') }}</span>
                        </div>
                    </div>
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
            </div>
        </div>
    </div>

    <!-- Magnify Image Modal -->
    @foreach ($rewards as $reward)
        <div class="modal fade" id="imageModal{{ $reward->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 bg-light rounded-top-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa fa-image text-primary"></i>
                            <h5 class="modal-title mb-0">{{ $reward->name }}</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        @if ($reward->hasMedia('rewards_images'))
                            <img src="{{ $reward->getFirstMediaUrl('rewards_images') }}" alt="{{ $reward->name }}"
                                class="img-fluid rounded-3 shadow-sm" style="max-height: 70vh; object-fit: contain;">
                        @else
                            <div class="py-5 text-center">
                                <i class="fa fa-image fa-4x text-muted opacity-25 mb-3"></i>
                                <p class="text-muted">{{ __('messages.no_image_available') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Confirmation Modal (Modern) -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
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
            </div>
        </div>
    </div>

    <!-- Notification Toast Container -->
    <div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-4" style="z-index: 1080;"></div>
