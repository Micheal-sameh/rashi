{{-- A user's name; clicking it shows their photo, membership code and phone. --}}
@props(['user', 'photo' => true])
@if ($user)
    <x-detail-link :name="$user->name" :image="$photo ? $user->getFirstMediaUrl('profile_images') : null" :fields="[
        [__('messages.name'), $user->name],
        [__('messages.membership_code'), $user->membership_code],
        [__('messages.phone'), $user->phone],
    ]" />
@endif
