@forelse($bonusPenalty->user->groups->where('name', '!=', 'General') as $group)
    <span class="badge bg-info-subtle text-info">{{ $group->name }}</span>
@empty
    <span class="text-muted">-</span>
@endforelse
