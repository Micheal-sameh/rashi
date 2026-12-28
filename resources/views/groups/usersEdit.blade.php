@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">

        <x-page-header icon="fa-users" :title="__('messages.update_users_for_group') . ' : ' . $group->name">
            <x-slot:actions>
                <x-back-button :href="route('groups.index')" />
            </x-slot>
        </x-page-header>

        <!-- Form Card -->
        <x-card plain class="border-0">
            <form action="{{ route('groups.updateUsers', $group->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- Search Bar -->
                <x-form-field col="mb-3" for="search" :label="__('messages.search_users')">
                    <input type="text" id="search" class="form-control form-control-lg"
                        placeholder="{{ __('messages.search_for_user') }}" onkeyup="searchUsers()">
                </x-form-field>

                <!-- Users Grid -->
                <x-form-field col="mb-3" :label="__('messages.select_users')">
                    <div id="usersList" class="d-flex flex-wrap gap-2 border rounded-3 p-3"
                        style="max-height: 400px; overflow-y: auto;">
                        @forelse ($users as $user)
                            <div class="user-card p-2 border rounded-2 d-flex align-items-center w-100 w-md-auto">
                                <input class="form-check-input me-2" type="checkbox" name="users[]"
                                    value="{{ $user->id }}" id="user_{{ $user->id }}"
                                    {{ $group->users->contains($user->id) ? 'checked' : '' }}>
                                <label class="form-check-label mb-0" for="user_{{ $user->id }}">
                                    {{ $user->name }}
                                </label>
                            </div>
                        @empty
                            <x-empty-state class="w-100">{{ __('messages.no_users_found') }}</x-empty-state>
                        @endforelse
                    </div>
                </x-form-field>

                <button type="submit" class="btn btn-primary w-100 mt-2">
                    <i class="fa fa-save me-1"></i> {{ __('messages.update') }}
                </button>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <x-page-script name="groups-usersedit" />
@endpush

@push('styles')
    <x-page-style name="groups-usersedit" />
@endpush
