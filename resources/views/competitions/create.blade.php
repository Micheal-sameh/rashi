@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-5 py-4">
    <x-page-header icon="fa-trophy" :title="__('messages.create_competitions')" :subtitle="__('messages.fill_competition_details')" />
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
    <x-card class="border-0">
        <form action="{{ route('competitions.store') }}" method="POST" enctype="multipart/form-data" id="competitionForm">
            @csrf

            <div class="row g-4">
                <!-- Name -->
                <x-form-field col="col-md-12" for="name" label-class="form-label fw-semibold" error="name">
                    <x-slot:label>
                        <i class="fas fa-tag me-2 text-primary"></i>{{ __('messages.competition_name') }}
                        <span class="text-danger">*</span>
                    </x-slot>

                    <input type="text" name="name" id="name"
                        class="form-control form-control-lg @error('name') is-invalid @enderror"
                        value="{{ old('name') }}"
                        placeholder="{{ __('messages.enter_competition_name') }}"
                        required>
                </x-form-field>

                <!-- Start At -->
                <x-form-field col="col-md-6" for="start_at" label-class="form-label fw-semibold" error="start_at">
                    <x-slot:label>
                        <i class="fas fa-calendar-start me-2 text-success"></i>{{ __('messages.start_date') }}
                        <span class="text-danger">*</span>
                    </x-slot>

                    <input type="date" name="start_at" id="start_at"
                        class="form-control form-control-lg @error('start_at') is-invalid @enderror"
                        value="{{ old('start_at') }}" required>
                </x-form-field>

                <!-- End At -->
                <x-form-field col="col-md-6" for="end_at" label-class="form-label fw-semibold" error="end_at">
                    <x-slot:label>
                        <i class="fas fa-calendar-check me-2 text-danger"></i>{{ __('messages.end_date') }}
                        <span class="text-danger">*</span>
                    </x-slot>

                    <input type="date" name="end_at" id="end_at"
                        class="form-control form-control-lg @error('end_at') is-invalid @enderror"
                        value="{{ old('end_at') }}" required>
                </x-form-field>

                <!-- Image -->
                <x-form-field col="col-12" for="image" label-class="form-label fw-semibold">
                    <x-slot:label>
                        <i class="fas fa-image me-2 text-info"></i>{{ __('messages.competition_image') }}
                    </x-slot>

                    <div class="input-group">
                        <input type="file" name="image" id="image"
                            class="form-control form-control-lg @error('image') is-invalid @enderror"
                            accept="image/*"
                            onchange="previewImage(event)">
                        <x-form-error for="image" />
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        {{ __('messages.recommended_image_size') }}: 800x600px (JPG, PNG - Max: 2MB)
                    </small>

                    <!-- Image Preview -->
                    <div id="imagePreview" class="mt-3" style="display: none;">
                        <img id="preview" src="" alt="Preview"
                            class="img-fluid rounded-3 shadow-sm"
                            style="max-height: 200px;">
                    </div>
                </x-form-field>

                <!-- Groups -->
                <x-form-field col="col-12" label-class="form-label fw-semibold">
                    <x-slot:label>
                        <i class="fas fa-users me-2 text-warning"></i>{{ __('messages.select_groups') }}
                    </x-slot>

                    <x-card plain class="border-0 bg-light" :body="false">
                        <div class="card-body p-3" style="max-height: 300px; overflow-y: auto;" id="groupsContainer">
                            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                                @foreach ($groups as $group)
                                    <div class="col">
                                        <div class="group-checkbox-wrapper">
                                            <input class="btn-check group-checkbox"
                                                type="checkbox"
                                                name="groups[]"
                                                value="{{ $group->id }}"
                                                id="group_{{ $group->id }}"
                                                {{ in_array($group->id, old('groups', [])) ? 'checked' : '' }}>
                                            <label class="btn btn-outline-primary w-100 text-start group-label"
                                                for="group_{{ $group->id }}">
                                                <i class="fas fa-users me-2"></i>{{ $group->name }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </x-card>
                    @error('groups')
                        <div class="text-danger mt-1 small">
                            <i class="fas fa-exclamation-circle me-1"></i>{{ $message }}
                        </div>
                    @enderror
                    <small class="text-muted">
                        <i class="fas fa-lightbulb me-1"></i>
                        {{ __('messages.select_multiple_groups_tip') }}
                    </small>
                </x-form-field>

                <!-- Services -->
                    <x-form-field col="col-12" label-class="form-label fw-semibold">
                        <x-slot:label>
                            <i class="fas fa-church me-2 text-warning"></i>{{ __('messages.select_services') }}
                        </x-slot>

                        <x-card plain class="border-0 bg-light" :body="false">
                            <div class="card-body p-3" style="max-height: 300px; overflow-y: auto;">
                                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                                    @forelse ($services as $service)
                                        <div class="col">
                                            <div class="group-checkbox-wrapper">
                                                <input class="btn-check group-checkbox" type="checkbox" name="services[]"
                                                    value="{{ $service->id }}" id="service_{{ $service->id }}"
                                                    {{ in_array($service->id, old('services', [])) ? 'checked' : '' }}>
                                                <label class="btn btn-outline-primary w-100 text-start group-label"
                                                    for="service_{{ $service->id }}">
                                                    <i class="fas fa-church me-2"></i>{{ $service->name }}
                                                </label>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12 text-muted small">{{ __('messages.no_services') }} — {{ __('messages.services_from_sso') }}</div>
                                    @endforelse
                                </div>
                            </div>
                        </x-card>
                        <small class="text-muted">
                            <i class="fas fa-lightbulb me-1"></i>{{ __('messages.competition_audience_tip') }}
                        </small>
                    </x-form-field>

                <!-- Submit Buttons -->
                <div class="col-12">
                    <div class="d-flex gap-3 justify-content-end mt-3">
                        <a href="{{ route('competitions.index') }}" class="btn btn-secondary px-5">
                            <i class="fas fa-times me-2"></i>{{ __('messages.cancel') }}
                        </a>
                        <button type="submit" class="btn btn-primary px-5 hover-lift">
                            <i class="fas fa-plus-circle me-2"></i>{{ __('messages.create_competition') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </x-card>
        </div>
    </div>
</div>

<x-page-script name="competitions-create" :data="[
        'endDateMustBeAfterStart' => __('messages.end_date_must_be_after_start'),
        'selectAtLeastOneGroup' => __('messages.select_at_least_one_group'),
    ]" />

<x-page-style name="competitions-create" />
@endsection
