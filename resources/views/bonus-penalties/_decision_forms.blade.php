@php
    $formClass = $mobile ? 'decision-form flex-fill' : 'decision-form d-inline';
    $btnSize = $mobile ? 'btn-sm w-100' : 'btn-sm';
@endphp
<form action="{{ route('bonus-penalties.approve', $bonusPenalty->id) }}" method="POST" class="{{ $formClass }}">
    @csrf
    <button type="submit" class="btn btn-success {{ $btnSize }}"
        data-confirm="{{ __('messages.confirm_approve_bp') }}"
        data-confirm-label="{{ __('messages.approve') }}"
        data-confirm-style="btn-success">
        <i class="fa fa-check me-1"></i>{{ __('messages.approve') }}
    </button>
</form>
<form action="{{ route('bonus-penalties.reject', $bonusPenalty->id) }}" method="POST" class="{{ $formClass }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger {{ $btnSize }}"
        onclick="return confirm('{{ __('messages.confirm_reject') }}')">
        <i class="fa fa-times me-1"></i>{{ __('messages.reject') }}
    </button>
</form>
