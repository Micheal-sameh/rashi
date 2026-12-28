@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-church" :title="$service->name" :subtitle="__('messages.services_from_sso')">
            <x-slot:actions>
                <x-back-button :href="route('services.index')" />
            </x-slot>
        </x-page-header>

        <x-card plain class="border-0" :body="false">
            <x-responsive-table>
                <x-slot:head>
                    <th>{{ __('messages.name') }}</th>
                    <th>{{ __('messages.membership_code') }}</th>
                    <th>{{ __('messages.role_in_service') }}</th>
                </x-slot>

                @forelse ($members as $member)
                    <tr>
                        <td><a href="{{ route('users.show', $member->id) }}">{{ $member->name }}</a></td>
                        <td>{{ $member->membership_code }}</td>
                        <td>{{ __('messages.service_role_'.$member->pivot->role) }}</td>
                    </tr>
                @empty
                    <x-empty-row colspan="3" class="py-4">{{ __('messages.no_users_found') }}</x-empty-row>
                @endforelse
            </x-responsive-table>
        </x-card>
        <x-pagination :paginator="$members" class="pt-3" />
    </div>
@endsection
