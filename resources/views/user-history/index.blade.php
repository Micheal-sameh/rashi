@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-history" :title="__('messages.user_history')" />

        <!-- Search Form -->
        <x-card class="border-0 mb-4">
            @include('partials.member-search-form', ['action' => route('user-history.index')])
        </x-card>

        @if($search && $user)
            <!-- User Info Card -->
            <x-card class="border-0 mb-4" :body="false">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        @if ($user->getFirstMediaUrl('profile_images'))
                            <img src="{{ $user->getFirstMediaUrl('profile_images') }}"
                                 alt="{{ $user->name }}"
                                 class="rounded-circle me-3"
                                 style="width: 50px; height: 50px; object-fit: cover; border: 2px solid var(--color-outline-variant);">
                        @else
                            <span class="rounded-circle me-3 d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width: 50px; height: 50px; background: var(--color-primary); color: #fff; border: 2px solid var(--color-outline-variant);"
                                  aria-hidden="true">{{ strtoupper(mb_substr($user->name ?: $user->membership_code, 0, 1)) }}</span>
                        @endif
                        <div>
                            <h5 class="rs-title-lg mb-0">{{ $user->name }}</h5>
                            <small class="text-muted">{{ $user->membership_code }}</small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <x-stat-card icon="fas fa-coins" :label="__('messages.current_points')">{{ $user->points }}</x-stat-card>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <x-stat-card icon="fas fa-arrow-up" tone="success" :label="__('messages.total_credit')">+{{ $totalCredit }}</x-stat-card>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <x-stat-card icon="fas fa-arrow-down" tone="error" :label="__('messages.total_debit')">-{{ $totalDebit }}</x-stat-card>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <x-stat-card icon="fas fa-scale-balanced" :tone="($totalCredit - $totalDebit) >= 0 ? 'success' : 'error'" :label="__('messages.net_balance')">{{ $totalCredit - $totalDebit }}</x-stat-card>
                        </div>
                    </div>
                </div>
            </x-card>

            <!-- Point History Table -->
            <x-card class="border-0" :body="false">
                <div class="card-header">
                    <h5 class="rs-title-lg mb-0">
                        <i class="fas fa-history me-2" style="color: var(--color-primary);"></i>{{ __('messages.point_history') }}
                    </h5>
                </div>
                <div class="card-body p-0">
                    <!-- Desktop Table View -->
                    <div class="d-none d-md-block">
                        <x-responsive-table head-class="table-light">
                            <x-slot:head>
                                <th>{{ __('messages.date') }}</th>
                                <th>{{ __('messages.type') }}</th>
                                <th class="text-end">{{ __('messages.credit') }}</th>
                                <th class="text-end">{{ __('messages.debit') }}</th>
                            </x-slot>

                            @php $runningBalance = 0; @endphp
                            @forelse($pointHistory as $history)
                                @php
                                    $credit = ['Bonus', 'Return', 'Quiz'];
                                @endphp
                                <tr>
                                    <td><bdi dir="ltr">{{ $history->created_at->format('Y-m-d H:i') }}</bdi></td>
                                    <td>
                                        <span class="badge" style="{{ in_array($history->type, $credit) ? 'background: var(--color-success-container); color: var(--color-on-success-container);' : 'background: var(--color-error-container); color: var(--color-on-error-container);' }}">
                                            {{ ucfirst($history->type) }}
                                        </span>
                                    </td>
                                    <td class="text-end text-success fw-bold">
                                        {{ $history->type == in_array($history->type, $credit) ? '+' . $history->amount : '-' }}
                                    </td>
                                    <td class="text-end text-danger fw-bold">
                                        {{ $history->type == !in_array($history->type, $credit) ? '-' . $history->amount : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <x-empty-row colspan="7" class="py-4">{{ __('messages.no_history_found') }}</x-empty-row>
                            @endforelse
                        </x-responsive-table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="d-md-none p-3">
                        @php $runningBalance = 0; @endphp
                        @forelse($pointHistory as $history)
                            @php
                                if ($history->type == 'credit') {
                                    $runningBalance += $history->points;
                                } else {
                                    $runningBalance -= $history->points;
                                }
                            @endphp
                            <x-card plain class="mb-3 border">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge" style="{{ $history->type == 'credit' ? 'background: var(--color-success-container); color: var(--color-on-success-container);' : 'background: var(--color-error-container); color: var(--color-on-error-container);' }}">
                                        {{ ucfirst($history->type) }}
                                    </span>
                                    <small class="text-muted"><bdi dir="ltr">{{ $history->created_at->format('Y-m-d H:i') }}</bdi></small>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted">{{ __('messages.source') }}:</small>
                                    <div>{{ $history->source ?? __('messages.not_available') }}</div>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted">{{ __('messages.description') }}:</small>
                                    <div>{{ $history->description ?? '-' }}</div>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <div>
                                        <small class="text-muted">{{ __('messages.amount') }}:</small>
                                        <div class="fw-bold {{ $history->type == 'credit' ? 'text-success' : 'text-danger' }}">
                                            {{ $history->type == 'credit' ? '+' : '-' }}{{ $history->points }}
                                        </div>
                                    </div>
                                    <div>
                                        <small class="text-muted">{{ __('messages.balance') }}:</small>
                                        <div class="fw-bold">{{ $runningBalance }}</div>
                                    </div>
                                </div>
                            </x-card>
                        @empty
                            <x-empty-state icon="fa-inbox" class="py-4" text-class="rs-body-lg">{{ __('messages.no_history_found') }}</x-empty-state>
                        @endforelse
                    </div>
                </div>
            </x-card>
        @elseif($search)
            <x-card class="border-0" :body="false">
                <x-empty-state icon="fa-user-slash" class="py-5" text-class="rs-body-lg">{{ __('messages.user_not_found') }}</x-empty-state>
            </x-card>
        @else
            <x-card class="border-0" :body="false">
                <x-empty-state icon="fa-search" class="py-5" text-class="rs-body-lg">{{ __('messages.enter_user_name_or_code') }}</x-empty-state>
            </x-card>
        @endif
    </div>
@endsection
