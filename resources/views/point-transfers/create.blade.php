@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-exchange-alt" :title="__('messages.create_point_transfer')">
            <x-slot:actions>
                <x-back-button :href="route('point-transfers.index')" />
            </x-slot>
        </x-page-header>
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <x-card>
                    <form method="POST" action="{{ route('point-transfers.store') }}" id="transferForm">
                        @csrf

                        <!-- Family Code Selection -->
                        <x-form-field col="mb-4" for="family_code">
                            <x-slot:label>
                                <i class="fas fa-users me-1"></i>{{ __('messages.family_code') }}
                            </x-slot>

                            <div class="input-group">
                                <input type="text"
                                       class="form-control @error('family_code') is-invalid @enderror"
                                       id="family_code"
                                       name="family_code"
                                       placeholder="E1C1F001"
                                       value="{{ old('family_code', request('family_code')) }}"
                                       required>
                                <button type="button" class="btn btn-secondary" id="loadFamilyBtn">
                                    <i class="fas fa-sync"></i> {{ __('messages.load_members') }}
                                </button>
                            </div>
                            <small class="text-muted">{{ __('messages.enter_family_code_help') }}</small>
                            <x-form-error for="family_code" class="d-block" />
                        </x-form-field>

                        <div id="familyMembersSection" style="display: {{ $familyMembers ? 'block' : 'none' }};">
                            <!-- Sender -->
                            <x-form-field col="mb-4" for="sender_id">
                                <x-slot:label>
                                    <i class="fas fa-user-minus me-1"></i>{{ __('messages.sender') }}
                                </x-slot>

                                <x-select :class="$errors->has('sender_id') ? 'is-invalid' : ''"
                                        id="sender_id"
                                        name="sender_id"
                                        required>
                                    <option value="">{{ __('messages.select_sender') }}</option>
                                    @if($familyMembers)
                                        @foreach($familyMembers as $member)
                                            <option value="{{ $member->id }}"
                                                    data-points="{{ $member->points }}"
                                                    {{ old('sender_id') == $member->id ? 'selected' : '' }}>
                                                {{ $member->name }} ({{ $member->membership_code }}) - {{ $member->points }} {{ __('messages.points') }}
                                            </option>
                                        @endforeach
                                    @endif
                                </x-select>
                                <x-form-error for="sender_id" />
                                <div id="senderBalance" class="mt-2"></div>
                            </x-form-field>

                            <!-- Receiver -->
                            <x-form-field col="mb-4" for="receiver_id">
                                <x-slot:label>
                                    <i class="fas fa-user-plus me-1"></i>{{ __('messages.receiver') }}
                                </x-slot>

                                <x-select :class="$errors->has('receiver_id') ? 'is-invalid' : ''"
                                        id="receiver_id"
                                        name="receiver_id"
                                        required>
                                    <option value="">{{ __('messages.select_receiver') }}</option>
                                    @if($familyMembers)
                                        @foreach($familyMembers as $member)
                                            <option value="{{ $member->id }}"
                                                    data-points="{{ $member->points }}"
                                                    {{ old('receiver_id') == $member->id ? 'selected' : '' }}>
                                                {{ $member->name }} ({{ $member->membership_code }}) - {{ $member->points }} {{ __('messages.points') }}
                                            </option>
                                        @endforeach
                                    @endif
                                </x-select>
                                <x-form-error for="receiver_id" />
                                <div id="receiverBalance" class="mt-2"></div>
                            </x-form-field>

                            <!-- Points -->
                            <x-form-field col="mb-4" for="points">
                                <x-slot:label>
                                    <i class="fas fa-coins me-1"></i>{{ __('messages.points') }}
                                </x-slot>

                                <input type="number"
                                       class="form-control @error('points') is-invalid @enderror"
                                       id="points"
                                       name="points"
                                       min="1"
                                       value="{{ old('points') }}"
                                       placeholder="{{ __('messages.enter_points') }}"
                                       required>
                                <x-form-error for="points" />
                                <div id="pointsValidation" class="mt-2"></div>
                            </x-form-field>

                            <!-- Reason -->
                            <x-form-field col="mb-4" for="reason" error="reason">
                                <x-slot:label>
                                    <i class="fas fa-comment me-1"></i>{{ __('messages.reason') }}
                                </x-slot>

                                <textarea class="form-control @error('reason') is-invalid @enderror"
                                          id="reason"
                                          name="reason"
                                          rows="3"
                                          maxlength="255"
                                          placeholder="{{ __('messages.optional_reason') }}">{{ old('reason') }}</textarea>
                            </x-form-field>

                            <!-- Validation Summary -->
                            <div id="validationSummary" class="alert" style="display: none;"></div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between">
                                <x-back-button :href="route('point-transfers.index')" />
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-paper-plane me-1"></i>{{ __('messages.transfer_points') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
<x-page-script name="point-transfers-create" :data="[
        'pleaseEnterFamilyCode' => __('messages.please_enter_family_code'),
        'loading' => __('messages.loading'),
        'pointTransfersGetFamilyMembersUrl' => route('point-transfers.getFamilyMembers'),
        'csrfToken' => csrf_token(),
        'errorLoadingMembers' => __('messages.error_loading_members'),
        'loadMembers' => __('messages.load_members'),
        'selectSender' => __('messages.select_sender'),
        'selectReceiver' => __('messages.select_receiver'),
        'points' => __('messages.points'),
        'available' => __('messages.available'),
        'current' => __('messages.current'),
        'loadingHtml' => e(__('messages.loading')),
        'pointTransfersValidateUrl' => route('point-transfers.validate'),
        'transferValid' => __('messages.transfer_valid'),
        'errorOccurred' => __('messages.error_occurred'),
    ]" />
@endpush
