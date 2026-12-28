@extends('layouts.sideBar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/users.css') }}?v={{ filemtime(public_path('css/users.css')) }}">
@endpush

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

        <p class="fw-semibold text-muted">{{ __('messages.total_admins') }}: {{ number_format($admins->total()) }}</p>

        <div class="members-grid">
            @forelse ($admins as $user)
                @include('users._member-card')
            @empty
                <x-empty-state icon="fa-user-shield" class="members-empty">{{ __('messages.no_admin_users_found') }}</x-empty-state>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($admins->hasPages())
            <x-pagination :paginator="$admins" class="mt-4" />
        @endif
    </div>

    <x-image-viewer />
@endsection
