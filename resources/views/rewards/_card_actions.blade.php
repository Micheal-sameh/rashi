@php
    $btn = 'btn btn-sm rounded-pill flex-fill d-flex align-items-center justify-content-center gap-1 py-2';
    $status = $reward->status;
@endphp
@if ($status == \App\Enums\RewardStatus::ACTIVE || $status == \App\Enums\RewardStatus::CANCELLED)
    <div class="d-flex gap-2">
        <button class="{{ $btn }} btn-primary" onclick="addQuantity({{ $reward->id }})">
            <i class="fa fa-plus"></i>
            <span>{{ __('messages.add_quantity') }}</span>
        </button>
        @if ($status == \App\Enums\RewardStatus::ACTIVE)
            <button class="{{ $btn }} btn-outline-danger" onclick="cancelReward({{ $reward->id }})">
                <i class="fa fa-times"></i>
                <span>{{ __('messages.cancel') }}</span>
            </button>
        @endif
    </div>
@elseif($status == \App\Enums\RewardStatus::INACTIVE)
    <div class="d-flex gap-2">
        <button class="{{ $btn }} btn-success" onclick="activateReward({{ $reward->id }})">
            <i class="fa fa-check"></i>
            <span>{{ __('messages.activate') }}</span>
        </button>
    </div>
@else
    <div class="text-center py-2">
        <span class="text-muted">{{ __('messages.no_actions_available') }}</span>
    </div>
@endif
