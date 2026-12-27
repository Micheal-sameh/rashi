{{-- The dashboard dropdown, drawn by public/js/select.js. Pass the <option>s as the slot. --}}
<select {{ $attributes->class('form-select') }}>
    {{ $slot }}
</select>
