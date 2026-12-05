<span
    class="badge {{ $bonusPenalty->type == \App\Enums\BonusPenaltyType::BONUS ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
    {{ \App\Enums\BonusPenaltyType::getStringValue($bonusPenalty->type) }}
</span>
