@php
    $badgeSize = $size === 60 ? 24 : 20;
    $eyeClass = $size === 60 ? 'fa-xs' : 'fa-2xs';
@endphp
@if ($reward->hasMedia('rewards_images'))
    <img src="{{ $reward->getFirstMediaUrl('rewards_images') }}" alt="{{ $reward->name }}"
        class="rounded-3 shadow-sm" width="{{ $size }}" height="{{ $size }}"
        style="object-fit: cover; cursor: pointer;" onclick="openImageModal({{ $reward->id }})">
    <div class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle p-1"
        style="width: {{ $badgeSize }}px; height: {{ $badgeSize }}px;">
        <i class="fa fa-eye {{ $eyeClass }}"></i>
    </div>
@else
    <div class="bg-gradient-primary rounded-3 d-flex align-items-center justify-content-center text-white"
        style="width: {{ $size }}px; height: {{ $size }}px;">
        <i class="fa fa-gift fa-lg"></i>
    </div>
@endif
