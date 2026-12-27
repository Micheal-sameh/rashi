{{-- Receive / cancel buttons for an open order (desktop table cell and mobile card). --}}
<!-- Receive Form -->
<form action="{{ route('orders.received', $order->id) }}" method="POST"
    class="d-inline receive-order-form">
    @csrf
    @method('PUT')
    <button type="submit" class="btn btn-success btn-sm"
        data-confirm="{{ __('messages.confirm_receive_order') }}"
        data-confirm-label="{{ __('messages.received') }}"
        data-confirm-style="btn-success">
        <i class="fa fa-check me-1"></i>{{ __('messages.received') }}
    </button>
</form>

<!-- Cancel Button -->
<button type="button" class="btn btn-danger btn-sm cancel-order"
    data-id="{{ $order->id }}" data-url="{{ route('orders.cancel', $order->id) }}">
    <i class="fa fa-times me-1"></i>{{ __('messages.cancel') }}
</button>
