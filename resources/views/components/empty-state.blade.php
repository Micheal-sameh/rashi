{{--
    "Nothing here": optional icon and title over a short message, with an optional button below.
    <x-empty-state icon="fa-gift" :title="__('messages.x')" class="py-5">
        Message <x-slot:action><a class="btn btn-primary">...</a></x-slot>
    </x-empty-state>
--}}
@props(['icon' => null, 'title' => null, 'textClass' => ''])
<div {{ $attributes->class('text-center text-muted') }}>
    @if ($icon)
        <i class="fas {{ $icon }} fa-3x mb-3 opacity-50" aria-hidden="true"></i>
    @endif
    @if ($title)
        <h4>{{ $title }}</h4>
    @endif
    <p @class(['mb-0', $textClass])>{{ $slot }}</p>
    @isset($action)
        <div class="mt-3">{{ $action }}</div>
    @endisset
</div>
