@php
    use App\Enums\RewardStatus;

    $state = (int) $reward->status;
    $image = $reward->getFirstMediaUrl('rewards_images');
    $badge = [
        RewardStatus::ACTIVE => 'text-bg-success',
        RewardStatus::FINISHED => 'text-bg-warning',
        RewardStatus::CANCELLED => 'text-bg-danger',
    ][$state] ?? 'text-bg-secondary';
    $audience = collect([$reward->group?->name, $reward->service?->name])->filter()->join(' · ');
@endphp
<article class="card reward-card" id="reward-{{ $reward->id }}" data-id="{{ $reward->id }}" data-name="{{ $reward->name }}">
    <div class="reward-card-media">
        @if ($image)
            <button type="button" class="image-trigger" data-preview="{{ $image }}" data-preview-title="{{ $reward->name }}"
                aria-label="{{ __('messages.view') }}: {{ $reward->name }}">
                <img src="{{ $image }}" alt="" loading="lazy">
            </button>
        @else
            <i class="fa fa-gift" aria-hidden="true"></i>
        @endif
        <span class="badge {{ $badge }}">{{ RewardStatus::getStringValue($state) }}</span>
    </div>

    <div class="reward-card-body">
        <h2>{{ $reward->name }}</h2>
        <div class="reward-card-row">
            <span class="reward-card-points"><i class="fa fa-star" aria-hidden="true"></i> {{ number_format($reward->points) }} {{ __('messages.points') }}</span>
            @if ($reward->quantity > 0)
                <span><strong>{{ number_format($reward->quantity) }}</strong> {{ __('messages.units_left') }}</span>
            @else
                <span class="text-danger">{{ __('messages.out_of_stock') }}</span>
            @endif
        </div>
        <div class="reward-card-audience">
            <i class="fa fa-users" aria-hidden="true"></i> {{ $audience ?: __('messages.everyone') }}
        </div>

        <div class="reward-card-actions">
            @if ($state === RewardStatus::INACTIVE)
                <button type="button" class="btn btn-sm btn-primary" data-action="activate">{{ __('messages.activate') }}</button>
            @else
                {{-- Adding stock puts a sold-out or cancelled reward back on sale. --}}
                <button type="button" class="btn btn-sm btn-primary" data-action="add">
                    <i class="fa fa-plus me-1" aria-hidden="true"></i>{{ __('messages.add_quantity') }}
                </button>
                @if ($state === RewardStatus::ACTIVE)
                    <button type="button" class="btn btn-sm btn-outline-danger" data-action="cancel">{{ __('messages.cancel') }}</button>
                @endif
            @endif
        </div>
    </div>
</article>
