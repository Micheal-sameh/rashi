@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <!-- Header Section -->
        <x-page-header icon="fa-share-alt" :title="__('messages.social_media')" :subtitle="__('messages.manage_social_media_links')" />

        @if ($socialMedia->isEmpty())
            <!-- Empty State -->
            <x-empty-state icon="fa-share-alt" :title="__('messages.no_social_media_found')" class="py-5">
                    {{ __('messages.no_social_media_configured') }}
                </x-empty-state>
        @else
            <!-- Social Media Table -->
            <x-card plain body-class="p-0">
                <x-responsive-table head-class="bg-light">
                    <x-slot:head>
                        <th class="ps-4 py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.id') }}</th>
                        <th class="py-3 rs-label-md">{{ __('messages.name') }}</th>
                        <th class="py-3 rs-label-md">{{ __('messages.icon') }}</th>
                        <th class="py-3 rs-label-md d-none d-md-table-cell">{{ __('messages.link') }}</th>
                        <th class="pe-4 py-3 rs-label-md text-end">{{ __('messages.actions') }}</th>
                    </x-slot>

                    @foreach ($socialMedia as $social)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 py-3 d-none d-md-table-cell">{{ $social->id }}</td>
                            <td class="py-3">
                                <span class="rs-title-lg">{{ $social->name }}</span>
                            </td>
                            <td class="py-3">
                                <i class="fa {{ $social->icon }} fa-2x text-gradient"></i>
                            </td>
                            <td class="py-3 d-none d-md-table-cell">
                                <a href="{{ $social->link }}" target="_blank" class="text-decoration-none">
                                    {{ Str::limit($social->link, 50) }}
                                </a>
                            </td>
                            <td class="pe-4 py-3 text-end">
                                <a href="{{ route('social-media.edit', $social->id) }}"
                                   class="btn btn-sm btn-primary">
                                    <i class="fa fa-edit me-1"></i>
                                    {{ __('messages.edit') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-responsive-table>
            </x-card>
        @endif
    </div>
@endsection
