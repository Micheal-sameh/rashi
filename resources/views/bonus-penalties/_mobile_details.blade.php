<div class="row g-2 mb-2">
    <div class="col-6">
        <small class="text-muted">{{ __('messages.points') }}</small>
        <div class="fw-semibold">{{ $bonusPenalty->points }}</div>
    </div>
    <div class="col-6">
        <small class="text-muted">{{ __($creatorLabel) }}</small>
        <div class="fw-semibold">{{ $bonusPenalty->creator->name ?? '' }}</div>
    </div>
</div>

<div class="mb-2">
    <small class="text-muted">{{ __('messages.reason') }}</small>
    <div>{{ $bonusPenalty->reason }}</div>
</div>
