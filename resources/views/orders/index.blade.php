@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-shopping-cart" :title="__('messages.orders')" />
        <!-- Pending Orders Card -->
        <div class="row g-3 mb-4">
            <div class="col-md-4 col-sm-6">
                <x-stat-card icon="fas fa-shopping-cart" tone="error" :label="__('messages.pending_orders')">{{ number_format($pendingOrdersCount) }}</x-stat-card>
            </div>
        </div>

        <!-- Search Filter Form -->
        <x-card class="mb-4">
            <form method="GET" action="{{ route('orders.index') }}" class="row g-3">
                <x-form-field col="col-md-3" for="status" :label="__('messages.status')">
                    <x-select name="status" id="status">
                        <option value="">{{ __('messages.status') }}</option>
                        @foreach (App\Enums\OrderStatus::options() as $value)
                            <option value="{{ $value['value'] }}" {{ request('status') == $value['value'] ? 'selected' : '' }}>
                                {{ $value['name'] }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>

                <x-form-field col="col-md-3" for="user_id" :label="__('messages.user_name')">
                    <x-select name="user_id" id="user_id">
                        <option value="">{{ __('messages.users') }}</option>
                        @foreach (App\Models\User::OrderBy('name')->get() as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>

                <x-form-field col="col-md-3" for="membership_code" :label="__('messages.membership_code')">
                    <input type="text" name="membership_code" id="membership_code" class="form-control"
                           placeholder="{{ __('messages.membership_code') }}" value="{{ request('membership_code') }}">
                </x-form-field>

                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search me-1"></i>{{ __('messages.search') }}
                    </button>
                </div>
            </form>
        </x-card>

        <!-- Orders Table (Desktop) -->
        <x-responsive-table class="rounded-4 shadow-soft d-none d-md-block">
            <x-slot:head>
                <th>{{ __('messages.reward') }}</th>
                <th>{{ __('messages.quantity') }}</th>
                <th>{{ __('messages.points') }}</th>
                <th>{{ __('messages.status') }}</th>
                <th>{{ __('messages.user_name') }}</th>
                <th>{{ __('messages.servant') }}</th>
                <th>{{ __('messages.ordered_at') }}</th>
                <th>{{ __('messages.actions') }}</th>
            </x-slot>

            @forelse($orders as $order)
                <tr>
                    <td>
                        <x-reward-link :reward="$order->reward" />
                    </td>
                    <td>{{ $order->quantity }}</td>
                    <td>{{ $order->points }}</td>
                    <td>
                        <span
                            class="badge order-status {{ $order->status == \App\Enums\OrderStatus::COMPLETED ? 'bg-success-subtle text-success' : ($order->status == \App\Enums\OrderStatus::CANCELLED ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning') }}">
                            {{ App\Enums\OrderStatus::getStringValue($order->status) }}
                        </span>
                    </td>
                    <td>
                        <x-user-link :user="$order->user" />
                    </td>
                    <td>
                        <x-user-link :user="$order->servant" />
                    </td>
                    <td><bdi dir="ltr">{{ $order->created_at->format('d-m-Y') }}</bdi></td>
                    <td>
                        @if ($order->status !== \App\Enums\OrderStatus::COMPLETED && $order->status !== \App\Enums\OrderStatus::CANCELLED)
                            @include('orders.partials._actions')
                        @endif
                    </td>

                </tr>
            @empty
                <x-empty-row colspan="8">{{ __('messages.no_rewards_found') }}</x-empty-row>
            @endforelse
        </x-responsive-table>

        <!-- Orders Cards (Mobile) -->
        <div class="d-block d-md-none">
            @forelse($orders as $order)
                <x-card class="mb-3">
                    <div class="row">
                        <div class="col-6">
                            <strong>{{ __('messages.reward') }}:</strong><br>
                            <x-reward-link :reward="$order->reward" />
                        </div>
                        <div class="col-6">
                            <strong>{{ __('messages.quantity') }}:</strong><br>
                            {{ $order->quantity }}
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-6">
                            <strong>{{ __('messages.points') }}:</strong><br>
                            {{ $order->points }}
                        </div>
                        <div class="col-6">
                            <strong>{{ __('messages.ordered_at') }}:</strong><br>
                            <bdi dir="ltr">{{ $order->created_at->format('d-m-Y') }}</bdi>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12">
                            <strong>{{ __('messages.status') }}:</strong><br>
                            <span
                                class="badge order-status {{ $order->status == \App\Enums\OrderStatus::COMPLETED ? 'bg-success-subtle text-success' : ($order->status == \App\Enums\OrderStatus::CANCELLED ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning') }}">
                                {{ App\Enums\OrderStatus::getStringValue($order->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-6">
                            <strong>{{ __('messages.user_name') }}:</strong><br>
                            <x-user-link :user="$order->user" />
                        </div>
                        <div class="col-6">
                            <strong>{{ __('messages.servant') }}:</strong><br>
                            <x-user-link :user="$order->servant" />
                        </div>
                    </div>
                    @if ($order->status !== \App\Enums\OrderStatus::COMPLETED && $order->status !== \App\Enums\OrderStatus::CANCELLED)
                        <div class="row mt-3">
                            <div class="col-12">
                                @include('orders.partials._actions')
                            </div>
                        </div>
                    @endif
                </x-card>
            @empty
                <x-empty-state>{{ __('messages.no_rewards_found') }}</x-empty-state>
            @endforelse
        </div>
    </div>
            <x-pagination :paginator="$orders" class="pt-3" />


    <!-- Info Modal -->
    <x-details-popup />

    <!-- Cancel Confirmation Modal -->
    <x-modal id="cancelOrderModal" content-class="rounded-4 shadow" header-class="bg-danger text-white border-0">
        <x-slot:title>
            <i class="fa fa-exclamation-triangle me-2"></i>{{ __('messages.confirm_cancellation') }}
        </x-slot>
        <div class="modal-body text-center py-4">
            <i class="fa fa-times-circle fa-4x text-danger mb-3"></i>
            <p class="fs-5 mb-0">{{ __('messages.are_you_sure_cancel_order') }}</p>
        </div>
        <div class="modal-footer border-0 justify-content-center">
            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">
                <i class="fa fa-times me-1"></i>{{ __('messages.no') }}
            </button>
            <button type="button" class="btn btn-danger px-4" id="confirmCancelOrder">
                <i class="fa fa-check me-1"></i>{{ __('messages.yes_cancel') }}
            </button>
        </div>
    </x-modal>

    <!-- New Order Notification Modal -->
    <x-modal id="newOrderModal" data-bs-backdrop="static" data-bs-keyboard="false" content-class="rounded-4 shadow-lg" header-class="bg-success text-white border-0">
        <x-slot:title>
            <i class="fa fa-bell me-2"></i>{{ __('messages.new_order_created') }}
        </x-slot>
        <div class="modal-body text-center py-4">
            <i class="fa fa-shopping-cart fa-4x text-success mb-3"></i>
            <h5 class="mb-3" id="newOrderTitle">{{ __('messages.new_order_created') }}</h5>
            <div class="text-start">
                <p class="mb-2"><strong>{{ __('messages.order') }} ID:</strong> <span id="newOrderId"></span></p>
                <p class="mb-2"><strong>{{ __('messages.user_name') }}:</strong> <span id="newOrderCustomer"></span></p>
                <p class="mb-2"><strong>{{ __('messages.reward') }}:</strong> <span id="newOrderReward"></span></p>
            </div>
        </div>
        <div class="modal-footer border-0 justify-content-center">
            <button type="button" class="btn btn-success px-4" onclick="window.location.reload()">
                <i class="fa fa-refresh me-1"></i>{{ __('messages.refresh_page') }}
            </button>
        </div>
    </x-modal>

    @push('scripts')
        <x-page-script name="orders-index" :data="[
        'csrfToken' => csrf_token(),
        'errorOccurred' => __('messages.error_occurred'),
        'newOrderCreated' => __('messages.new_order_created'),
        'order' => __('messages.order'),
    ]" />
    @endpush
@endsection
