@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-church" :title="$service->name" :subtitle="__('messages.services_from_sso')">
            <x-slot:actions>
                <a href="{{ route('services.index') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left me-1"></i>{{ __('messages.back') }}
                </a>
            </x-slot>
        </x-page-header>

        <div class="card border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('messages.name') }}</th>
                            <th>{{ __('messages.membership_code') }}</th>
                            <th>{{ __('messages.role_in_service') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($members as $member)
                            <tr>
                                <td><a href="{{ route('users.show', $member->id) }}">{{ $member->name }}</a></td>
                                <td>{{ $member->membership_code }}</td>
                                <td>{{ __('messages.service_role_'.$member->pivot->role) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">{{ __('messages.no_users_found') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="d-flex justify-content-center pt-3">
            @include('partials.pagination', ['paginator' => $members])
        </div>
    </div>
@endsection
