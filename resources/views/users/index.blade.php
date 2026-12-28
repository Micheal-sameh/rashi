@extends('layouts.sideBar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/users.css') }}?v={{ filemtime(public_path('css/users.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/users-index.js') }}?v={{ filemtime(public_path('js/users-index.js')) }}" defer></script>
@endpush

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4 users-page">
        <header class="users-hero">
            <div class="users-hero-top">
                <div>
                    <h1>{{ __('messages.users') }}</h1>
                    <p>{{ __('messages.manage_users_subtitle') }}</p>
                </div>
                <div class="users-hero-actions">
                    <a href="{{ route('users.admins') }}" class="users-hero-button">
                        <i class="fas fa-user-shield" aria-hidden="true"></i>{{ __('messages.admin_users') }}
                    </a>
                    <a href="{{ route('users.export', request()->except('page', 'is_filter')) }}" id="exportUsers"
                        data-base-url="{{ route('users.export') }}" class="users-hero-button is-solid">
                        <i class="fa fa-file-excel" aria-hidden="true"></i>{{ __('messages.export_excel') }}
                    </a>
                </div>
            </div>

            <dl class="users-hero-stats">
                @foreach (['total_users' => ['fa-users', $totalUsers], 'total_families' => ['fa-house-chimney-user', $totalFamilies]] as $label => [$icon, $value])
                    <div>
                        <i class="fa {{ $icon }}" aria-hidden="true"></i>
                        <dt>{{ __('messages.'.$label) }}</dt>
                        <dd>{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </header>

        <form id="userFilters" class="users-filters" method="GET" action="{{ route('users.index') }}"
            role="search" onsubmit="return false" data-error-message="{{ __('messages.error_loading_data') }}">
            <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
            <input type="hidden" name="direction" value="{{ request('direction', 'asc') }}">

            <div class="users-search">
                <i class="fa fa-search" aria-hidden="true"></i>
                <input type="search" name="name" class="form-control" autocomplete="off" value="{{ request('name') }}"
                    placeholder="{{ __('messages.search_members') }}" aria-label="{{ __('messages.search_members') }}">
            </div>
            <div class="users-filter">
                <x-select name="group_id" aria-label="{{ __('messages.groups') }}">
                    <option value="">{{ __('messages.all_groups') }}</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </x-select>
            </div>
            @if ($services->isNotEmpty())
                <div class="users-filter">
                    <x-select name="service_id" aria-label="{{ __('messages.services') }}">
                        <option value="">{{ __('messages.all_services') }}</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected(request('service_id') == $service->id)>{{ $service->name }}</option>
                        @endforeach
                    </x-select>
                </div>
            @endif
        </form>

        <div id="userTableWrapper">
            @include('users.user-table', ['users' => $users])
        </div>
    </div>

    <x-image-viewer />
@endsection
