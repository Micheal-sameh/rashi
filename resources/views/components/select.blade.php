{{-- The dashboard dropdown, styled by public/css/select.css. Pass the <option>s as the slot. --}}
<select {{ $attributes->class('form-select') }}>
    {{ $slot }}
</select>
