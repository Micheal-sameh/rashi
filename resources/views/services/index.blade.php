@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-church" :title="__('messages.services')" :subtitle="__('messages.services_from_sso')" />

        <x-card plain class="border-0" :body="false">
            <x-responsive-table>
                <x-slot:head>
                    <th>{{ __('messages.name') }}</th>
                    <th>{{ __('messages.abbreviation') }}</th>
                    <th class="text-center">{{ __('messages.servants') }}</th>
                    <th class="text-center">{{ __('messages.students') }}</th>
                </x-slot>

                @forelse ($services as $service)
                    <tr data-href="{{ route('services.show', $service) }}">
                        <td><a href="{{ route('services.show', $service) }}" class="fw-semibold">{{ $service->name }}</a></td>
                        <td>{{ $service->abbreviation }}</td>
                        <td class="text-center">{{ number_format($service->servants_count) }}</td>
                        <td class="text-center">{{ number_format($service->students_count) }}</td>
                    </tr>
                @empty
                    <x-empty-row colspan="4" class="py-4">{{ __('messages.no_services') }}</x-empty-row>
                @endforelse
            </x-responsive-table>
        </x-card>
        <x-pagination :paginator="$services" class="pt-3" />
    </div>
@endsection
