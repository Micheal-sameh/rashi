@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <x-page-header icon="fa-question-circle" :title="__('messages.create_quiz')">
                    <x-slot:actions>
                        <x-back-button :href="route('quizzes.index')" />
                    </x-slot>
                </x-page-header>

        <!-- Warning Modal -->
        <x-modal id="warningModal" header-class="bg-warning text-white">
            <x-slot:title>
                <i class="fa fa-exclamation-triangle me-2"></i>{{ __('messages.warning') }}
            </x-slot>
            <div class="modal-body text-center py-4">
                <i class="fa fa-exclamation-circle fa-3x text-warning mb-3"></i>
                <p class="fs-5" id="warningMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    {{ __('messages.ok') }}
                </button>
            </div>
        </x-modal>

        <x-card body-class="p-4">
            <form action="{{ route('quizzes.store') }}" method="POST">
                @csrf

                {{-- Quiz Info --}}
                <div class="row g-3 mb-4">
                    <x-form-field col="col-md-6" for="name" label-class="form-label fw-bold" error="name" :label="__('messages.name')">
                        <input type="text" name="name" id="name"
                            class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}"
                            required>
                    </x-form-field>

                    <x-form-field col="col-md-6" for="date" label-class="form-label fw-bold" error="date" :label="__('messages.date')">
                        <input type="date" name="date" id="date"
                            class="form-control @error('date') is-invalid @enderror" value="{{ old('date') }}"
                            required>
                    </x-form-field>

                    <x-form-field col="col-md-12" for="competition_id" label-class="form-label fw-bold" error="competition_id" :label="__('messages.competition')">
                        <x-select name="competition_id" id="competition_id"
                            :class="$errors->has('competition_id') ? 'is-invalid' : ''" required>
                            <option value="">{{ __('messages.choose_competition') }}</option>
                            @foreach ($competitions as $competition)
                                <option value="{{ $competition->id }}"
                                    {{ old('competition_id') == $competition->id ? 'selected' : '' }}>
                                    {{ $competition->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>

                    <x-form-field col="col-md-12" for="help" label-class="form-label fw-bold" error="help">
                        <x-slot:label>
                            {{ __('messages.help_url') }} <span class="text-muted">({{ __('messages.optional') }})</span>
                        </x-slot>

                        <input type="url" name="help" id="help"
                            class="form-control @error('help') is-invalid @enderror"
                            value="{{ old('help') }}"
                            placeholder="https://example.com/help">
                        <small class="text-muted">{{ __('messages.help_url_hint') }}</small>
                    </x-form-field>
                </div>

                {{-- Questions Section --}}
                <h4 class="rs-title-lg mb-3">{{ __('messages.questions') }}</h4>
                <div id="questions-section">
                    <div class="question card mb-4 rounded-4 shadow-soft" id="question-0">
                        <div class="card-body">
                            <h5 class="card-title mb-3">{{ __('messages.question') }} 1</h5>

                            <input type="text" name="questions[0][question]" class="form-control mb-3"
                                placeholder="{{ __('messages.enter_question_text') }}" required>

                            <x-form-field col="mb-3" label-class="form-label fw-bold" :label="__('messages.points')">
                                <input type="number" name="questions[0][points]" class="form-control" min="1"
                                    required>
                            </x-form-field>

                            <x-form-field col="mb-2" label-class="form-label fw-bold">
                                <x-slot:label>
                                    {{ __('messages.answers') }}
                                    <span class="badge bg-info ms-2">{{ __('messages.min_2_max_4') }}</span>
                                </x-slot>


                            </x-form-field>

                            <div class="answers-container" data-question-index="0">
                                @for ($i = 1; $i <= 2; $i++)
                                    <div class="answer-row input-group mb-2">
                                        <div class="input-group-text">
                                            <input type="radio" name="questions[0][correct]" value="{{ $i }}"
                                                {{ $i == 1 ? 'required checked' : 'required' }}>
                                        </div>
                                        <input type="text" name="questions[0][answers][{{ $i }}]"
                                            class="form-control answer-input" placeholder="{{ __('messages.answer') }} {{ $i }}" required>
                                        @if ($i > 2)
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-answer-btn" aria-label="{{ __('messages.remove_answer') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                @endfor
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <button type="button" class="btn btn-sm btn-outline-primary add-answer-btn"
                                    data-question-index="0">
                                    <i class="fa fa-plus me-1"></i> {{ __('messages.add_answer') }}
                                </button>

                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    onclick="removeQuestion('question-0')">
                                    <i class="fa fa-trash me-1"></i> {{ __('messages.remove_question') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Add Question --}}
                <button type="button" class="btn btn-outline-primary mb-3" onclick="addQuestion()">
                    <i class="fa fa-plus-circle me-1"></i> {{ __('messages.add_question') }}
                </button>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa fa-save me-1"></i> {{ __('messages.create') }}
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    {{-- JS --}}
    <x-page-script name="quizzes-create" :data="[
        'answer' => __('messages.answer'),
        'question' => __('messages.question'),
        'enterQuestionText' => __('messages.enter_question_text'),
        'answers' => __('messages.answers'),
        'points' => __('messages.points'),
        'min2Max4' => __('messages.min_2_max_4'),
        'addAnswer' => __('messages.add_answer'),
        'removeQuestion' => __('messages.remove_question'),
        'atLeastOneQuestionRequired' => __('messages.at_least_one_question_required'),
        'removeAnswer' => __('messages.remove_answer'),
    ]" />
            </div>
        </div>
    </div>
@endsection
