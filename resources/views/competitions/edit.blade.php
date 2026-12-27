@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-5 py-4">
    <x-page-header icon="fa-trophy" :title="__('messages.edit_competition')" />
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
    <div class="card shadow-soft border-0 rounded-4">
        <div class="card-body">

                <!-- Edit Form -->
                <form action="{{ route('competitions.update', $competition->id) }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <!-- Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label">{{ __('messages.name') }}</label>
                            <input type="text" name="name" class="form-control"
                                value="{{ old('name', $competition->name) }}" required>
                        </div>

                        <!-- Start Date -->
                        <div class="col-md-3">
                            <label for="start_at" class="form-label">{{ __('messages.start_at') }}</label>
                            <input type="date" name="start_at" class="form-control"
                                value="{{ old('start_at', \Carbon\Carbon::parse($competition->start_at)->format('Y-m-d')) }}"
                                required>
                        </div>

                        <!-- End Date -->
                        <div class="col-md-3">
                            <label for="end_at" class="form-label">{{ __('messages.end_at') }}</label>
                            <input type="date" name="end_at" class="form-control"
                                value="{{ old('end_at', \Carbon\Carbon::parse($competition->end_at)->format('Y-m-d')) }}"
                                required>
                        </div>

                        <!-- Image Upload -->
                        <div class="col-md-6">
                            <label for="image" class="form-label">{{ __('messages.image') }}</label>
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
                        </div>

                        <!-- Group Selection -->
                        <div class="col-md-12">
                            <label class="form-label">{{ __('messages.select_groups') }}</label>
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
                        </div>
                    </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('messages.select_services') }}</label>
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
                        </div>

                    <!-- Actions -->
                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('competitions.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>{{ __('messages.back') }}
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>{{ __('messages.update') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    function previewImage(event) {
        const preview = document.getElementById('imagePreview');
        preview.src = URL.createObjectURL(event.target.files[0]);
        preview.classList.remove('d-none');
    }

    // Handle date change detection
    document.addEventListener('DOMContentLoaded', function() {
        const originalStartDate = "{{ \Carbon\Carbon::parse($competition->start_at)->format('Y-m-d') }}";
        const originalEndDate = "{{ \Carbon\Carbon::parse($competition->end_at)->format('Y-m-d') }}";

        const form = document.querySelector('form[action="{{ route('competitions.update', $competition->id) }}"]');

        if (form) {
            form.addEventListener('submit', function(e) {
                const startDateInput = document.querySelector('input[name="start_at"]');
                const endDateInput = document.querySelector('input[name="end_at"]');

                // Remove date inputs if they haven't changed
                if (startDateInput && startDateInput.value === originalStartDate) {
                    startDateInput.removeAttribute('name');
                }
                if (endDateInput && endDateInput.value === originalEndDate) {
                    endDateInput.removeAttribute('name');
                }
            });
        }
    });
</script>
@endsection
