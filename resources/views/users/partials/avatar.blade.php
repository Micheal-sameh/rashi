<button type="button" class="user-avatar" data-image="{{ $user->getFirstMediaUrl('profile_images') }}"
    data-name="{{ $user->name }}" aria-label="{{ __('messages.view') }}: {{ $user->name }}">
    <img src="{{ $user->getFirstMediaUrl('profile_images') }}" alt="" width="{{ $size }}" height="{{ $size }}"
        class="rounded-circle zoomable-image" loading="lazy">
</button>
