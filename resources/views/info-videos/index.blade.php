@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <!-- Header Section -->
        <x-page-header icon="fa-video" :title="__('messages.info_videos')" :subtitle="__('messages.manage_info_videos')">
            <x-slot:actions>
                <a href="{{ route('info-videos.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus-circle me-1"></i>
                    {{ __('messages.create_info_video') }}
                </a>
            </x-slot>
        </x-page-header>

        @if ($infoVideos->isEmpty())
            <!-- Empty State -->
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fa fa-video fa-4x text-muted opacity-25 mb-3"></i>
                </div>
                <h3 class="text-muted mb-3">{{ __('messages.no_info_videos_found') }}</h3>
                <p class="text-muted mb-4">{{ __('messages.start_creating_info_videos') }}</p>
                <a href="{{ route('info-videos.create') }}" class="btn btn-primary">
                    {{ __('messages.create_first_info_video') }}
                </a>
            </div>
        @else
            <!-- Info Videos Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 py-3 rs-label-md" style="width: 50px;">
                                        <i class="fa fa-grip-vertical"></i>
                                    </th>
                                    <th class="py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.rank') }}</th>
                                    <th class="py-3 rs-label-md">{{ __('messages.name') }}</th>
                                    <th class="py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.link') }}</th>
                                    <th class="py-3 rs-label-md">{{ __('messages.status') }}</th>
                                    <th class="pe-4 py-3 rs-label-md text-end">{{ __('messages.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody id="sortable-videos">
                                @foreach ($infoVideos as $video)
                                    <tr class="border-bottom border-light sortable-item" data-id="{{ $video->id }}" style="cursor: move;">
                                        <td class="ps-4 py-3">
                                            <i class="fa fa-grip-vertical text-muted"></i>
                                        </td>
                                        <td class="py-3 d-none d-md-table-cell">
                                            <span class="badge bg-light text-dark border px-3 py-2">{{ $video->rank }}</span>
                                        </td>
                                        <td class="py-3">
                                            <span class="rs-title-lg">{{ $video->name }}</span>
                                        </td>
                                        <td class="py-3 d-none d-md-table-cell">
                                            <a href="{{ $video->link }}" target="_blank" class="text-decoration-none">
                                                {{ Str::limit($video->link, 40) }}
                                            </a>
                                        </td>
                                        <td class="py-3">
                                            @if($video->appear == 1)
                                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                                                    <i class="fa fa-eye me-1"></i>
                                                    {{ __('messages.visible') }}
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-pill">
                                                    <i class="fa fa-eye-slash me-1"></i>
                                                    {{ __('messages.hidden') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="pe-4 py-3 text-end">
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('info-videos.edit', $video->id) }}"
                                                   class="btn btn-sm btn-primary" aria-label="{{ __('messages.edit') }}">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                <form method="POST" action="{{ route('info-videos.destroy', $video->id) }}"
                                                      style="display: inline-block;"
                                                      onsubmit="return confirm('{{ __('messages.confirm_delete_message') }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" aria-label="{{ __('messages.delete') }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js" integrity="sha384-eeLEhtwdMwD3X9y+8P3Cn7Idl/M+w8H4uZqkgD/2eJVkWIN1yKzEj6XegJ9dL3q0" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tbody = document.getElementById('sortable-videos');
            if (tbody) {
                const sortable = new Sortable(tbody, {
                    animation: 150,
                    handle: '.sortable-item',
                    onEnd: function(evt) {
                        updateRanks();
                    }
                });

                function updateRanks() {
                    const ranks = {};
                    document.querySelectorAll('.sortable-item').forEach((row, index) => {
                        ranks[row.dataset.id] = index;
                    });

                    // Block further dragging until this order is saved.
                    sortable.option('disabled', true);
                    tbody.style.opacity = '0.5';
                    fetch('{{ route('info-videos.update-rank') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ranks: ranks })
                    })
                    .then(response => response.json().then(data => {
                        if (!response.ok || !data.success) throw new Error(data.message);
                    }))
                    .catch(error => {
                        console.error('Error updating ranks:', error);
                        alert(error.message || @json(__('messages.error_occurred')));
                    })
                    .finally(() => {
                        sortable.option('disabled', false);
                        tbody.style.opacity = '';
                    });
                }
            }
        });
    </script>
    @endpush
@endsection
