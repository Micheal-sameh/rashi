@php
    $statusConfig = [
        \App\Enums\RewardStatus::ACTIVE => ['class' => 'bg-success-subtle text-success', 'icon' => 'check-circle'],
        \App\Enums\RewardStatus::CANCELLED => ['class' => 'bg-danger-subtle text-danger', 'icon' => 'times-circle'],
        \App\Enums\RewardStatus::INACTIVE => ['class' => 'bg-secondary-subtle text-secondary', 'icon' => 'pause-circle'],
    ];
    $config = $statusConfig[$reward->status] ?? $statusConfig[\App\Enums\RewardStatus::INACTIVE];
    $compact = $compact ?? false;
@endphp
<span id="{{ $badgeId }}"
    class="badge d-inline-flex align-items-center gap-1 rounded-pill {{ $compact ? 'px-2 py-1' : 'px-3 py-2' }} {{ $config['class'] }}">
    <i class="fa fa-{{ $config['icon'] }} fa-xs"></i>
    @unless ($compact)
        {{ \App\Enums\RewardStatus::getStringValue($reward->status) }}
    @endunless
</span>
