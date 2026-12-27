@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <x-page-header icon="fa-question-circle" :title="__('messages.create_quiz')">
                    <x-slot:actions>
                        <a href="{{ route('quizzes.index') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left me-1"></i> {{ __('messages.back') }}
                        </a>
                    </x-slot>
                </x-page-header>

        <!-- Warning Modal -->
        <div class="modal fade" id="warningModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-white">
                        <h5 class="modal-title">
                            <i class="fa fa-exclamation-triangle me-2"></i>{{ __('messages.warning') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <i class="fa fa-exclamation-circle fa-3x text-warning mb-3"></i>
                        <p class="fs-5" id="warningMessage"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            {{ __('messages.ok') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card rounded-4 shadow-soft">
            <div class="card-body p-4">
                <form action="{{ route('quizzes.store') }}" method="POST">
                    @csrf

                    {{-- Quiz Info --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-bold">{{ __('messages.name') }}</label>
                            <input type="text" name="name" id="name"
                                class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}"
                                required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="date" class="form-label fw-bold">{{ __('messages.date') }}</label>
                            <input type="date" name="date" id="date"
                                class="form-control @error('date') is-invalid @enderror" value="{{ old('date') }}"
                                required>
                            @error('date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-12">
                            <label for="competition_id" class="form-label fw-bold">{{ __('messages.competition') }}</label>
                            <select name="competition_id" id="competition_id"
                                class="form-select @error('competition_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.choose_competition') }}</option>
                                @foreach ($competitions as $competition)
                                    <option value="{{ $competition->id }}"
                                        {{ old('competition_id') == $competition->id ? 'selected' : '' }}>
                                        {{ $competition->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('competition_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-12">
                            <label for="help" class="form-label fw-bold">{{ __('messages.help_url') }} <span class="text-muted">({{ __('messages.optional') }})</span></label>
                            <input type="url" name="help" id="help"
                                class="form-control @error('help') is-invalid @enderror"
                                value="{{ old('help') }}"
                                placeholder="https://example.com/help">
                            <small class="text-muted">{{ __('messages.help_url_hint') }}</small>
                            @error('help')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Questions Section --}}
                    <h4 class="rs-title-lg mb-3">{{ __('messages.questions') }}</h4>
                    <div id="questions-section">
                        <div class="question card mb-4 rounded-4 shadow-soft" id="question-0">
                            <div class="card-body">
                                <h5 class="card-title mb-3">{{ __('messages.question') }} 1</h5>

                                <input type="text" name="questions[0][question]" class="form-control mb-3"
                                    placeholder="{{ __('messages.enter_question_text') }}" required>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">{{ __('messages.points') }}</label>
                                    <input type="number" name="questions[0][points]" class="form-control" min="1"
                                        required>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label fw-bold">
                                        {{ __('messages.answers') }}
                                        <span class="badge bg-info ms-2">{{ __('messages.min_2_max_4') }}</span>
                                    </label>
                                </div>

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
            </div>
        </div>
    </div>

    {{-- JS --}}
    <script>
        let questionIndex = 1;
        const maxAnswers = 4;
        const minAnswers = 2;

        function addQuestion() {
            const section = document.getElementById('questions-section');
            const questionId = `question-${questionIndex}`;

            let answersHTML = '';
            for (let i = 1; i <= 2; i++) {
                answersHTML += `
                <div class="answer-row input-group mb-2">
                    <div class="input-group-text">
                        <input type="radio" name="questions[${questionIndex}][correct]" value="${i}" ${i === 1 ? 'checked' : ''} required>
                    </div>
                    <input type="text" name="questions[${questionIndex}][answers][${i}]" class="form-control answer-input" placeholder="{{ __('messages.answer') }} ${i}" required>
                </div>
            `;
            }

            const questionHTML = `
            <div class="question card mb-4 rounded-4 shadow-soft" id="${questionId}">
                <div class="card-body">
                    <h5 class="card-title mb-3">{{ __('messages.question') }} ${questionIndex + 1}</h5>

                    <input type="text" name="questions[${questionIndex}][question]"
                           class="form-control mb-3" placeholder="{{ __('messages.enter_question_text') }}" required>

                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('messages.points') }}</label>
                        <input type="number" name="questions[${questionIndex}][points]" class="form-control" min="1" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold">
                            {{ __('messages.answers') }}
                            <span class="badge bg-info ms-2">{{ __('messages.min_2_max_4') }}</span>
                        </label>
                    </div>

                    <div class="answers-container" data-question-index="${questionIndex}">
                        ${answersHTML}
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-primary add-answer-btn mb-2" data-question-index="${questionIndex}">
                        <i class="fa fa-plus me-1"></i> {{ __('messages.add_answer') }}
                    </button>

                    <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="removeQuestion('${questionId}')">
                        <i class="fa fa-trash me-1"></i> {{ __('messages.remove_question') }}
                    </button>
                </div>
            </div>
        `;

            section.insertAdjacentHTML('beforeend', questionHTML);
            questionIndex++;
        }

        function removeQuestion(id) {
            const section = document.getElementById('questions-section');
            const questionCount = section.querySelectorAll('.question').length;

            // Prevent removing the last question
            if (questionCount <= 1) {
                showWarning("{{ __('messages.at_least_one_question_required') }}");
                return;
            }

            const questionDiv = document.getElementById(id);
            if (questionDiv) {
                questionDiv.remove();
            }
        }

        function showWarning(message) {
            document.getElementById('warningMessage').textContent = message;
            const modal = new bootstrap.Modal(document.getElementById('warningModal'));
            modal.show();
        }

        // Handle adding answers
        document.addEventListener('click', function(e) {
            if (e.target.closest('.add-answer-btn')) {
                const btn = e.target.closest('.add-answer-btn');
                const questionIndex = btn.getAttribute('data-question-index');
                const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
                const currentCount = container.querySelectorAll('.answer-row').length;

                if (currentCount < maxAnswers) {
                    const newIndex = currentCount + 1;
                    const answerHTML = `
                        <div class="answer-row input-group mb-2">
                            <div class="input-group-text">
                                <input type="radio" name="questions[${questionIndex}][correct]" value="${newIndex}" required>
                            </div>
                            <input type="text" name="questions[${questionIndex}][answers][${newIndex}]" class="form-control answer-input" placeholder="{{ __('messages.answer') }} ${newIndex}" required>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-answer-btn" aria-label="{{ __('messages.remove_answer') }}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    `;
                    container.insertAdjacentHTML('beforeend', answerHTML);
                    updateAddButtonState(questionIndex);
                }
            }

            // Handle removing answers
            if (e.target.closest('.remove-answer-btn')) {
                const row = e.target.closest('.answer-row');
                const container = row.closest('.answers-container');
                const questionIndex = container.getAttribute('data-question-index');
                const currentCount = container.querySelectorAll('.answer-row').length;

                if (currentCount > minAnswers) {
                    row.remove();
                    reindexAnswers(questionIndex);
                    updateAddButtonState(questionIndex);
                }
            }
        });

        function reindexAnswers(questionIndex) {
            const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
            const rows = container.querySelectorAll('.answer-row');

            rows.forEach((row, index) => {
                const newIndex = index + 1;
                const input = row.querySelector('.answer-input');
                const radio = row.querySelector('input[type="radio"]');

                input.name = `questions[${questionIndex}][answers][${newIndex}]`;
                input.placeholder = `{{ __('messages.answer') }} ${newIndex}`;
                radio.value = newIndex;

                // Remove existing remove buttons
                const existingBtn = row.querySelector('.remove-answer-btn');
                if (existingBtn) {
                    existingBtn.remove();
                }

                // Add remove button only if more than minAnswers and not first 2
                if (rows.length > minAnswers && newIndex > minAnswers) {
                    if (!row.querySelector('.remove-answer-btn')) {
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'btn btn-outline-danger btn-sm remove-answer-btn';
                        removeBtn.innerHTML = '<i class="fa fa-trash"></i>';
                        removeBtn.setAttribute('aria-label', @json(__('messages.remove_answer')));
                        row.appendChild(removeBtn);
                    }
                }
            });
        }

        function updateAddButtonState(questionIndex) {
            const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
            const btn = document.querySelector(`.add-answer-btn[data-question-index="${questionIndex}"]`);
            const currentCount = container.querySelectorAll('.answer-row').length;

            if (currentCount >= maxAnswers) {
                btn.disabled = true;
                btn.classList.add('disabled');
            } else {
                btn.disabled = false;
                btn.classList.remove('disabled');
            }
        }
    </script>
            </div>
        </div>
    </div>
@endsection
