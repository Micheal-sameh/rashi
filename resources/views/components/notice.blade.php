{{-- The blue "nothing to show" banner. --}}
<div {{ $attributes->class('alert alert-info') }}>
    <i class="fas fa-info-circle me-2" aria-hidden="true"></i> {{ $slot }}
</div>
