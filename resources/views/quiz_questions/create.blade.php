@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-plus-circle" :title="__('messages.create_questions')" />
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <div class="card rounded-4 shadow-soft">
            <div class="card-body">

                <!-- Alerts -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fa fa-check-circle me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fa fa-exclamation-circle me-2"></i>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('questions.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="quiz_id" value="{{ $quiz_id }}">

                    <!-- Question Type Toggle -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fa fa-image text-primary me-1"></i> {{ __('messages.question_type') }}
                        </label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="question_type" id="text_type" value="text" checked>
                            <label class="btn btn-outline-primary" for="text_type">
                                <i class="fa fa-font me-1"></i> Text
                            </label>
                            <input type="radio" class="btn-check" name="question_type" id="image_type" value="image">
                            <label class="btn btn-outline-primary" for="image_type">
                                <i class="fa fa-image me-1"></i> Image
                            </label>
                        </div>
                    </div>

                    <!-- Question Text -->
                    <div class="mb-3" id="text-question-container">
                        <label for="question" class="form-label">
                            <i class="fa fa-question-circle text-info me-1"></i> {{ __('messages.question') }}
                        </label>
                        <input type="text" name="question" id="question" class="form-control form-control-lg"
                            value="{{ old('question') }}">
                    </div>

                    <!-- Question Image -->
                    <div class="mb-3 d-none" id="image-question-container">
                        <label for="question_image" class="form-label">
                            <i class="fa fa-image text-info me-1"></i> {{ __('messages.question_image') }}
                        </label>
                        <input type="file" name="question_image" id="question_image" class="form-control"
                            accept="image/*">
                        <small class="text-muted">{{ __('messages.supported_formats') }}: JPG, PNG, GIF</small>
                        <div id="image-preview" class="mt-2"></div>
                    </div>

                    <!-- Points -->
                    <div class="mb-4">
                        <label for="points" class="form-label">
                            <i class="fa fa-star text-warning me-1"></i> {{ __('messages.points') }}
                        </label>
                        <input type="number" name="points" id="points" class="form-control" value="{{ old('points') }}"
                            min="1" required>
                    </div>

                    <!-- Answers -->
                    <div class="card rounded-4 bg-light border-0 mb-4">
                        <div class="card-body p-4">
                            <h5 class="rs-title-lg mb-3">
                                <i class="fa fa-list-ol me-2"></i> {{ __('messages.answers') }}
                                <span class="badge bg-info ms-2">{{ __('messages.min_2_max_4') }}</span>
                            </h5>

                            <div id="answersContainer">
                                @for ($i = 1; $i <= 2; $i++)
                                    <div class="answer-row row align-items-center mb-3">
                                        <div class="col-7">
                                            <input type="text" name="answers[{{ $i }}]"
                                                class="form-control answer-input"
                                                placeholder="{{ __('messages.answer') }} {{ $i }}"
                                                value="{{ old("answers.$i") }}" required>
                                        </div>
                                        <div class="col-3 text-end">
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="correct"
                                                    value="{{ $i }}"
                                                    {{ old('correct') == $i ? 'checked' : ($i == 1 ? 'checked' : '') }} required>
                                                <label class="form-check-label fw-bold text-success">
                                                    <i class="fa fa-check-circle me-1"></i> {{ __('messages.correct') }}
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">
                                            @if ($i > 2)
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-answer">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endfor
                            </div>

                            <button type="button" id="addAnswerBtn" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="fa fa-plus me-1"></i> {{ __('messages.add_answer') }}
                            </button>
                        </div>
                    </div>

                    @include('quiz_questions._form_scripts', ['initialAnswerCount' => 2, 'imageRequired' => true])

                    <!-- Buttons -->
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <a href="{{ route('questions.index') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left me-1"></i> {{ __('messages.back') }}
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i> {{ __('messages.save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
            </div>
        </div>
    </div>
@endsection
