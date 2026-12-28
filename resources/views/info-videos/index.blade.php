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
            <x-empty-state icon="fa-video" :title="__('messages.no_info_videos_found')" class="py-5">
                    {{ __('messages.start_creating_info_videos') }}
                    <x-slot:action>
                        <a href="{{ route('info-videos.create') }}" class="btn btn-primary">{{ __('messages.create_first_info_video') }}</a>
                    </x-slot>
                </x-empty-state>
        @else
            <!-- Info Videos Table -->
            <x-card plain body-class="p-0">
                <x-responsive-table head-class="bg-light" body-id="sortable-videos">
                    <x-slot:head>
                        <th class="ps-4 py-3 rs-label-md" style="width: 50px;">
                            <i class="fa fa-grip-vertical"></i>
                        </th>
                        <th class="py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.rank') }}</th>
                        <th class="py-3 rs-label-md">{{ __('messages.name') }}</th>
                        <th class="py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.link') }}</th>
                        <th class="py-3 rs-label-md">{{ __('messages.status') }}</th>
                        <th class="pe-4 py-3 rs-label-md text-end">{{ __('messages.actions') }}</th>
                    </x-slot>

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
                </x-responsive-table>
            </x-card>
        @endif
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js" integrity="sha384-eeLEhtwdMwD3X9y+8P3Cn7Idl/M+w8H4uZqkgD/2eJVkWIN1yKzEj6XegJ9dL3q0" crossorigin="anonymous"></script>
    <x-page-script name="info-videos-index" :data="[
        'infoVideosUpdateRankUrl' => route('info-videos.update-rank'),
        'csrfToken' => csrf_token(),
        'errorOccurred' => __('messages.error_occurred'),
    ]" />
    @endpush
@endsection
