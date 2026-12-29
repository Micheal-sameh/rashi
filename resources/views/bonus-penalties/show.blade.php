@extends('layouts.sideBar')

@section('content')
    <div class="container py-4" style="max-width: 800px;">
        <x-page-header icon="fa-balance-scale" :title="__('messages.bonus_penalty_details')">
            <x-slot:actions>
                <x-back-button :href="route('bonus-penalties.index')" />
            </x-slot>
        </x-page-header>

        <x-card>
            <div class="row g-4">
                <!-- User -->
                <x-form-field col="col-md-6" :label="__('messages.user_name')">
                    <p class="mb-0 fw-semibold">{{ $bonusPenalty->user->name ?? '' }}</p>
                </x-form-field>

                <!-- Type -->
                <x-form-field col="col-md-6" label-class="form-label d-block" :label="__('messages.type')">
                    <span class="badge {{ $bonusPenalty->type != \App\Enums\BonusPenaltyType::PENALTY ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                        {{ \App\Enums\BonusPenaltyType::getStringValue($bonusPenalty->type) }}
                    </span>
                </x-form-field>

                <!-- Points -->
                <x-form-field col="col-md-6" :label="__('messages.points')">
                    <p class="mb-0 fw-semibold">{{ $bonusPenalty->points }}</p>
                </x-form-field>

                <!-- Reason -->
                <x-form-field col="col-md-6" :label="__('messages.reason')">
                    <p class="mb-0">{{ $bonusPenalty->reason }}</p>
                </x-form-field>

                <!-- Creator -->
                <x-form-field col="col-md-6" :label="__('messages.creator')">
                    <p class="mb-0">{{ $bonusPenalty->creator->name ?? '' }}</p>
                </x-form-field>

                <!-- Created At -->
                <x-form-field col="col-md-6" :label="__('messages.created_at')">
                    <p class="mb-0"><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i:s') }}</bdi></p>
                </x-form-field>
            </div>
        </x-card>
    </div>
@endsection
