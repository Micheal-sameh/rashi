@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    <x-page-header icon="fa-gift" :title="__('messages.create_reward')" :subtitle="__('messages.add_new_reward_for_users')">
        <x-slot:actions>
            <a href="{{ route('rewards.index') }}" class="btn btn-secondary shadow-sm d-flex align-items-center gap-2">
                <i class="fa fa-arrow-left"></i>
                <span class="fw-semibold">{{ __('messages.back_to_rewards') }}</span>
            </a>
        </x-slot>
    </x-page-header>

    <div class="row justify-content-center">
        <div class="col-xl-8 col-lg-10">

            <!-- Form Card -->
            <x-card :body="false">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rs-page-icon">
                            <i class="fa fa-gift"></i>
                        </div>
                        <div>
                            <h4 class="rs-title-lg mb-0 text-gradient">{{ __('messages.new_reward_details') }}</h4>
                            <small class="rs-label-md">{{ __('messages.fill_all_required_fields') }}</small>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <form action="{{ route('rewards.store') }}" method="POST" enctype="multipart/form-data" id="rewardForm">
                        @csrf

                        <div class="row g-4">
                            <!-- Name -->
                            <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-tag" color="primary" :label="__('messages.reward_name')" :help="__('messages.reward_name_help')" required>
                                <input type="text"
                                       class="form-control"
                                       id="name"
                                       name="name"
                                       value="{{ old('name') }}"
                                       placeholder="{{ __('messages.enter_reward_name') }}"
                                       required>
                            </x-form-field>

                            <!-- Points -->
                            <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-star" color="warning" :label="__('messages.points_required')" :help="__('messages.points_help')" required>
                                <input type="number"
                                       class="form-control"
                                       id="points"
                                       name="points"
                                       value="{{ old('points') }}"
                                       min="0"
                                       placeholder="0"
                                       required>
                            </x-form-field>

                            <!-- Quantity -->
                            <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-box" color="success" :label="__('messages.initial_quantity')" :help="__('messages.quantity_help')" required>
                                <div class="input-group">
                                    <input type="number"
                                           class="form-control"
                                           id="quantity"
                                           name="quantity"
                                           value="{{ old('quantity', 1) }}"
                                           min="1"
                                           placeholder="1"
                                           required>
                                    <span class="input-group-text">{{ __('messages.units') }}</span>
                                </div>
                            </x-form-field>

                            <!-- Status -->
                            <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-circle-info" color="info" :label="__('messages.status')" :help="__('messages.status_help')" required>
                                <x-select
                                        id="status"
                                        name="status"
                                        required>
                                    <option value="" disabled selected>{{ __('messages.select_status') }}</option>
                                    @foreach (collect(App\Enums\RewardStatus::options())->except([3, 1]) as $enum)
                                        <option value="{{ $enum['value'] }}"
                                                {{ old('status') == $enum['value'] ? 'selected' : '' }}
                                                data-color="{{ $enum['value'] == \App\Enums\RewardStatus::ACTIVE ? 'success' : ($enum['value'] == \App\Enums\RewardStatus::CANCELLED ? 'danger' : 'secondary') }}">
                                            {{ $enum['name'] }}
                                        </option>
                                    @endforeach
                                </x-select>
                            </x-form-field>

                            <!-- Group -->
                            <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-users" color="purple" :label="__('messages.assign_to_group')" :help="__('messages.group_help')">
                                <x-select
                                        id="group_id"
                                        name="group_id">
                                    <option value="" selected>{{ __('messages.select_group_optional') }}</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}"
                                                {{ old('group_id') == $group->id ? 'selected' : '' }}>
                                            {{ $group->name }}
                                        </option>
                                    @endforeach
                                </x-select>
                            </x-form-field>

                            <!-- Service -->
                            @if ($services->isNotEmpty())
                                <x-form-field col="col-md-6" label-class="form-label mb-2" icon="fa-church" color="purple" :label="__('messages.assign_to_service')" :help="__('messages.service_help')">
                                    <x-select id="service_id" name="service_id">
                                        <option value="">{{ __('messages.choose_a_service') }}</option>
                                        @foreach ($services as $service)
                                            <option value="{{ $service->id }}" {{ old('service_id') == $service->id ? 'selected' : '' }}>
                                                {{ $service->name }}
                                            </option>
                                        @endforeach
                                    </x-select>
                                </x-form-field>
                            @endif

                            <!-- Image Upload -->
                            <div class="col-12">
                                <x-form-field col="form-group" label-class="form-label mb-2">
                                    <x-slot:label>
                                        <i class="fa fa-image me-1 text-danger"></i>
                                        {{ __('messages.reward_image') }}
                                    </x-slot>

                                    <!-- Image Upload Area -->
                                    <div class="border-2 border-dashed rounded-4 p-5 text-center bg-light"
                                         id="imageUploadArea"
                                         style="cursor: pointer;">
                                        <div id="uploadPlaceholder">
                                            <i class="fa fa-cloud-upload fa-3x text-muted mb-3"></i>
                                            <h5 class="mb-2">{{ __('messages.upload_image') }}</h5>
                                            <p class="text-muted mb-0">{{ __('messages.drag_drop_or_click') }}</p>
                                            <small class="text-muted">{{ __('messages.max_size_5mb') }}</small>
                                        </div>
                                        <img id="imagePreview" alt=""
                                             class="img-fluid rounded-3 shadow-sm d-none mt-3"
                                             style="max-height: 200px;">
                                    </div>

                                    <!-- Hidden file input -->
                                    <input type="file"
                                           class="d-none"
                                           id="image"
                                           name="image"
                                           accept="image/*">
                                </x-form-field>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex gap-3 mt-5 pt-4 border-top">
                            <button type="reset" class="btn btn-secondary px-4">
                                <i class="fa fa-redo me-2"></i>
                                {{ __('messages.reset') }}
                            </button>
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="fa fa-plus-circle me-2"></i>
                                {{ __('messages.create_reward') }}
                            </button>
                        </div>
                    </form>
                </div>
            </x-card>

            <!-- Tips Card -->
            <x-card class="mt-4" :body="false">
                <div class="card-header py-3">
                    <h5 class="mb-0 fw-semibold">
                        <i class="fa fa-lightbulb me-2 text-warning"></i>
                        {{ __('messages.tips_for_great_rewards') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <div class="text-success">
                                    <i class="fa fa-check-circle"></i>
                                </div>
                                <div>
                                    <small class="fw-semibold">{{ __('messages.use_clear_images') }}</small>
                                    <p class="text-muted small mb-0">{{ __('messages.image_tip') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <div class="text-warning">
                                    <i class="fa fa-star"></i>
                                </div>
                                <div>
                                    <small class="fw-semibold">{{ __('messages.set_appropriate_points') }}</small>
                                    <p class="text-muted small mb-0">{{ __('messages.points_tip') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <div class="text-info">
                                    <i class="fa fa-box"></i>
                                </div>
                                <div>
                                    <small class="fw-semibold">{{ __('messages.start_with_small_quantity') }}</small>
                                    <p class="text-muted small mb-0">{{ __('messages.quantity_tip') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <div class="text-primary">
                                    <i class="fa fa-users"></i>
                                </div>
                                <div>
                                    <small class="fw-semibold">{{ __('messages.use_groups_wisely') }}</small>
                                    <p class="text-muted small mb-0">{{ __('messages.group_tip') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
</div>

<!-- Success Modal -->
<x-modal id="successModal" content-class="border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-gradient-success text-white rounded-top-4 py-4">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-25 rounded-circle p-2">
                <i class="fa fa-check fa-lg"></i>
            </div>
            <div>
                <h5 class="modal-title mb-0 fw-bold">{{ __('messages.reward_created') }}</h5>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
    </div>
    <div class="modal-body p-4 text-center">
        <i class="fa fa-gift fa-4x text-success mb-3"></i>
        <h4 class="fw-bold mb-3">{{ __('messages.congratulations') }}</h4>
        <p class="text-muted mb-4">{{ __('messages.reward_created_successfully') }}</p>
        <div class="d-flex gap-2">
            <a href="{{ route('rewards.index') }}" class="btn btn-outline-success rounded-pill px-4 py-2 flex-fill">
                {{ __('messages.view_all_rewards') }}
            </a>
            <button type="button" class="btn btn-success rounded-pill px-4 py-2 flex-fill" onclick="resetForm()">
                {{ __('messages.create_another') }}
            </button>
        </div>
    </div>
</x-modal>

<!-- Loading Overlay -->
<x-modal id="loadingModal" data-bs-backdrop="static" data-bs-keyboard="false" content-class="border-0 bg-transparent shadow-none">
    <div class="modal-body text-center">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">{{ __('messages.creating_reward') }}...</span>
        </div>
        <h5 class="mt-3 text-dark">{{ __('messages.creating_reward') }}...</h5>
    </div>
</x-modal>

<x-page-style name="rewards-create" />

<x-toast />
<x-page-script name="rewards-create" :data="[
        'pleaseSelectImageFile' => __('messages.please_select_image_file'),
        'fileSizeExceeds5mb' => __('messages.file_size_exceeds_5mb'),
        'pleaseFillAllRequiredFields' => __('messages.please_fill_all_required_fields'),
        'failedToCreateReward' => __('messages.failed_to_create_reward'),
        'errorOccurred' => __('messages.error_occurred'),
    ]" />
@endsection