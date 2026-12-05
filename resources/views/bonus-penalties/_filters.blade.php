@php
    $col = ($showUserFilter ?? false) ? 'col-md-3' : 'col-md-4';
@endphp
<!-- Search Filter Form -->
<div class="card rounded-4 shadow-soft mb-4">
    <div class="card-body">
        <form method="GET" action="{{ $action }}" class="row g-3">
            <div class="{{ $col }}">
                <label for="search" class="form-label">{{ __('messages.search') }}</label>
                <input type="text" name="search" id="search" class="form-control"
                    placeholder="{{ __('messages.search_by_name_or_code') }}" value="{{ request('search') }}">
            </div>

            <div class="{{ $col }}">
                <label for="created_by" class="form-label">{{ __('messages.created_by') }}</label>
                <select name="created_by" id="created_by" class="form-select">
                    <option value="">{{ __('messages.all') }}</option>
                    @foreach (App\Models\User::whereHas('bonusPenaltiesCreated')->orderBy('name')->get() as $creator)
                        <option value="{{ $creator->id }}" {{ request('created_by') == $creator->id ? 'selected' : '' }}>
                            {{ $creator->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($showUserFilter ?? false)
                <div class="{{ $col }}">
                    <label for="user_id" class="form-label">{{ __('messages.user_name') }}</label>
                    <select name="user_id" id="user_id" class="form-select">
                        <option value="">{{ __('messages.all') }}</option>
                        @foreach (App\Models\User::orderBy('name')->get() as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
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
    </div>
</div>
