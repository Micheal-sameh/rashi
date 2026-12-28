{{-- Pop-up messages in the corner. Put <x-toast /> once on a page, then call showToast(message, 'success'|'danger'|'warning'). --}}
@once
    <div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-4" style="z-index: 1080;"></div>
    <x-page-script name="toast" :data="[
        'success' => __('messages.success'),
        'error' => __('messages.error'),
        'warning' => __('messages.warning'),
        'close' => __('messages.close'),
    ]" />
@endonce
