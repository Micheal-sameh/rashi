@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-edit" :title="__('messages.edit_question')" />
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <x-card>
                    <!-- Edit Form -->
                    <form action="{{ route('questions.update', $question->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Hidden Quiz ID -->
                        <input type="hidden" name="quiz_id" value="{{ $question->quiz_id }}">

                        @include('quiz_questions._type_toggle', ['isImage' => $question->hasMedia('question_image')])

                        <!-- Question Text -->
                        <x-form-field col="mb-3 {{ $question->hasMedia('question_image') ? 'd-none' : '' }}" id="text-question-container" for="question">
                            <x-slot:label>
                                <i class="fa fa-question-circle text-info me-1"></i> {{ __('messages.question') }}
                            </x-slot>

                            <input type="text" name="question" id="question" class="form-control form-control-lg"
                                value="{{ old('question', $question->question) }}">
                        </x-form-field>

                        <!-- Question Image -->
                        <x-form-field col="mb-3 {{ !$question->hasMedia('question_image') ? 'd-none' : '' }}" id="image-question-container" for="question_image">
                            <x-slot:label>
                                <i class="fa fa-image text-info me-1"></i> {{ __('messages.question_image') }}
                            </x-slot>

                            @if ($question->hasMedia('question_image'))
                                <div class="mb-2">
                                    <img src="{{ $question->getFirstMediaUrl('question_image') }}" alt="{{ \Illuminate\Support\Str::limit($question->question, 60) }}" class="img-thumbnail" style="max-width: 300px;">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image">
                                        <label class="form-check-label text-danger" for="remove_image">
                                            {{ __('messages.remove_image') }}
                                        </label>
                                    </div>
                                </div>
                            @endif
                            <input type="file" name="question_image" id="question_image" class="form-control"
                                accept="image/*">
                            <small class="text-muted">{{ __('messages.supported_formats') }}: JPG, PNG, GIF</small>
                            <div id="image-preview" class="mt-2"></div>
                        </x-form-field>

                        <!-- Points -->
                        @include('quiz_questions._points_field', ['value' => old('points', $question->points)])

                        <!-- Answers -->
                        <x-card plain class="rounded-4 bg-light border-0 mb-4" body-class="p-4">
                            <h5 class="rs-title-lg mb-3">
                                <i class="fa fa-list-ol me-2"></i> {{ __('messages.answers') }}
                                <span class="badge bg-info ms-2">{{ __('messages.min_2_max_4') }}</span>
                            </h5>

                            <div id="answersContainer">
                                @foreach ($question?->answers as $index => $answer)
                                    @php $i = $index + 1; @endphp
                                    @include('quiz_questions._answer_row', ['i' => $i, 'value' => old("answers.$i", $answer->answer), 'checked' => old('correct', $answer->is_correct) == 1])
                                @endforeach
                            </div>

                            <button type="button" id="addAnswerBtn" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="fa fa-plus me-1"></i> {{ __('messages.add_answer') }}
                            </button>
                        </x-card>

                        @include('quiz_questions._form_scripts', ['initialAnswerCount' => count($question?->answers), 'imageRequired' => false])

                        <!-- Buttons -->
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <x-back-button :href="route('questions.index')" />
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i> {{ __('messages.update') }}
                            </button>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection
