{{--
    One form field: wrapper, label, your control (the slot), validation message and help text.
    <x-form-field col="col-md-6" for="name" :label="__('messages.name')" error="name" required>
        <input id="name" name="name" class="form-control @error('name') is-invalid @enderror">
    </x-form-field>
      col          classes of the wrapper
      label        text, or an <x-slot:label> when it needs its own markup
      label-class  defaults to "form-label"
      error        field name whose message goes under the control
      required     adds the red star
      help         small text under the control
      icon, color  an icon before the label
--}}
@props(['label', 'col' => '', 'for' => null, 'labelClass' => 'form-label', 'error' => null, 'required' => false, 'help' => null, 'icon' => null, 'color' => 'primary'])
<div {{ $attributes->class($col) }}>
    <label class="{{ $labelClass }}" @if ($for) for="{{ $for }}" @endif>
        @if ($icon)
            <i class="fa {{ $icon }} me-1 text-{{ $color }}" aria-hidden="true"></i>
        @endif
        {{ $label }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    {{ $slot }}
    @if ($error)
        <x-form-error :for="$error" />
    @endif
    @if ($help)
        <small class="rs-label-md d-block mt-1" style="text-transform:none;">{{ $help }}</small>
    @endif
</div>
