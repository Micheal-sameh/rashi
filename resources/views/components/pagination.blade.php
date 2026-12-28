{{-- Centred page links. Set the spacing above with a class, e.g. class="pt-3". --}}
@props(['paginator'])
<div {{ $attributes->class('d-flex justify-content-center') }}>
    @include('partials.pagination', ['paginator' => $paginator])
</div>
