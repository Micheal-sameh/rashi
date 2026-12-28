@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <x-page-header icon="fa-balance-scale" :title="__('messages.add_bonus_penalty')">
                    <x-slot:actions>
                        <x-back-button :href="route('bonus-penalties.index')" />
                    </x-slot>
                </x-page-header>

                <x-card>
                    <form action="{{ route('bonus-penalties.store') }}" method="POST">
                        @csrf

                        <div class="row g-3">
                            <!-- User Selection -->
                            <x-form-field col="col-md-6" for="user_id" error="user_id">
                                <x-slot:label>
                                    {{ __('messages.user_name') }} <span class="text-danger">*</span>
                                </x-slot>

                                <x-select name="user_id" id="user_id" :class="$errors->has('user_id') ? 'is-invalid' : ''" required>
                                    <option value="">{{ __('messages.select_user') }}</option>
                                    @foreach (App\Models\User::OrderBy('name')->get() as $user)
                                        <option value="{{ $user->id }}" {{ old('user_id', $selectedUserId) == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }} ({{ $user->membership_code }})
                                        </option>
                                    @endforeach
                                </x-select>
                            </x-form-field>

                            <!-- Type Selection -->
                            <x-form-field col="col-md-6" for="type" error="type">
                                <x-slot:label>
                                    {{ __('messages.type') }} <span class="text-danger">*</span>
                                </x-slot>

                                <x-select name="type" id="type" :class="$errors->has('type') ? 'is-invalid' : ''" required>
                                    <option value="">{{ __('messages.select_type') }}</option>
                                    @foreach (App\Enums\BonusPenaltyType::options() as $value)
                                        <option value="{{ $value['value'] }}" {{ old('type') == $value['value'] ? 'selected' : '' }}>
                                            {{ $value['name'] }}
                                        </option>
                                    @endforeach
                                </x-select>
                            </x-form-field>

                            <!-- Points -->
                            <x-form-field col="col-md-6" for="points" error="points">
                                <x-slot:label>
                                    {{ __('messages.points') }} <span class="text-danger">*</span>
                                </x-slot>

                                <input type="number" name="points" id="points" class="form-control @error('points') is-invalid @enderror"
                                       value="{{ old('points') }}" min="1" required>
                            </x-form-field>

                            <!-- Reason -->
                            <x-form-field col="col-md-6" for="reason" error="reason">
                                <x-slot:label>
                                    {{ __('messages.reason') }} <span class="text-danger">*</span>
                                </x-slot>

                                <input type="text" name="reason" id="reason" class="form-control @error('reason') is-invalid @enderror"
                                       value="{{ old('reason') }}" maxlength="255" required>
                            </x-form-field>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i>{{ __('messages.save') }}
                            </button>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection
