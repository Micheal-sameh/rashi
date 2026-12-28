<article class="member-card" data-href="{{ route('users.show', $user->id) }}" tabindex="0"
    style="--hue: {{ [134, 168, 204, 262, 24, 340][$user->id % 6] }}">
    <div class="member-head">
        @if ($user->hasMedia('profile_images'))
            @include('users.partials.avatar', ['size' => 64])
        @else
            <span class="member-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        @endif
        <div class="member-who">
            <h2>{{ $user->name }}</h2>
            @if ($user->membership_code)
                <span class="member-code" dir="ltr">{{ $user->membership_code }}</span>
            @endif
        </div>
    </div>

    <ul class="member-contact">
        @if ($user->phone)
            <li><i class="fa fa-phone" aria-hidden="true"></i><span dir="ltr">{{ $user->phone }}</span></li>
        @endif
        @if ($user->email)
            <li><i class="fa fa-envelope" aria-hidden="true"></i><span dir="ltr" title="{{ $user->email }}">{{ $user->email }}</span></li>
        @endif
    </ul>

    <div class="member-tags">
        @foreach ($user->roles->pluck('name')->intersect(\App\Models\User::PANEL_ROLES) as $role)
            <span class="member-role">{{ __('messages.role_'.$role) }}</span>
        @endforeach
        @foreach ($user->groups as $group)
            <span>{{ $group->name }}</span>
        @endforeach
    </div>

    <dl class="member-figures">
        <div class="is-points">
            <dt>{{ __('messages.points') }}</dt>
            <dd>{{ number_format($user->points ?? 0) }}</dd>
        </div>
        <div>
            <dt>{{ __('messages.score') }}</dt>
            <dd>{{ number_format($user->score ?? 0) }}</dd>
        </div>
    </dl>
</article>
