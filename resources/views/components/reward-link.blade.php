{{-- A reward's name; clicking it shows its picture and points. --}}
@props(['reward'])
@if ($reward)
    <x-detail-link :name="$reward->name" :image="$reward->getFirstMediaUrl('rewards_images')" :fields="[
        [__('messages.name'), $reward->name],
        [__('messages.points'), $reward->points],
    ]" />
@endif
