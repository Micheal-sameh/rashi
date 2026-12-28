@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    <x-page-header icon="fa-bell" :title="__('messages.send_notification')">
        <x-slot:actions>
            <x-back-button :href="route('notifications.index')" />
        </x-slot>
    </x-page-header>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <x-card plain>
                <form action="{{ route('notifications.store') }}" method="POST">
                    @csrf

                    <x-form-field col="mb-4" label-class="form-label rs-label-md d-block" :label="__('messages.send_to')">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="target_type" id="user" value="user" {{ old('target_type', 'user') === 'user' ? 'checked' : '' }}>
                            <label class="form-check-label" for="user">
                                {{ __('messages.individual_user') }}
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="target_type" id="group" value="group" {{ old('target_type') === 'group' ? 'checked' : '' }}>
                            <label class="form-check-label" for="group">
                                {{ __('messages.group') }}
                            </label>
                        </div>
                        @if ($services->isNotEmpty())
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="target_type" id="service" value="service" {{ old('target_type') === 'service' ? 'checked' : '' }}>
                                <label class="form-check-label" for="service">
                                    {{ __('messages.service') }}
                                </label>
                            </div>
                        @endif
                    </x-form-field>

                    <x-form-field col="mb-4" id="user-select" for="user_id" label-class="form-label rs-label-md" :label="__('messages.select_user')">
                        <x-select name="user_id">
                            <option value="">{{ __('messages.choose_a_user') }}</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" >{{ $user->name }}</option>
                            @endforeach
                        </x-select>
                    </x-form-field>

                    <div class="mb-4" id="group-select" style="display: none;">
                        <label for="group_id" class="form-label rs-label-md">{{ __('messages.select_group') }}</label>
                        <x-select name="group_id">
                            <option value="">{{ __('messages.choose_a_group') }}</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="mb-4" id="service-select" style="display: none;">
                        <label for="service_id" class="form-label rs-label-md">{{ __('messages.choose_a_service') }}</label>
                        <x-select name="service_id">
                            <option value="">{{ __('messages.choose_a_service') }}</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" {{ old('service_id') == $service->id ? 'selected' : '' }}>{{ $service->name }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <input type="hidden" name="target_type" id="target_type_hidden" value="user">

                    <x-form-field col="mb-4" for="message" label-class="form-label rs-label-md">
                        <x-slot:label>
                            {{ __('messages.message') }}:
                        </x-slot>

                        <textarea name="message" class="form-control" rows="4" placeholder="{{ __('messages.notification_message_placeholder') }}" required>{{ old('message') }}</textarea>
                    </x-form-field>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i> {{ __('messages.send_notification') }}
                    </button>
                </form>
            </x-card>
        </div>
    </div>
</div>

<x-page-script name="notifications-create" :data="[
        'oldTargetType' => old('target_type', 'user'),
    ]" />
@endsection
