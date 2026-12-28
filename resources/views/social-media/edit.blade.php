@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <!-- Header Section -->
        <x-page-header icon="fa-share-alt" :title="__('messages.edit_social_media')" :subtitle="__('messages.update_social_media_link')">
            <x-slot:actions>
                <x-back-button :href="route('social-media.index')" />
            </x-slot>
        </x-page-header>

        <x-card plain>
            <form method="POST" action="{{ route('social-media.update', $socialMedia->id) }}">
                @csrf
                @method('PUT')

                <div class="row mb-4">
                    <x-form-field col="col-md-6" label-class="form-label rs-label-md" :label="__('messages.name')">
                        <input type="text" class="form-control" value="{{ $socialMedia->name }}" disabled>
                        <small class="text-muted">{{ __('messages.name_cannot_be_edited') }}</small>
                    </x-form-field>

                    <x-form-field col="col-md-6" label-class="form-label rs-label-md" :label="__('messages.icon')">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fa {{ $socialMedia->icon }} fa-lg"></i>
                            </span>
                            <input type="text" class="form-control" value="{{ $socialMedia->icon }}" disabled>
                        </div>
                        <small class="text-muted">{{ __('messages.icon_cannot_be_edited') }}</small>
                    </x-form-field>
                </div>

                <x-form-field col="mb-4" label-class="form-label rs-label-md" error="link">
                    <x-slot:label>
                        {{ __('messages.link') }} <span class="text-danger">*</span>
                    </x-slot>

                    <input type="url"
                           name="link"
                           class="form-control @error('link') is-invalid @enderror"
                           value="{{ old('link', $socialMedia->link) }}"
                           placeholder="https://example.com"
                           required>
                </x-form-field>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
