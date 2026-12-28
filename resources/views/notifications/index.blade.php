@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">

        {{-- Header --}}
        <x-page-header icon="fa-bell" :title="__('messages.notifications')">
            <x-slot:actions>
                <a href="{{ route('notifications.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> {{ __('messages.send_notification') }}
                </a>
            </x-slot>
        </x-page-header>

        {{-- Filters --}}
        <x-card plain class="mb-3">
            <form class="row g-3" method="GET" action="{{ route('notifications.index') }}">
                <x-form-field col="col-md-6" label-class="form-label rs-label-md" :label="__('messages.search_message_or_type')">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                        placeholder="{{ __('messages.search_message_or_type') }}">
                </x-form-field>
                <x-form-field col="col-md-3" label-class="form-label rs-label-md" :label="__('messages.type')">
                    <x-select name="type">
                        <option value="">{{ __('messages.all_types') }}</option>
                        <option value="success" @selected(request('type') == 'success')>{{ __('messages.success') }}</option>
                        <option value="warning" @selected(request('type') == 'warning')>{{ __('messages.warning') }}</option>
                        <option value="error" @selected(request('type') == 'error')>{{ __('messages.error') }}</option>
                        <option value="info" @selected(request('type') == 'info')>{{ __('messages.info') }}</option>
                    </x-select>
                </x-form-field>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> {{ __('messages.filter') }}
                    </button>
                </div>
            </form>
        </x-card>

        {{-- Table --}}
        <x-card plain :body="false">
            <div class="card-body p-0">
                <x-responsive-table head-class="text-center">
                    <x-slot:head>
                        <th class="d-none d-md-table-cell" style="width: 60px;">{{ __('messages.id') }}</th>
                        <th>{{ __('messages.message') }}</th>
                        <th>{{ __('messages.type') }}</th>
                        <th>{{ __('messages.created_at') }}</th>
                    </x-slot>

                    @forelse($notifications as $notification)
                        <tr class="text-center">
                            <td class="fw-semibold d-none d-md-table-cell">{{ $notification->id }}</td>
                            <td class="text-start">
                                <span class="d-block text-truncate" style="max-width: 400px;">
                                    {{ $notification->message }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $badgeColors = [
                                        'success' => 'success',
                                        'warning' => 'warning',
                                        'error' => 'danger',
                                        'info' => 'info',
                                    ];
                                @endphp
                                <span
                                    class="badge bg-{{ $badgeColors[$notification->type] ?? 'secondary' }} text-uppercase">
                                    {{ Lang::has('messages.'.$notification->type) ? __('messages.'.$notification->type) : str_replace('_', ' ', $notification->type) }}
                                </span>
                            </td>
                            <td><bdi dir="ltr">{{ $notification->created_at->format('Y-m-d') }}</bdi> <bdi dir="ltr">{{ $notification->created_at->format('H:i') }}</bdi></td>
                        </tr>
                    @empty
                        <x-empty-row colspan="4" class="py-5">
                            <x-empty-state icon="fa-inbox">{{ __('messages.no_notifications_found') }}</x-empty-state>
                        </x-empty-row>
                    @endforelse
                </x-responsive-table>
            </div>

            <x-pagination :paginator="$notifications" class="pt-2" />
        </x-card>
    </div>
@endsection
