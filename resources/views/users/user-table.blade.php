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
        @include('users._member-card')
    @empty
        <x-empty-state icon="fa-users" class="members-empty">{{ __('messages.no_users') }}</x-empty-state>
    @endforelse
</div>

<x-pagination :paginator="$users" class="pt-4" />
