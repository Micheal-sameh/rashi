@extends('layouts.sideBar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/users.css') }}?v={{ filemtime(public_path('css/users.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/users-index.js') }}?v={{ filemtime(public_path('js/users-index.js')) }}" defer></script>
@endpush

@section('content')
    @php($filterColumn = $services->isNotEmpty() ? 'col-md-4' : 'col-md-6')

    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-users" :title="__('messages.users')" :subtitle="__('messages.manage_users_subtitle')">
            <x-slot:actions>
                <a href="{{ route('users.admins') }}" class="btn btn-secondary">
                    <i class="fas fa-user-shield me-2" aria-hidden="true"></i>{{ __('messages.admin_users') }}
                </a>
                <a href="{{ route('users.export', request()->except('page', 'is_filter')) }}" id="exportUsers"
                    data-base-url="{{ route('users.export') }}" class="btn btn-success">
                    <i class="fa fa-file-excel me-2" aria-hidden="true"></i>{{ __('messages.export_excel') }}
                </a>
            </x-slot>
        </x-page-header>

        <div class="row g-3 mb-4">
            @foreach ([
                ['tone' => 'primary', 'icon' => 'fa-users', 'label' => 'total_users', 'value' => $totalUsers],
                ['tone' => 'success', 'icon' => 'fa-home', 'label' => 'total_families', 'value' => $totalFamilies],
            ] as $stat)
                <div class="col-6 col-lg-3">
                    <div class="rs-stat-card tone-{{ $stat['tone'] }}">
                        <div class="rs-stat-top">
                            <span class="rs-label-md">{{ __('messages.'.$stat['label']) }}</span>
                            <div class="rs-stat-icon"><i class="fas {{ $stat['icon'] }}" aria-hidden="true"></i></div>
                        </div>
                        <div class="rs-stat-value">{{ number_format($stat['value']) }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <form id="userFilters" class="card rounded-4 shadow-soft mb-4" method="GET" action="{{ route('users.index') }}"
            role="search" onsubmit="return false" data-error-message="{{ __('messages.error_loading_data') }}">
            <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
            <input type="hidden" name="direction" value="{{ request('direction', 'asc') }}">

            <div class="card-body">
                <div class="row g-3">
                    <div class="{{ $filterColumn }}">
                        <label class="rs-label-md" for="nameFilter">{{ __('messages.filter_by_name') }}</label>
                        <input type="search" id="nameFilter" name="name" class="form-control" autocomplete="off"
                            placeholder="{{ __('messages.filter_by_name') }}" value="{{ request('name') }}">
                    </div>
                    <div class="{{ $filterColumn }}">
                        <label class="rs-label-md" for="groupFilter">{{ __('messages.groups') }}</label>
                        <x-select id="groupFilter" name="group_id">
                            <option value="">{{ __('messages.groups') }}</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    @if ($services->isNotEmpty())
                        <div class="{{ $filterColumn }}">
                            <label class="rs-label-md" for="serviceFilter">{{ __('messages.services') }}</label>
                            <x-select id="serviceFilter" name="service_id">
                                <option value="">{{ __('messages.all_services') }}</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}" @selected(request('service_id') == $service->id)>{{ $service->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    @endif
                </div>
            </div>
        </form>

        <div id="userTableWrapper" class="rounded-4 shadow-soft overflow-hidden">
            @include('users.user-table', ['users' => $users])
        </div>
    </div>

    <dialog id="userImageDialog" class="user-image-dialog" aria-label="{{ __('messages.image') }}">
        <form method="dialog" data-allow-multi-submit>
            <button type="submit" class="user-image-close" aria-label="{{ __('messages.close') }}">&times;</button>
        </form>
        <img src="" alt="">
    </dialog>
@endsection
