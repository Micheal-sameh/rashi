{{-- Also returned on its own for AJAX filtering: keep styles and scripts in users/index. --}}
@php
    $sortBy = request('sort_by');
    $direction = request('direction', 'asc') === 'asc' ? 'asc' : 'desc';
    $filtered = request()->filled('name') || request()->filled('group_id') || request()->filled('service_id');
@endphp

<div class="users-toolbar">
    <div class="users-result">
        <span aria-live="polite">{{ __('messages.users_found', ['count' => number_format($users->total())]) }}</span>
        @if ($filtered)
            <button type="button" class="btn btn-link btn-sm p-0" data-clear>{{ __('messages.clear_filters') }}</button>
        @endif
    </div>

    <div class="users-sorts">
        @foreach (\App\Models\User::SORTABLE as $column)
            <button type="button" data-sort="{{ $column }}" aria-pressed="{{ $sortBy === $column ? 'true' : 'false' }}"
                @if ($sortBy === $column) data-direction="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                {{ __('messages.'.$column) }}
                @if ($sortBy === $column)
                    <i class="fa fa-arrow-{{ $direction === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                    <span class="visually-hidden">{{ __('messages.'.($direction === 'asc' ? 'ascending' : 'descending')) }}</span>
                @endif
            </button>
        @endforeach
    </div>
</div>

<div class="members-grid">
    @forelse ($users as $user)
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
    @empty
        <x-empty-state icon="fa-users" class="members-empty">{{ __('messages.no_users') }}</x-empty-state>
    @endforelse
</div>

<x-pagination :paginator="$users" class="pt-4" />
