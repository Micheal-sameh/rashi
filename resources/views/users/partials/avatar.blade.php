<button type="button" class="user-avatar" data-preview="{{ $user->getFirstMediaUrl('profile_images') }}"
    data-preview-title="{{ $user->name }}" aria-label="{{ __('messages.view') }}: {{ $user->name }}">
    <img src="{{ $user->getFirstMediaUrl('profile_images') }}" alt="" width="{{ $size }}" height="{{ $size }}"
        class="rounded-circle zoomable-image" loading="lazy">
</button>
