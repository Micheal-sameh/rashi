@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-trophy" :title="__('messages.leaderboard')" :subtitle="__('messages.leaderboard_subtitle')">
            <x-slot:actions>
                <a href="{{ route('users.leaderboard.export', request()->query()) }}" class="btn btn-success">
                    <i class="fa fa-download me-2"></i>{{ __('messages.export_pdf') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Filter Form -->
        <x-card class="mb-4">
            <form method="GET" action="{{ route('users.leaderboard') }}" class="row g-3">
                <x-form-field col="col-md-4" for="group_id" label-class="rs-label-md" :label="__('messages.group')">
                    <x-select name="group_id" id="group_id">
                        <option value="">{{ __('messages.all_groups') }}</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                                {{ $group->name }} ({{ $group->abbreviation }})
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>
                @if ($services->isNotEmpty())
                    <x-form-field col="col-md-4" for="service_id" label-class="rs-label-md" :label="__('messages.service')">
                        <x-select name="service_id" id="service_id">
                            <option value="">{{ __('messages.all_services') }}</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" {{ request('service_id') == $service->id ? 'selected' : '' }}>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                @endif
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">{{ __('messages.filter') }}</button>
                </div>
            </form>
        </x-card>

        @if ($users->count())
            <!-- Stats -->
            <div class="row g-3 mb-4">
                @if ($users->currentPage() === 1)
                <div class="col-6 col-lg-3">
                    <x-stat-card icon="fas fa-trophy" :label="__('messages.rank').' 1'">{{ $users->first()->name }}</x-stat-card>
                </div>
                <div class="col-6 col-lg-3">
                    <x-stat-card icon="fas fa-star" tone="warning" :label="__('messages.score')">{{ $users->first()->score }}</x-stat-card>
                </div>
                <div class="col-6 col-lg-3">
                    <x-stat-card icon="fas fa-coins" tone="success" :label="__('messages.points')">{{ $users->first()->points }}</x-stat-card>
                </div>
                @endif
                <div class="col-6 col-lg-3">
                    <x-stat-card icon="fas fa-users" tone="secondary" :label="__('messages.users')">{{ $users->total() }}</x-stat-card>
                </div>
            </div>

            @php
                $avatar = fn ($user) => $user->getFirstMediaUrl('profile_images') ?: asset('images/default-avatar.svg');
            @endphp

            <!-- Desktop Table View -->
            <x-card class="overflow-hidden d-none d-md-block" :body="false">
                <x-responsive-table>
                    <x-slot:head>
                        <th class="rs-label-md">{{ __('messages.rank') }}</th>
                        <th class="rs-label-md">{{ __('messages.name') }}</th>
                        <th class="rs-label-md">{{ __('messages.score') }}</th>
                        <th class="rs-label-md">{{ __('messages.points') }}</th>
                        <th class="rs-label-md">{{ __('messages.image') }}</th>
                    </x-slot>

                    @foreach ($users as $user)
                        <tr>
                            <td class="fw-bold">
                                @if ($user->rank <= 3)
                                    <span class="badge" style="background: rgba(46, 125, 50, 0.1); color: var(--color-primary);">
                                        <i class="fas fa-trophy me-1"></i>{{ $user->rank }}
                                    </span>
                                @else
                                    {{ $user->rank }}
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td><span class="badge" style="background: var(--color-warning-container); color: var(--color-warning);">{{ $user->score }}</span></td>
                            <td><span class="badge" style="background: var(--color-success-container); color: var(--color-on-success-container);">{{ $user->points }}</span></td>
                            <td>
                                <button type="button" class="image-trigger" data-preview="{{ $avatar($user) }}" data-preview-title="{{ $user->name }}" aria-label="{{ __('messages.view') }}: {{ $user->name }}"><img src="{{ $avatar($user) }}" alt="" class="zoomable-image" style="width: 44px; height: 44px; object-fit: cover; border-radius: 50%;"></button>
                            </td>
                        </tr>
                    @endforeach
                </x-responsive-table>
            </x-card>

            <!-- Mobile Card View -->
            <div class="d-md-none">
                @foreach ($users as $user)
                    <x-card class="mb-3" body-class="d-flex align-items-center p-4">
                        <div class="me-3">
                            <span class="badge fs-6 fw-bold" style="background: rgba(46, 125, 50, 0.1); color: var(--color-primary);">{{ $user->rank }}</span>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="card-title mb-1 fw-bold">{{ $user->name }}</h6>
                            <div class="d-flex gap-2">
                                <span class="badge" style="background: var(--color-warning-container); color: var(--color-warning);">{{ __('messages.score') }}: {{ $user->score }}</span>
                                <span class="badge" style="background: var(--color-success-container); color: var(--color-on-success-container);">{{ __('messages.points') }}: {{ $user->points }}</span>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="image-trigger" data-preview="{{ $avatar($user) }}" data-preview-title="{{ $user->name }}" aria-label="{{ __('messages.view') }}: {{ $user->name }}"><img src="{{ $avatar($user) }}" alt="" class="zoomable-image rounded-circle" style="width: 60px; height: 60px; object-fit: cover;"></button>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <x-pagination :paginator="$users" class="pt-3" />
        @else
            <x-notice>{{ __('messages.no_users_found') }}</x-notice>
        @endif
    </div>

    <x-image-viewer />

    <x-page-style name="users-leaderboard" />
@endsection
