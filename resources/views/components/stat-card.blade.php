{{-- One figure with its label and icon. The value is the slot. --}}
@props(['label', 'icon', 'tone' => 'primary'])
<div {{ $attributes->class(['rs-stat-card', 'tone-'.$tone]) }}>
    <div class="rs-stat-top">
        <span class="rs-label-md">{{ $label }}</span>
        <div class="rs-stat-icon"><i class="{{ $icon }}" aria-hidden="true"></i></div>
    </div>
    <div class="rs-stat-value">{{ $slot }}</div>
</div>
