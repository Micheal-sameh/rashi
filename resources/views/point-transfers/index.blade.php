@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-exchange-alt" :title="__('messages.point_transfers')">
            <x-slot:actions>
                <a href="{{ route('point-transfers.create') }}" class="btn btn-primary shadow-sm">
                    <i class="fa fa-plus me-1"></i>{{ __('messages.new_transfer') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Search Filter Form -->
        <x-card class="mb-4">
            <form method="GET" action="{{ route('point-transfers.index') }}" class="row g-3">
                <x-form-field col="col-md-3" for="search" :label="__('messages.search')">
                    <input type="text" name="search" id="search" class="form-control"
                        placeholder="{{ __('messages.search_by_name_or_code') }}"
                        value="{{ request('search') }}">
                </x-form-field>

                <x-form-field col="col-md-2" for="family_code" :label="__('messages.family_code')">
                    <input type="text" name="family_code" id="family_code" class="form-control"
                        placeholder="E1C1F001"
                        value="{{ request('family_code') }}">
                </x-form-field>

                <x-form-field col="col-md-2" for="date_from" :label="__('messages.from_date')">
                    <input type="date" name="date_from" id="date_from" class="form-control"
                        value="{{ request('date_from') }}">
                </x-form-field>

                <x-form-field col="col-md-2" for="date_to" :label="__('messages.to_date')">
                    <input type="date" name="date_to" id="date_to" class="form-control"
                        value="{{ request('date_to') }}">
                </x-form-field>

                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fa fa-search me-1"></i>{{ __('messages.search') }}
                    </button>
                    <a href="{{ route('point-transfers.index') }}" class="btn btn-secondary">
                        <i class="fa fa-redo me-1"></i>{{ __('messages.reset') }}
                    </a>
                </div>
            </form>
        </x-card>

        <!-- Desktop Table View -->
        <div class="d-none d-md-block">
            <x-responsive-table class="rounded-4 shadow-soft">
                <x-slot:head>
                    <th>{{ __('messages.id') }}</th>
                    <th>{{ __('messages.date') }}</th>
                    <th>{{ __('messages.sender') }}</th>
                    <th>{{ __('messages.receiver') }}</th>
                    <th>{{ __('messages.points') }}</th>
                    <th>{{ __('messages.family_code') }}</th>
                    <th>{{ __('messages.reason') }}</th>
                    <th>{{ __('messages.created_by') }}</th>
                </x-slot>

                @forelse($transfers as $transfer)
                    <tr data-href="{{ route('point-transfers.show', $transfer->id) }}" tabindex="0">
                        <td>{{ $transfer->id }}</td>
                        <td><bdi dir="ltr">{{ $transfer->created_at->format('Y-m-d H:i') }}</bdi></td>
                        <td>
                            <div class="fw-semibold">{{ $transfer->sender->name }}</div>
                            <small class="text-muted">{{ $transfer->sender->membership_code }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $transfer->receiver->name }}</div>
                            <small class="text-muted">{{ $transfer->receiver->membership_code }}</small>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success">{{ $transfer->points }}</span>
                        </td>
                        <td><span class="badge bg-info-subtle text-info">{{ $transfer->family_code }}</span></td>
                        <td>{{ Str::limit($transfer->reason, 30) }}</td>
                        <td>{{ $transfer->creator->name }}</td>
                    </tr>
                @empty
                    <x-empty-row colspan="8" class="py-5">
                        <x-empty-state icon="fa-inbox">{{ __('messages.no_transfers_found') }}</x-empty-state>
                    </x-empty-row>
                @endforelse
            </x-responsive-table>
        </div>

        <!-- Mobile Card View -->
        <div class="d-md-none">
            @forelse($transfers as $transfer)
                <x-card class="mb-3" data-href="{{ route('point-transfers.show', $transfer->id) }}" tabindex="0">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title mb-0">#{{ $transfer->id }}</h6>
                        <span class="badge bg-success-subtle text-success">{{ $transfer->points }} {{ __('messages.points') }}</span>
                    </div>
                    <div class="mb-2">
                        <strong>{{ __('messages.sender') }}:</strong> {{ $transfer->sender->name }}<br>
                        <small class="text-muted">{{ $transfer->sender->membership_code }}</small>
                    </div>
                    <div class="mb-2">
                        <strong>{{ __('messages.receiver') }}:</strong> {{ $transfer->receiver->name }}<br>
                        <small class="text-muted">{{ $transfer->receiver->membership_code }}</small>
                    </div>
                    <div class="mb-2">
                        <strong>{{ __('messages.family_code') }}:</strong>
                        <span class="badge bg-info-subtle text-info">{{ $transfer->family_code }}</span>
                    </div>
                    <div class="mb-2">
                        <strong>{{ __('messages.reason') }}:</strong> {{ $transfer->reason }}
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">
                            {{ __('messages.created_by') }}: {{ $transfer->creator->name }} |
                            <bdi dir="ltr">{{ $transfer->created_at->format('Y-m-d H:i') }}</bdi>
                        </small>
                    </div>
                </x-card>
            @empty
                <x-empty-state icon="fa-inbox" class="py-5">{{ __('messages.no_transfers_found') }}</x-empty-state>
            @endforelse
        </div>

        <!-- Pagination -->
        <x-pagination :paginator="$transfers" class="mt-4" />
    </div>
@endsection
