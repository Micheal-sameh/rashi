@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-exchange-alt" :title="__('messages.transfer_details')" subtitle="#{{ $transfer->id }}">
            <x-slot:actions>
                <x-back-button :href="route('point-transfers.index')">{{ __('messages.back_to_list') }}</x-back-button>
            </x-slot>
        </x-page-header>
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <x-card>
                    <div class="row mb-4 g-3">
                        <div class="col-md-6">
                            <x-card plain class="rounded-4 h-100" style="border: 1px solid var(--color-error-container);" :body="false">
                                <div class="card-header bg-danger-subtle text-danger fw-semibold">
                                    <i class="fas fa-user-minus me-2"></i>{{ __('messages.sender') }}
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title">{{ $transfer->sender->name }}</h5>
                                    <p class="mb-2">
                                        <strong>{{ __('messages.membership_code') }}:</strong><br>
                                        <span class="badge bg-secondary-subtle text-secondary">{{ $transfer->sender->membership_code }}</span>
                                    </p>
                                    <p class="mb-0">
                                        <strong>{{ __('messages.current_points') }}:</strong><br>
                                        <span class="badge bg-info-subtle text-info">{{ $transfer->sender->points }} {{ __('messages.points') }}</span>
                                    </p>
                                </div>
                            </x-card>
                        </div>

                        <div class="col-md-6">
                            <x-card plain class="rounded-4 h-100" style="border: 1px solid var(--color-success-container);" :body="false">
                                <div class="card-header bg-success-subtle text-success fw-semibold">
                                    <i class="fas fa-user-plus me-2"></i>{{ __('messages.receiver') }}
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title">{{ $transfer->receiver->name }}</h5>
                                    <p class="mb-2">
                                        <strong>{{ __('messages.membership_code') }}:</strong><br>
                                        <span class="badge bg-secondary-subtle text-secondary">{{ $transfer->receiver->membership_code }}</span>
                                    </p>
                                    <p class="mb-0">
                                        <strong>{{ __('messages.current_points') }}:</strong><br>
                                        <span class="badge bg-info-subtle text-info">{{ $transfer->receiver->points }} {{ __('messages.points') }}</span>
                                    </p>
                                </div>
                            </x-card>
                        </div>
                    </div>

                    <x-card plain class="rounded-4 mb-4" style="background: var(--color-surface-container-low);">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong><i class="fas fa-coins me-2 text-gradient"></i>{{ __('messages.points_transferred') }}:</strong>
                                <h3 class="mb-0 text-success">{{ $transfer->points }}</h3>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong><i class="fas fa-users me-2 text-gradient"></i>{{ __('messages.family_code') }}:</strong>
                                <h5 class="mb-0"><span class="badge bg-info-subtle text-info">{{ $transfer->family_code }}</span></h5>
                            </div>
                        </div>
                    </x-card>

                    @if($transfer->reason)
                        <div class="mb-4">
                            <strong><i class="fas fa-comment me-2"></i>{{ __('messages.reason') }}:</strong>
                            <p class="mb-0 mt-2 p-3 rounded-4" style="background: var(--color-surface-container-low);">{{ $transfer->reason }}</p>
                        </div>
                    @endif

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <strong><i class="fas fa-user me-2"></i>{{ __('messages.created_by') }}:</strong>
                            <p>{{ $transfer->creator->name }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong><i class="fas fa-calendar me-2"></i>{{ __('messages.transfer_date') }}:</strong>
                            <p><bdi dir="ltr">{{ $transfer->created_at->format('Y-m-d H:i:s') }}</bdi></p>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <x-back-button :href="route('point-transfers.index')">{{ __('messages.back_to_list') }}</x-back-button>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection
