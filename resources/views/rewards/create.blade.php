@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4 reward-create">
    <x-page-header icon="fa-gift" :title="__('messages.create_reward')" :subtitle="__('messages.add_new_reward_for_users')">
        <x-slot:actions>
            <x-back-button :href="route('rewards.index')">{{ __('messages.back_to_rewards') }}</x-back-button>
        </x-slot>
    </x-page-header>

    {{-- novalidate: the script validates, so every problem shows under its own field. --}}
    <form action="{{ route('rewards.store') }}" method="POST" enctype="multipart/form-data" id="rewardForm" novalidate>
        @csrf

        <div class="row g-4">
            <div class="col-lg-8">
                <x-card class="mb-4">
                    <h2 class="reward-section-title">{{ __('messages.reward_details') }}</h2>

                    <div class="row g-3">
                        <x-form-field col="col-12" for="name" :label="__('messages.reward_name')" required>
                            <input type="text" class="form-control form-control-lg @error('name') is-invalid @enderror"
                                id="name" name="name" value="{{ old('name') }}" autocomplete="off"
                                placeholder="{{ __('messages.enter_reward_name') }}" required autofocus>
                            <div class="invalid-feedback" data-error="name">@error('name'){{ $message }}@enderror</div>
                        </x-form-field>

                        <x-form-field col="col-sm-6" for="points" :label="__('messages.points_required')" :help="__('messages.points_help')" required>
                            <input type="number" class="form-control @error('points') is-invalid @enderror"
                                id="points" name="points" value="{{ old('points') }}" min="1" step="1"
                                inputmode="numeric" placeholder="100" required>
                            <div class="invalid-feedback" data-error="points">@error('points'){{ $message }}@enderror</div>
                        </x-form-field>

                        <x-form-field col="col-sm-6" for="quantity" :label="__('messages.initial_quantity')" :help="__('messages.quantity_help')" required>
                            <input type="number" class="form-control @error('quantity') is-invalid @enderror"
                                id="quantity" name="quantity" value="{{ old('quantity', 1) }}" min="1" step="1"
                                inputmode="numeric" required>
                            <div class="invalid-feedback" data-error="quantity">@error('quantity'){{ $message }}@enderror</div>
                        </x-form-field>

                        <div class="col-12">
                            <span class="form-label d-block" id="statusLabel">{{ __('messages.status') }}</span>
                            <div class="btn-group" role="radiogroup" aria-labelledby="statusLabel">
                                @foreach (App\Enums\RewardStatus::options() as $status)
                                    @if (in_array($status['value'], [App\Enums\RewardStatus::ACTIVE, App\Enums\RewardStatus::INACTIVE], true))
                                        <input type="radio" class="btn-check" name="status" id="status-{{ $status['value'] }}"
                                            value="{{ $status['value'] }}"
                                            @checked(old('status', App\Enums\RewardStatus::ACTIVE) == $status['value'])>
                                        <label class="btn btn-outline-primary px-4" for="status-{{ $status['value'] }}">{{ $status['name'] }}</label>
                                    @endif
                                @endforeach
                            </div>
                            <small class="reward-hint">{{ __('messages.status_help') }}</small>
                            <div class="invalid-feedback d-block" data-error="status">@error('status'){{ $message }}@enderror</div>
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <h2 class="reward-section-title">{{ __('messages.who_can_get_it') }}</h2>
                    <p class="reward-hint mt-0 mb-3">{{ __('messages.reward_audience_help') }}</p>

                    <div class="row g-3">
                        <x-form-field :col="$services->isNotEmpty() ? 'col-sm-6' : 'col-12'" for="group_id" :label="__('messages.group')">
                            <x-select id="group_id" name="group_id">
                                <option value="">{{ __('messages.select_group_optional') }}</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected(old('group_id') == $group->id)>{{ $group->name }}</option>
                                @endforeach
                            </x-select>
                            <div class="invalid-feedback d-block" data-error="group_id">@error('group_id'){{ $message }}@enderror</div>
                        </x-form-field>

                        @if ($services->isNotEmpty())
                            <x-form-field col="col-sm-6" for="service_id" :label="__('messages.service')">
                                <x-select id="service_id" name="service_id">
                                    <option value="">{{ __('messages.choose_a_service') }}</option>
                                    @foreach ($services as $service)
                                        <option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }}</option>
                                    @endforeach
                                </x-select>
                                <div class="invalid-feedback d-block" data-error="service_id">@error('service_id'){{ $message }}@enderror</div>
                            </x-form-field>
                        @endif
                    </div>
                </x-card>
            </div>

            <div class="col-lg-4">
                <div class="reward-aside">
                    <x-card class="mb-3">
                        <label class="form-label" for="image">{{ __('messages.reward_image') }} <span class="text-danger">*</span></label>

                        {{-- The input stays in the page, only hidden from view, so the keyboard can reach it. --}}
                        <input type="file" class="visually-hidden" id="image" name="image" accept="image/png,image/jpeg">
                        <label for="image" class="reward-drop" id="imageDrop">
                            <span class="reward-drop-empty">
                                <i class="fa fa-cloud-arrow-up" aria-hidden="true"></i>
                                <strong>{{ __('messages.drag_drop_or_click') }}</strong>
                                <small>{{ __('messages.reward_image_rules') }}</small>
                            </span>
                            <img id="imagePreview" alt="{{ __('messages.reward_image') }}" hidden>
                        </label>
                        <div class="invalid-feedback d-block" data-error="image" role="alert">@error('image'){{ $message }}@enderror</div>

                        <div class="reward-summary">
                            <div class="reward-summary-name" id="summaryName">{{ __('messages.reward_name') }}</div>
                            <div class="reward-summary-row">
                                <span class="reward-summary-points"><i class="fa fa-star" aria-hidden="true"></i> <span id="summaryPoints">0</span> {{ __('messages.points') }}</span>
                                <span><span id="summaryQuantity">1</span> {{ __('messages.units') }}</span>
                            </div>
                            <div class="reward-summary-audience"><i class="fa fa-users" aria-hidden="true"></i> <span id="summaryAudience">{{ __('messages.everyone') }}</span></div>
                        </div>
                    </x-card>

                    <button type="submit" class="btn btn-primary w-100 py-2" id="submitButton">
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span>
                        {{ __('messages.create_reward') }}
                    </button>
                    <button type="reset" class="btn btn-link w-100 mt-1">{{ __('messages.reset') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>

<x-modal id="successModal" :title="__('messages.reward_created')">
    <div class="modal-body">
        <p class="mb-0">{{ __('messages.reward_created_successfully') }}</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="createAnother">{{ __('messages.create_another') }}</button>
        <a href="{{ route('rewards.index') }}" class="btn btn-primary">{{ __('messages.view_all_rewards') }}</a>
    </div>
</x-modal>

<x-page-style name="rewards-create" />

<x-toast />
<x-page-script name="rewards-create" :data="[
        'pleaseSelectImageFile' => __('messages.please_select_image_file'),
        'fileSizeExceeds5mb' => __('messages.file_size_exceeds_5mb'),
        'pleaseFillThisField' => __('messages.please_fill_this_field'),
        'enterWholeNumberAboveZero' => __('messages.enter_whole_number_above_zero'),
        'failedToCreateReward' => __('messages.failed_to_create_reward'),
        'errorOccurred' => __('messages.error_occurred'),
        'everyone' => __('messages.everyone'),
        'rewardName' => __('messages.reward_name'),
    ]" />
@endsection
