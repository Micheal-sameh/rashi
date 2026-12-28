@php
    $col = ($showUserFilter ?? false) ? 'col-md-3' : 'col-md-4';
@endphp
<!-- Search Filter Form -->
<x-card class="mb-4">
    <form method="GET" action="{{ $action }}" class="row g-3">
        <x-form-field :col="$col" for="search" :label="__('messages.search')">
            <input type="text" name="search" id="search" class="form-control"
                placeholder="{{ __('messages.search_by_name_or_code') }}" value="{{ request('search') }}">
        </x-form-field>

        <x-form-field :col="$col" for="created_by" :label="__('messages.created_by')">
            <x-select name="created_by" id="created_by">
                <option value="">{{ __('messages.all') }}</option>
                @foreach (App\Models\User::whereHas('bonusPenaltiesCreated')->orderBy('name')->get() as $creator)
                    <option value="{{ $creator->id }}" {{ request('created_by') == $creator->id ? 'selected' : '' }}>
                        {{ $creator->name }}
                    </option>
                @endforeach
            </x-select>
        </x-form-field>

        @if ($showUserFilter ?? false)
            <x-form-field :col="$col" for="user_id" :label="__('messages.user_name')">
                <x-select name="user_id" id="user_id">
                    <option value="">{{ __('messages.all') }}</option>
                    @foreach (App\Models\User::orderBy('name')->get() as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </x-select>
            </x-form-field>
        @endif

        <div class="{{ $col }} d-flex align-items-end">
            <button type="submit" class="btn btn-primary me-2">
                <i class="fa fa-search me-1"></i>{{ __('messages.search') }}
            </button>
            <a href="{{ $action }}" class="btn btn-secondary">
                <i class="fa fa-redo me-1"></i>{{ __('messages.reset') }}
            </a>
        </div>
    </form>
</x-card>
