@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-5 py-4">
    <x-page-header icon="fa-trophy" :title="__('messages.edit_competition')" />
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
    <x-card class="border-0">
        <!-- Edit Form -->
        <form action="{{ route('competitions.update', $competition->id) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <!-- Name -->
                <x-form-field col="col-md-6" for="name" :label="__('messages.name')">
                    <input type="text" name="name" class="form-control"
                        value="{{ old('name', $competition->name) }}" required>
                </x-form-field>

                <!-- Start Date -->
                <x-form-field col="col-md-3" for="start_at" :label="__('messages.start_at')">
                    <input type="date" name="start_at" class="form-control"
                        value="{{ old('start_at', \Carbon\Carbon::parse($competition->start_at)->format('Y-m-d')) }}"
                        required>
                </x-form-field>

                <!-- End Date -->
                <x-form-field col="col-md-3" for="end_at" :label="__('messages.end_at')">
                    <input type="date" name="end_at" class="form-control"
                        value="{{ old('end_at', \Carbon\Carbon::parse($competition->end_at)->format('Y-m-d')) }}"
                        required>
                </x-form-field>

                <!-- Image Upload -->
                <x-form-field col="col-md-6" for="image" :label="__('messages.image')">
                    <input type="file" name="image" class="form-control" accept="image/*"
                        onchange="previewImage(event)">
                    @if ($competition->hasMedia('competitions_images'))
                        <div class="mt-3">
                            <img id="imagePreview"
                                src="{{ $competition->getFirstMediaUrl('competitions_images') }}"
                                alt="Competition Image" class="img-thumbnail shadow-sm rounded-3" style="max-width: 220px;">
                        </div>
                    @else
                        <img id="imagePreview" class="mt-3 img-thumbnail shadow-sm rounded-3 d-none" style="max-width: 220px;"
                            alt="Preview">
                    @endif
                </x-form-field>

                <!-- Group Selection -->
                <x-form-field col="col-md-12" :label="__('messages.select_groups')">
                    <div class="border rounded-3 p-3 bg-light"
                        style="height: auto; max-height: 280px; overflow-y: auto;">
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-2">
                            @foreach ($groups as $group)
                                <div class="col">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="groups[]"
                                            value="{{ $group->id }}" id="group_{{ $group->id }}"
                                            {{ in_array($group->id, $competition->groups->pluck('id')->toArray()) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="group_{{ $group->id }}">
                                            {{ $group->name }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-form-field>
            </div>

                <x-form-field col="mt-3" :label="__('messages.select_services')">
                    <div class="border rounded-3 p-3 bg-light" style="max-height: 280px; overflow-y: auto;">
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-2">
                            @forelse ($services as $service)
                                <div class="col">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="services[]"
                                            value="{{ $service->id }}" id="service_{{ $service->id }}"
                                            {{ $competition->services->contains($service->id) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="service_{{ $service->id }}">
                                            {{ $service->name }}
                                        </label>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-muted small">{{ __('messages.no_services') }} — {{ __('messages.services_from_sso') }}</div>
                            @endforelse
                        </div>
                    </div>
                    <small class="text-muted">{{ __('messages.competition_audience_tip') }}</small>
                </x-form-field>

            <!-- Actions -->
            <div class="mt-4 d-flex justify-content-between">
                <x-back-button :href="route('competitions.index')" />
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>{{ __('messages.update') }}
                </button>
            </div>
        </form>
    </x-card>
    </div>
</div>
</div>

<x-page-script name="competitions-edit" :data="[
        'originalStartDate' => \Carbon\Carbon::parse($competition->start_at)->format('Y-m-d'),
        'originalEndDate' => \Carbon\Carbon::parse($competition->end_at)->format('Y-m-d'),
        'competitionsUpdateUrl' => route('competitions.update', $competition->id),
    ]" />
@endsection
