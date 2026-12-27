@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-gift" :title="__('messages.rewards')" :subtitle="__('messages.manage_your_rewards_catalog')">
            <x-slot:actions>
                <a href="{{ route('rewards.create') }}"
                    class="btn btn-primary shadow-sm d-flex align-items-center gap-2">
                    <i class="fa fa-plus-circle"></i>
                    <span class="fw-semibold">{{ __('messages.create_reward') }}</span>
                </a>
            </x-slot>
        </x-page-header>

        @include('rewards.partials._stats')

        @if ($rewards->isEmpty())
            @include('rewards.partials._empty_state')
        @else
            {{-- Outside the table so it also filters the mobile cards. Current page only. --}}
            <div class="mb-3">
                <input type="search" id="searchInput" class="form-control"
                    placeholder="{{ __('messages.search_rewards') }}"
                    aria-label="{{ __('messages.search_rewards') }}">
            </div>

            @include('rewards.partials._table')

            @include('rewards.partials._cards')

            <!-- Pagination -->
            <div class="d-flex justify-content-center pt-2">
                @include('partials.pagination', ['paginator' => $rewards])
            </div>

        @endif
    </div>

    @include('rewards.partials._modals')

    @include('rewards.partials._styles')

    @include('rewards.partials._scripts')
@endsection
