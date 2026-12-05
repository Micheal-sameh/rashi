<span class="text-gradient fw-semibold user-detail" style="cursor:pointer;"
    data-name="{{ $bonusPenalty->user->name ?? '' }}"
    data-membership_code="{{ $bonusPenalty->user->membership_code ?? '' }}"
    data-phone="{{ $bonusPenalty->user->phone ?? '' }}">
    {{ $bonusPenalty->user->name ?? '' }}
</span>
