@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <x-page-header icon="fa-question-circle" :title="__('messages.edit_quiz')">
                    <x-slot:actions>
                        <x-back-button :href="route('quizzes.index')" />
                    </x-slot>
                </x-page-header>

        <x-card body-class="p-4">
            <form action="{{ route('quizzes.update', $quiz->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <x-form-field col="col-md-6" for="name" label-class="form-label fw-bold" error="name" :label="__('messages.name')">
                        <input type="text" name="name" id="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $quiz->name) }}" required>
                    </x-form-field>

                    <x-form-field col="col-md-6" for="date" label-class="form-label fw-bold" error="date" :label="__('messages.date')">
                        <input type="date" name="date" id="date"
                            class="form-control @error('date') is-invalid @enderror"
                            value="{{ old('date', \Carbon\Carbon::parse($quiz->date)->format('Y-m-d')) }}" required>
                    </x-form-field>

                    <x-form-field col="col-md-12" for="competition" label-class="form-label fw-bold" :label="__('messages.competition')">
                        <input type="text" name="competition" id="competition" class="form-control"
                            value="{{ $quiz->competition->name ?? '-' }}" disabled>
                    </x-form-field>

                    <x-form-field col="col-md-12" for="help" label-class="form-label fw-bold" error="help">
                        <x-slot:label>
                            {{ __('messages.help_url') }} <span class="text-muted">({{ __('messages.optional') }})</span>
                        </x-slot>

                        <input type="url" name="help" id="help"
                            class="form-control @error('help') is-invalid @enderror"
                            value="{{ old('help', $quiz->help) }}"
                            placeholder="https://example.com/help">
                        <small class="text-muted">{{ __('messages.help_url_hint') }}</small>
                    </x-form-field>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa fa-save me-1"></i> {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </x-card>
            </div>
        </div>
    </div>

<x-page-script name="quizzes-edit" :data="[
        'originalDate' => \Carbon\Carbon::parse($quiz->date)->format('Y-m-d'),
        'quizzesUpdateUrl' => route('quizzes.update', $quiz->id),
    ]" />
@endsection
