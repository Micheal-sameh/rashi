@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">

        <!-- Page Header -->
        <x-page-header icon="fa-cogs" :title="__('messages.Application Settings')" :subtitle="__('messages.settings')">
            <x-slot:actions>
                <x-back-button :href="route('competitions.index')" />
            </x-slot:actions>
        </x-page-header>

        <!-- Settings Form -->
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Settings Grid -->
            <div class="row g-4">
                @foreach ($settings as $setting)
                    <div class="col-12 col-md-6 col-lg-4">
                        <x-card class="border-0 h-100" body-class="p-4 d-flex flex-column justify-content-between">
                            <!-- Setting Header -->
                            <div class="mb-3">
                                <h6 class="rs-title-lg text-capitalize mb-1">
                                    {{ $setting->name === 'card_qr' ? __('messages.card_qr') : str_replace('_', ' ', $setting->name) }}
                                </h6>
                                <span class="badge bg-light text-dark border">{{ $setting->type }}</span>
                            </div>

                            <!-- Setting Value -->
                            <div class="mb-3">
                                @if ($setting->type === 'file')
                                    <input type="file" name="settings[{{ $setting->id }}][value]"
                                        class="form-control">

                                    @if ($setting->value)
                                        @php
                                            $url = $setting->getFirstMediaUrl('app_logo');
                                            $isImage = preg_match('/\.(jpg|jpeg|png|gif|svg)$/i', $url);
                                        @endphp
                                        <div class="mt-3 text-center">
                                            @if ($isImage)
                                                {{-- <img src="{{ $url }}" alt="Setting Image"
                                                    class="rounded border"
                                                    style="width: 80px; height: 80px; object-fit: contain;"> --}}
                                            @else
                                                <a href="{{ $url }}" target="_blank"
                                                    class="text-decoration-none">
                                                    <i class="fa fa-file me-1"></i> {{ __('messages.view_file') }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                @elseif ($setting->type === 'boolean')
                                    <select name="settings[{{ $setting->id }}][value]" class="form-select"
                                        aria-label="{{ __('messages.card_qr') }}">
                                        <option value="1" @selected($setting->value !== '0')>{{ __('messages.card_qr_show') }}</option>
                                        <option value="0" @selected($setting->value === '0')>{{ __('messages.card_qr_hide') }}</option>
                                    </select>
                                @else
                                    <input type="text" name="settings[{{ $setting->id }}][value]"
                                        value="{{ $setting->value }}" class="form-control">
                                @endif
                            </div>
                        </x-card>
                    </div>
                @endforeach
            </div>

            <!-- Save Button -->
            @if ($settings->isNotEmpty())
            <div class="text-end mt-4">
                <button type="submit" class="btn btn-primary px-4 py-2 rounded-3">
                    <i class="fa fa-save me-1"></i> {{ __('messages.save') }}
                </button>
            </div>
            @endif
        </form>

        <!-- Delete All Tokens Section -->
        <div class="mt-5">
            <x-card class="border-danger">
                <h5 class="rs-title-lg text-danger mb-3">
                    <i class="fa fa-exclamation-triangle me-2"></i> {{ __('messages.danger_zone') }}
                </h5>
                <p class="rs-body-lg mb-4">
                    {{ __('messages.logout_all_mobiles') }}
                </p>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteTokensModal">
                    <i class="fa fa-trash me-1"></i> {{ __('messages.logout_all_mobiles') }}
                </button>
            </x-card>
        </div>

        <!-- Delete Tokens Modal -->
        <x-modal id="deleteTokensModal" :centered="false" title-class="text-danger">
            <x-slot:title>
                <i class="fa fa-exclamation-triangle me-2"></i> {{ __('messages.confirm_delete_all_tokens') }}
            </x-slot>
            <form method="POST" action="{{ route('settings.deleteAllTokens') }}">
                @csrf
                <div class="modal-body">
                    <p class="text-muted mb-3">
                        {{ __('messages.delete_all_tokens_warning') }}
                    </p>
                    <x-form-field col="mb-3" for="password" label-class="form-label fw-semibold" error="password" :label="__('messages.enter_password_to_confirm')">
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required>
                    </x-form-field>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-trash me-1"></i> {{ __('messages.delete_all_api_tokens') }}
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection

@push('styles')
    <x-page-style name="settings-index" />
@endpush
