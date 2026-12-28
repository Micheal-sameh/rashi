@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-history" :title="__('messages.audit_logs')" />

        @php
            $pageLogs = $auditLogs->getCollection();
            $createdCount = $pageLogs->where('action', 'created')->count();
            $updatedCount = $pageLogs->where('action', 'updated')->count();
            $deletedCount = $pageLogs->where('action', 'deleted')->count();
        @endphp

        {{-- KPI Stats --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <x-stat-card icon="fa fa-list" :label="__('messages.audit_logs')">{{ $auditLogs->total() }}</x-stat-card>
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card icon="fa fa-plus-circle" tone="success" :label="__('messages.created')">{{ $createdCount }}</x-stat-card>
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card icon="fa fa-edit" tone="warning" :label="__('messages.updated')">{{ $updatedCount }}</x-stat-card>
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card icon="fa fa-trash" tone="error" :label="__('messages.deleted')">{{ $deletedCount }}</x-stat-card>
            </div>
        </div>

        {{-- Search Filters --}}
        <x-card plain class="mb-4">
            <form action="{{ route('audit-logs.index') }}" method="GET">
                <div class="row g-3">
                    <x-form-field col="col-md-2" for="action" label-class="form-label rs-label-md" :label="__('messages.action')">
                        <x-select name="action" id="action">
                            <option value="">{{ __('messages.all') }}</option>
                            <option value="created" {{ request('action') == 'created' ? 'selected' : '' }}>
                                {{ __('messages.created') }}
                            </option>
                            <option value="updated" {{ request('action') == 'updated' ? 'selected' : '' }}>
                                {{ __('messages.updated') }}
                            </option>
                            <option value="deleted" {{ request('action') == 'deleted' ? 'selected' : '' }}>
                                {{ __('messages.deleted') }}
                            </option>
                        </x-select>
                    </x-form-field>
                    <x-form-field col="col-md-2" for="model_type" label-class="form-label rs-label-md" :label="__('messages.model_type')">
                        <x-select name="model_type" id="model_type">
                            <option value="">{{ __('messages.all') }}</option>
                            @foreach ($modelTypes as $modelType)
                                <option value="{{ $modelType }}"
                                    {{ request('model_type') == $modelType ? 'selected' : '' }}>
                                    {{ __('messages.' . $modelType) }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                    <x-form-field col="col-md-2" for="user_id" label-class="form-label rs-label-md" :label="__('messages.user')">
                        <x-select name="user_id" id="user_id">
                            <option value="">{{ __('messages.all') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}"
                                    {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                    <x-form-field col="col-md-2" for="date_from" label-class="form-label rs-label-md" :label="__('messages.date_from')">
                        <input type="date" name="date_from" id="date_from" class="form-control"
                            value="{{ request('date_from') }}">
                    </x-form-field>
                    <x-form-field col="col-md-2" for="date_to" label-class="form-label rs-label-md" :label="__('messages.date_to')">
                        <input type="date" name="date_to" id="date_to" class="form-control"
                            value="{{ request('date_to') }}">
                    </x-form-field>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search me-1"></i> {{ __('messages.search') }}
                        </button>
                        <a href="{{ route('audit-logs.index') }}" class="btn btn-secondary" aria-label="{{ __('messages.reset_filters') }}">
                            <i class="fa fa-redo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </x-card>

        {{-- Audit Logs Table --}}
        @if ($auditLogs->count())
            <x-card plain :body="false">
                <x-responsive-table class="card-body" table-class="table table-hover align-middle">
                    <x-slot:head>
                        <th>{{ __('messages.id') }}</th>
                        <th>{{ __('messages.action') }}</th>
                        <th>{{ __('messages.model') }}</th>
                        <th>{{ __('messages.user') }}</th>
                        <th>{{ __('messages.date_time') }}</th>
                        <th>{{ __('messages.ip_address') }}</th>
                    </x-slot>

                    @foreach ($auditLogs as $log)
                        <tr data-href="{{ route('audit-logs.show', $log->id) }}" tabindex="0">
                            <td>{{ $log->id }}</td>
                            <td>
                                @if ($log->action === 'created')
                                    <span class="badge" style="background: var(--color-success-container); color: var(--color-on-success-container);">
                                        <i class="fa fa-plus-circle"></i> {{ __('messages.created') }}
                                    </span>
                                @elseif ($log->action === 'updated')
                                    <span class="badge" style="background: var(--color-warning-container); color: var(--color-warning);">
                                        <i class="fa fa-edit"></i> {{ __('messages.updated') }}
                                    </span>
                                @elseif ($log->action === 'deleted')
                                    <span class="badge" style="background: var(--color-error-container); color: var(--color-on-error-container);">
                                        <i class="fa fa-trash"></i> {{ __('messages.deleted') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background: var(--color-secondary-container); color: var(--color-secondary);">{{ __('messages.' . $log->model_name) }}</span>
                                @if ($log->model_route)
                                    <a href="{{ $log->model_route }}" class="text-decoration-none" target="_blank">
                                        <small class="text-gradient">#{{ $log->model_id }}</small>
                                        <i class="fa fa-external-link-alt fa-xs"></i>
                                    </a>
                                @else
                                    <small class="text-muted">#{{ $log->model_id }}</small>
                                @endif
                            </td>
                            <td>{{ $log->user_name ?? __('messages.system_user') }}</td>
                            <td><bdi dir="ltr">{{ $log->created_at->format('Y-m-d H:i:s') }}</bdi></td>
                            <td>{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </x-responsive-table>

                @if ($auditLogs->hasPages())
                    <div class="card-footer d-flex justify-content-center">
                        {{ $auditLogs->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </x-card>
        @else
            <x-notice>{{ __('messages.no_audit_logs_found') }}</x-notice>
        @endif
    </div>
@endsection
