@props(['icon', 'color' => 'primary', 'label', 'help' => null, 'required' => false, 'col' => 'col-md-6'])
<div class="{{ $col }}">
    <div class="form-group">
        <label class="form-label mb-2">
            <i class="fa {{ $icon }} me-1 text-{{ $color }}"></i>
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
        {{ $slot }}
        @if ($help)
            <small class="rs-label-md d-block mt-1" style="text-transform:none;">{{ $help }}</small>
        @endif
    </div>
</div>
