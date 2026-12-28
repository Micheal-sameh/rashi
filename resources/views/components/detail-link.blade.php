{{-- A name that opens the details popup. Use <x-user-link> or <x-reward-link>, which choose the fields. --}}
@props(['name', 'fields', 'image' => null])
<button type="button" class="detail-link" data-name="{{ $name }}"
    data-image="{{ $image ?: asset('images/default.png') }}" data-details="{{ json_encode($fields) }}">
    <span class="text-gradient fw-semibold">{{ $name }}</span>
</button>
