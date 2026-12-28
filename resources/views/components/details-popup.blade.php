{{-- The popup behind <x-user-link> and <x-reward-link>. Put <x-details-popup /> once on a page that uses them. --}}
@once
    @push('scripts')
        <script src="{{ asset('js/details-popup.js') }}?v={{ filemtime(public_path('js/details-popup.js')) }}" defer></script>
    @endpush

    <x-modal id="detailsPopup" size="modal-md" content-class="rounded-4 shadow-sm" header-class="bg-primary text-white">
        <x-slot:title>
            {{ __('messages.details') }}
        </x-slot>
        <div class="modal-body" data-details-body></div>
    </x-modal>
@endonce
