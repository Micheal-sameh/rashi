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
        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-3" method="GET" action="{{ route('notifications.index') }}">
                    <div class="col-md-6">
                        <label class="form-label rs-label-md">{{ __('messages.search_message_or_type') }}</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                            placeholder="{{ __('messages.search_message_or_type') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label rs-label-md">{{ __('messages.type') }}</label>
                        <select name="type" class="form-select">
                            <option value="">{{ __('messages.all_types') }}</option>
                            <option value="success" @selected(request('type') == 'success')>{{ __('messages.success') }}</option>
                            <option value="warning" @selected(request('type') == 'warning')>{{ __('messages.warning') }}</option>
                            <option value="error" @selected(request('type') == 'error')>{{ __('messages.error') }}</option>
                            <option value="info" @selected(request('type') == 'info')>{{ __('messages.info') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> {{ __('messages.filter') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Table --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="text-center">
                            <tr>
                                <th class="d-none d-md-table-cell" style="width: 60px;">{{ __('messages.id') }}</th>
                                <th>{{ __('messages.message') }}</th>
                                <th>{{ __('messages.type') }}</th>
                                <th>{{ __('messages.created_at') }}</th>
                            </tr>
                        </thead>
                        <tbody>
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
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        {{ __('messages.no_notifications_found') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-center pt-2">
                @include('partials.pagination', ['paginator' => $notifications])
            </div>

        </div>
    </div>
@endsection
