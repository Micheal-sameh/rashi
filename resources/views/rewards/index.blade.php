@extends('layouts.sideBar')

@php
    use App\Enums\RewardStatus;

    $total = array_sum($statusCounts);
    $search = trim((string) request('search'));
    $status = (int) request('status');
@endphp

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4 rewards-page">
        <x-page-header icon="fa-gift" :title="__('messages.rewards')" :subtitle="__('messages.manage_your_rewards_catalog')">
            @if ($total)
                <x-slot:actions>
                    <a href="{{ route('rewards.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus me-1" aria-hidden="true"></i>{{ __('messages.create_reward') }}
                    </a>
                </x-slot>
            @endif
            @if ($total)
                <x-slot:stats>
                    @foreach ([
                        'total_rewards' => ['fa-gift', $total],
                        'active_rewards' => ['fa-circle-check', $activeRewardsCount],
                        'available_quantity' => ['fa-box', $totalQuantity],
                        'total_points_value' => ['fa-star', $totalPointsValue],
                    ] as $label => [$icon, $value])
                        <div>
                            <i class="fa {{ $icon }}" aria-hidden="true"></i>
                            <dt>{{ __('messages.'.$label) }}</dt>
                            <dd>{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </x-slot>
            @endif
        </x-page-header>

        @if (! $total)
            <x-card class="rewards-empty">
                <i class="fa fa-gift" aria-hidden="true"></i>
                <h2>{{ __('messages.no_rewards_found') }}</h2>
                <p>{{ __('messages.rewards_empty_help') }}</p>
                <a href="{{ route('rewards.create') }}" class="btn btn-primary px-4">{{ __('messages.create_first_reward') }}</a>
            </x-card>
        @else
            <div class="rewards-toolbar">
                <nav class="rewards-filters" aria-label="{{ __('messages.status') }}">
                    @foreach ([0 => ['name' => __('messages.all'), 'count' => $total]] + collect(RewardStatus::options())->keyBy('value')->map(fn ($o) => ['name' => $o['name'], 'count' => $statusCounts[$o['value']] ?? 0])->all() as $value => $filter)
                        @if ($value === 0 || $filter['count'] || $status === $value)
                            <a href="{{ route('rewards.index', array_filter(['status' => $value, 'search' => $search])) }}"
                                @class(['active' => $status === $value]) @if ($status === $value) aria-current="page" @endif>
                                {{ $filter['name'] }} <span>{{ $filter['count'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>

                <form action="{{ route('rewards.index') }}" method="GET" role="search" class="rewards-search">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <input type="search" name="search" class="form-control" value="{{ $search }}"
                        placeholder="{{ __('messages.search_rewards') }}" aria-label="{{ __('messages.search_rewards') }}">
                    <button type="submit" class="btn btn-secondary" aria-label="{{ __('messages.search') }}">
                        <i class="fa fa-search" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            @if ($rewards->isEmpty())
                <x-card class="rewards-empty">
                    <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
                    <h2>{{ __('messages.no_matching_rewards') }}</h2>
                    <a href="{{ route('rewards.index') }}" class="btn btn-secondary">{{ __('messages.clear_filters') }}</a>
                </x-card>
            @else
                <div class="rewards-grid">
                    @foreach ($rewards as $reward)
                        @include('rewards._card')
                    @endforeach
                </div>

                <x-pagination :paginator="$rewards" class="pt-4" />
            @endif
        @endif
    </div>

    <x-modal id="addQuantityModal" :title="__('messages.add_quantity')">
        <form id="addQuantityForm" novalidate>
            <div class="modal-body">
                <p class="fw-semibold mb-3" data-reward-name></p>
                <label class="form-label" for="add_quantity">{{ __('messages.quantity_to_add') }}</label>
                <input type="number" class="form-control form-control-lg" id="add_quantity" min="1" step="1" inputmode="numeric">
                <div class="invalid-feedback">{{ __('messages.enter_valid_quantity') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('messages.update_quantity') }}</button>
            </div>
        </form>
    </x-modal>

    <x-modal id="confirmModal" :title="__('messages.confirmation_required')">
        <div class="modal-body">
            <p class="mb-1" id="confirmQuestion"></p>
            <p class="fw-semibold mb-0" data-reward-name></p>
            <p class="text-danger mt-2 mb-0" id="confirmWarning">{{ __('messages.stock_will_be_zero') }}</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
            <button type="button" class="btn" id="confirmButton">{{ __('messages.confirm') }}</button>
        </div>
    </x-modal>

    <x-image-viewer />
    <x-page-style name="rewards-index" />
    <x-toast />
    <x-page-script name="rewards-index" :data="[
        'quantityUpdatedSuccessfully' => __('messages.quantity_updated_successfully'),
        'failedUpdateQuantity' => __('messages.failed_update_quantity'),
        'errorOccurred' => __('messages.error_occurred'),
        'confirmActivateReward' => __('messages.confirm_activate_reward'),
        'rewardActivatedSuccessfully' => __('messages.reward_activated_successfully'),
        'failedActivateReward' => __('messages.failed_activate_reward'),
        'confirmCancelReward' => __('messages.confirm_cancel_reward'),
        'rewardCancelledSuccessfully' => __('messages.reward_cancelled_successfully'),
        'failedCancelReward' => __('messages.failed_cancel_reward'),
    ]" />
@endsection
