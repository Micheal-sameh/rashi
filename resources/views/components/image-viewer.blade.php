{{--
    Full-size picture popup. Put <x-image-viewer /> once on a page, then open it from any button:
    <button type="button" class="image-trigger" data-preview="{{ $url }}" data-preview-title="{{ $name }}">
--}}
@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/image-viewer.css') }}?v={{ filemtime(public_path('css/image-viewer.css')) }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/image-viewer.js') }}?v={{ filemtime(public_path('js/image-viewer.js')) }}" defer></script>
    @endpush

    <dialog id="imageViewer" class="image-viewer" aria-label="{{ __('messages.image') }}">
        <form method="dialog" data-allow-multi-submit>
            <button type="submit" class="image-viewer-close" aria-label="{{ __('messages.close') }}">&times;</button>
        </form>
        <img src="" alt="">
    </dialog>
@endonce
