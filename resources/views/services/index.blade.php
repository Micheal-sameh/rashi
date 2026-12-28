@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-church" :title="__('messages.services')" :subtitle="__('messages.services_from_sso')" />

        <div class="card border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('messages.name') }}</th>
                            <th>{{ __('messages.abbreviation') }}</th>
                            <th class="text-center">{{ __('messages.servants') }}</th>
                            <th class="text-center">{{ __('messages.students') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                            <tr data-href="{{ route('services.show', $service) }}">
                                <td><a href="{{ route('services.show', $service) }}" class="fw-semibold">{{ $service->name }}</a></td>
                                <td>{{ $service->abbreviation }}</td>
                                <td class="text-center">{{ number_format($service->servants_count) }}</td>
                                <td class="text-center">{{ number_format($service->students_count) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">{{ __('messages.no_services') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="d-flex justify-content-center pt-3">
            @include('partials.pagination', ['paginator' => $services])
        </div>
    </div>
@endsection
