@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    <x-page-header icon="fa-bell" :title="__('messages.send_notification')">
        <x-slot:actions>
            <a href="{{ route('notifications.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back') }}
            </a>
        </x-slot>
    </x-page-header>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('notifications.store') }}" method="POST">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label rs-label-md d-block">{{ __('messages.send_to') }}</label>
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
                        </div>

                        <div class="mb-4" id="user-select">
                            <label for="user_id" class="form-label rs-label-md">{{ __('messages.select_user') }}</label>
                            <select name="user_id" class="form-select">
                                <option value="">{{ __('messages.choose_a_user') }}</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" >{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4" id="group-select" style="display: none;">
                            <label for="group_id" class="form-label rs-label-md">{{ __('messages.select_group') }}</label>
                            <select name="group_id" class="form-select">
                                <option value="">{{ __('messages.choose_a_group') }}</option>
                                @foreach($groups as $group)
                                    <option value="{{ $group->id }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4" id="service-select" style="display: none;">
                            <label for="service_id" class="form-label rs-label-md">{{ __('messages.choose_a_service') }}</label>
                            <select name="service_id" class="form-select">
                                <option value="">{{ __('messages.choose_a_service') }}</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" {{ old('service_id') == $service->id ? 'selected' : '' }}>{{ $service->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <input type="hidden" name="target_type" id="target_type_hidden" value="user">

                        <div class="mb-4">
                            <label for="message" class="form-label rs-label-md">{{ __('messages.message') }}:</label>
                            <textarea name="message" class="form-control" rows="4" placeholder="{{ __('messages.notification_message_placeholder') }}" required>{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> {{ __('messages.send_notification') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const targetTypeHidden = document.getElementById('target_type_hidden');
    // The service choice is only on the page when there are services.
    const types = ['user', 'group', 'service'].filter(type => document.getElementById(type));

    function toggleSelect() {
        const chosen = types.find(type => document.getElementById(type).checked) || 'user';

        ['user', 'group', 'service'].forEach(type => {
            const box = document.getElementById(type + '-select');
            box.style.display = type === chosen ? 'block' : 'none';
            box.querySelector('select').toggleAttribute('required', type === chosen);
        });
        targetTypeHidden.value = chosen;
    }

    // Set initial state based on old input or default
    const oldTargetType = @json(old('target_type', 'user'));
    document.getElementById(types.includes(oldTargetType) ? oldTargetType : 'user').checked = true;
    toggleSelect();

    types.forEach(type => document.getElementById(type).addEventListener('change', toggleSelect));
});
</script>
@endsection
