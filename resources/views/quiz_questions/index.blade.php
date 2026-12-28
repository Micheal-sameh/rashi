@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <x-page-header icon="fa-edit" :title="__('messages.questions')" />

        {{-- Dependent Dropdowns --}}
        <x-card class="mb-4" body-class="p-4">
            <div class="row g-3">
                <x-form-field col="col-md-6" for="competition">
                    <x-slot:label>
                        <i class="fa fa-trophy text-warning me-1"></i> {{ __('messages.select_competition') }}
                    </x-slot>

                    <x-select id="competition">
                        <option value="">{{ __('messages.select_competition') }}</option>
                        @foreach ($competitions as $competition)
                            <option value="{{ $competition->id }}"
                                {{ request()->get('competition_id') == $competition->id ? 'selected' : '' }}>
                                {{ $competition->name }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>
                <x-form-field col="col-md-6" for="quiz">
                    <x-slot:label>
                        <i class="fa fa-question-circle text-info me-1"></i> {{ __('messages.select_quiz') }}
                    </x-slot>

                    <x-select id="quiz">
                        <option value="">{{ __('messages.select_quiz') }}</option>
                    </x-select>
                </x-form-field>
            </div>
        </x-card>

        {{-- Create button and Archive filter --}}
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
            <div id="createButtonWrapper" style="display: none;">
                <a id="createQuestionLink" href="#" class="btn btn-primary">
                    <i class="fa fa-plus-circle me-1"></i> {{ __('messages.create_questions') }}
                </a>
            </div>
            <div class="form-check form-switch d-flex align-items-center">
                <input class="form-check-input" type="checkbox" id="archiveFilter"
                    {{ request()->get('archive') == '1' ? 'checked' : '' }}>
                <label class="form-check-label ms-2 mb-0" for="archiveFilter">
                    <i class="fa fa-archive me-1"></i> {{ __('messages.Archive') }}
                </label>
            </div>
        </div>

        @if ($questions->count())
            {{-- Desktop Table --}}
            <x-card class="d-none d-md-block" :body="false">
                <x-responsive-table head-class="table-light">
                    <x-slot:head>
                        <th>{{ __('messages.question') }}</th>
                        <th>{{ __('messages.points') }}</th>
                        @for ($i = 1; $i <= 4; $i++)
                            <th>{{ __('messages.answer') }} {{ $i }}</th>
                        @endfor
                        <th class="text-center">{{ __('messages.actions') }}</th>
                    </x-slot>

                    @foreach ($questions as $question)
                        <tr>
                            <td style="max-width: 250px; word-wrap: break-word; white-space: normal;">
                                @if ($question->hasMedia('question_image'))
                                    <img src="{{ $question->getFirstMediaUrl('question_image') }}"
                                        alt="{{ \Illuminate\Support\Str::limit($question->question, 60) }}"
                                        class="img-thumbnail" style="max-width: 100px;">
                                @else
                                    {{ $question->question }}
                                @endif
                            </td>
                            <td><span class="badge bg-primary">{{ $question->points }}</span></td>
                            @php
                                $answers = $question->answers->toArray();
                                $answersCount = count($answers);
                            @endphp
                            @for ($i = 0; $i < 4; $i++)
                                <td style="max-width: 200px; word-wrap: break-word; white-space: normal;">
                                    @if ($i < $answersCount)
                                        <span class="{{ $answers[$i]['is_correct'] ? 'fw-bold text-success' : '' }}">
                                            {{ $answers[$i]['answer'] }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                            @endfor
                            <td class="text-center">
                                @include('quiz_questions.partials._actions')
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:footer>
                        <div class="d-flex justify-content-center mt-3">
                            {{ $questions->appends(request()->query())->links('pagination::bootstrap-5') }}
                        </div>
                    </x-slot>
                </x-responsive-table>
            </x-card>

            {{-- Mobile Cards --}}
            <div class="d-block d-md-none">
                @foreach ($questions as $question)
                    <x-card class="mb-3" body-class="p-4">
                        @if ($question->hasMedia('question_image'))
                            <img src="{{ $question->getFirstMediaUrl('question_image') }}"
                                alt="{{ \Illuminate\Support\Str::limit($question->question, 60) }}"
                                class="img-fluid rounded mb-2" style="max-width: 100%;">
                        @else
                            <h6 class="rs-title-lg mb-2">{{ $question->question }}</h6>
                        @endif
                        <p class="mb-2">
                            <span class="badge bg-primary">{{ __('messages.points') }}: {{ $question->points }}</span>
                        </p>
                        <ul class="list-group mb-3">
                            @foreach ($question->answers as $index => $answer)
                                <li
                                    class="list-group-item d-flex justify-content-between align-items-center
                                {{ $answer->is_correct ? 'list-group-item-success fw-bold' : '' }}">
                                    {{ __('messages.answer') }} {{ $index + 1 }}: {{ $answer->answer }}
                                    @if ($answer->is_correct)
                                        <i class="fa fa-check text-success"></i>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <div class="d-flex justify-content-end gap-2">
                            @include('quiz_questions.partials._actions')
                        </div>
                    </x-card>
                @endforeach

                <div class="d-flex justify-content-center mt-3">
                    {{ $questions->appends(request()->query())->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @else
            <x-notice>{{ __('messages.no_questions_found') }}</x-notice>
        @endif
    </div>

    <x-page-script name="quiz-questions-index" :data="[
        'selectQuiz' => __('messages.select_quiz'),
        'errorLoadingData' => __('messages.error_loading_data'),
    ]" />
@endsection
