@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <!-- Header -->
        <x-page-header icon="fa-user-shield" :title="__('messages.admin_users')" :subtitle="__('messages.manage_admin_users')">
            <x-slot:actions>
                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    <i class="fa fa-users me-2"></i>{{ __('messages.all_users') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Search Bar -->
        <x-card class="mb-4">
            <form action="{{ route('users.admins') }}" method="GET">
                <div class="row g-3">
                    <x-form-field col="col-12 col-md-9 col-lg-10" label-class="rs-label-md" :label="__('messages.search')">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   class="form-control border-start-0"
                                   placeholder="{{ __('messages.search_by_name_email_code') }}"
                                   value="{{ request('search') }}">
                        </div>
                    </x-form-field>
                    <div class="col-12 col-md-3 col-lg-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa fa-search me-2"></i>{{ __('messages.search') }}
                        </button>
                    </div>
                </div>
            </form>
        </x-card>

        <!-- Stats Card -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <x-stat-card icon="fas fa-user-shield" :label="__('messages.total_admins')">{{ $admins->total() }}</x-stat-card>
            </div>
        </div>

        <!-- Desktop Table View -->
        <x-card class="overflow-hidden d-none d-lg-block" :body="false">
            <x-responsive-table>
                <x-slot:head>
                    <th class="rs-label-md py-3 px-4">#</th>
                    <th class="rs-label-md py-3">{{ __('messages.image') }}</th>
                    <th class="rs-label-md py-3">{{ __('messages.name') }}</th>
                    <th class="rs-label-md py-3">{{ __('messages.email') }}</th>
                    <th class="rs-label-md py-3">{{ __('messages.membership_code') }}</th>
                    <th class="rs-label-md py-3">{{ __('messages.phone') }}</th>
                    <th class="rs-label-md py-3">{{ __('messages.groups') }}</th>
                </x-slot>

                @forelse($admins as $index => $admin)
                    <tr class="border-bottom" data-href="{{ route('users.show', $admin->id) }}" tabindex="0">
                        <td class="px-4 fw-semibold">{{ $admins->firstItem() + $index }}</td>
                        <td>
                            @if($admin->getFirstMediaUrl('profile_images'))
                                <button type="button" class="image-trigger" data-preview="{{ $admin->getFirstMediaUrl('profile_images') }}"
                                    data-preview-title="{{ $admin->name }}" aria-label="{{ __('messages.view') }}: {{ $admin->name }}">
                                    <img src="{{ $admin->getFirstMediaUrl('profile_images') }}" alt=""
                                         class="rounded-circle zoomable-image shadow-sm"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                </button>
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center"
                                     style="width: 50px; height: 50px; background: var(--color-on-primary-container);">
                                    <i class="fas fa-user fs-5" style="color: var(--color-primary);"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div>
                                    <div class="fw-semibold">{{ $admin->name }}</div>
                                    <span class="badge mt-1" style="background: rgba(46, 125, 50, 0.1); color: var(--color-primary);">
                                        <i class="fas fa-shield-alt me-1"></i>{{ __('messages.admin_role') }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <i class="fas fa-envelope text-muted me-2"></i>
                            <span>{{ $admin->email }}</span>
                        </td>
                        <td>
                            <span class="badge" style="background: var(--color-secondary-container); color: var(--color-secondary);">
                                <i class="fas fa-id-card me-2"></i>{{ $admin->membership_code ?? __('messages.not_available') }}
                            </span>
                        </td>
                        <td>
                            <i class="fas fa-phone text-muted me-2"></i>
                            <span>{{ $admin->phone ?? __('messages.not_available') }}</span>
                        </td>
                        <td>
                            @if($admin->groups->isNotEmpty())
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($admin->groups as $group)
                                        <span class="badge" style="background: var(--color-success-container); color: var(--color-on-success-container);">
                                            {{ $group->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted">{{ __('messages.no_groups') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-empty-row colspan="7" class="py-5">
                        <x-empty-state icon="fa-user-shield">{{ __('messages.no_admin_users_found') }}</x-empty-state>
                    </x-empty-row>
                @endforelse
            </x-responsive-table>
        </x-card>

        <!-- Mobile Card View -->
        <div class="d-lg-none">
            @forelse($admins as $admin)
                <x-card class="mb-3" body-class="p-4" data-href="{{ route('users.show', $admin->id) }}" tabindex="0">
                                    <div class="d-flex align-items-start gap-3 mb-3">
                                        @if($admin->getFirstMediaUrl('profile_images'))
                                            <img src="{{ $admin->getFirstMediaUrl('profile_images') }}"
                                                 alt="{{ $admin->name }}"
                                                 class="rounded-circle shadow-sm"
                                                 style="width: 60px; height: 60px; object-fit: cover;">
                                        @else
                                            <div class="rounded-circle d-flex align-items-center justify-content-center"
                                                 style="width: 60px; height: 60px; background: var(--color-on-primary-container);">
                                                <i class="fas fa-user fs-4" style="color: var(--color-primary);"></i>
                                            </div>
                                        @endif
                                        <div class="flex-grow-1">
                                            <h6 class="fw-bold mb-2">{{ $admin->name }}</h6>
                                            <span class="badge" style="background: rgba(46, 125, 50, 0.1); color: var(--color-primary);">
                                                <i class="fas fa-shield-alt me-1"></i>{{ __('messages.admin_role') }}
                                            </span>
                                        </div>
                                    </div>

                    <div class="border-top pt-3">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <span class="rs-label-md d-block mb-1">{{ __('messages.email') }}</span>
                                                <div class="fw-semibold">
                                                    <i class="fas fa-envelope me-2" style="color: var(--color-primary);"></i>{{ $admin->email }}
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <span class="rs-label-md d-block mb-1">{{ __('messages.membership_code') }}</span>
                                                <div class="fw-semibold">{{ $admin->membership_code ?? __('messages.not_available') }}</div>
                                            </div>
                                            <div class="col-6">
                                                <span class="rs-label-md d-block mb-1">{{ __('messages.phone') }}</span>
                                                <div class="fw-semibold">{{ $admin->phone ?? __('messages.not_available') }}</div>
                                            </div>
                                            <div class="col-12">
                                                <span class="rs-label-md d-block mb-2">{{ __('messages.groups') }}</span>
                                                @if($admin->groups->isNotEmpty())
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($admin->groups as $group)
                                                            <span class="badge" style="background: var(--color-success-container); color: var(--color-on-success-container);">
                                                                {{ $group->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted">{{ __('messages.no_groups') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                </x-card>
            @empty
                <x-card body-class="py-5">
                    <x-empty-state icon="fa-user-shield">{{ __('messages.no_admin_users_found') }}</x-empty-state>
                </x-card>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($admins->hasPages())
            <x-pagination :paginator="$admins" class="mt-4" />
        @endif
    </div>

    <x-image-viewer />
@endsection
