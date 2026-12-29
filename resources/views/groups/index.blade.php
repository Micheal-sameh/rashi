@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">

        <x-page-header icon="fa-layer-group" :title="__('messages.groups')" :subtitle="__('messages.total_groups') . ': ' . number_format($totalGroups)">
            <x-slot:actions>
                <a href="{{ route('groups.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus-circle me-1"></i> {{ __('messages.create_groups') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Total Groups KPI -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <x-stat-card icon="fas fa-layer-group" :label="__('messages.total_groups')">{{ number_format($totalGroups) }}</x-stat-card>
            </div>
        </div>

        <!-- Groups Table Card -->
        <x-card plain class="border-0" :body="false">
            <x-responsive-table>
                <x-slot:head>
                    <th>#</th>
                    <th>{{ __('messages.name') }}</th>
                    <th>{{ __('messages.abbreviation') }}</th>
                    <th class="text-center">{{ __('messages.actions') }}</th>
                </x-slot>

                @forelse($groups as $index => $group)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <span class="group-name-clickable rs-body-lg fw-semibold text-gradient"
                                data-id="{{ $group->id }}" data-name="{{ $group->name }}"
                                data-abbreviation="{{ $group->abbreviation }}">
                                {{ $group->name }}
                            </span>
                        </td>
                        <td>
                            @if ($group->abbreviation)
                                <span class="badge bg-primary-subtle text-primary">{{ $group->abbreviation }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('groups.usersedit', $group->id) }}"
                                class="btn btn-sm btn-secondary">
                                <i class="fa fa-users me-1"></i> {{ __('messages.edit_group_users') }}
                            </a>
                            <a href="{{ route('groups.edit', $group->id) }}"
                                class="btn btn-sm btn-secondary" aria-label="{{ __('messages.edit') }}">
                                <i class="fa fa-edit me-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <x-empty-row colspan="4" class="py-4">{{ __('messages.no_groups') }}</x-empty-row>
                @endforelse
            </x-responsive-table>
        </x-card>
        <x-pagination :paginator="$groups" class="pt-3" />
    </div>

    <!-- Modal for Editing Group Name -->
    <x-modal id="editGroupModal" content-class="rounded-4 shadow" header-class="bg-primary text-white">
        <x-slot:title>
            {{ __('messages.edit_name') }}
        </x-slot>
        <form id="editGroupForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <x-form-field col="mb-3" for="group_name" :label="__('messages.name')">
                    <input type="text" class="form-control form-control-lg" id="group_name" name="name"
                        required>
                </x-form-field>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('messages.save') }}</button>
            </div>
        </form>
    </x-modal>
@endsection

@push('scripts')
    <x-page-script name="groups-index" />
@endpush
