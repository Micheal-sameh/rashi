{{-- The "Back" button of a page header. A slot replaces the usual label. --}}
@props(['href'])
<a href="{{ $href }}" {{ $attributes->class('btn btn-secondary') }}><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ $slot->isEmpty() ? __('messages.back') : $slot }}</a>
