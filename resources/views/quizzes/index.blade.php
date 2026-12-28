@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <x-page-header icon="fa-question-circle" :title="__('messages.quizzes')">
            <x-slot:actions>
                <a href="{{ route('quizzes.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus-circle me-1"></i> {{ __('messages.create_quizzes') }}
                </a>
            </x-slot>
        </x-page-header>

        {{-- Search Filters --}}
        <x-card class="mb-4" body-class="p-4">
            <form action="{{ route('quizzes.index') }}" method="GET">
                <div class="row g-3">
                    <x-form-field col="col-md-5" for="competition_id" :label="__('messages.competition')">
                        <x-select name="competition_id" id="competition_id">
                            <option value="">{{ __('messages.all') }}</option>
                            @foreach ($competitions as $competition)
                                <option value="{{ $competition->id }}"
                                    {{ request('competition_id') == $competition->id ? 'selected' : '' }}>
                                    {{ $competition->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                    <x-form-field col="col-md-5" for="search" :label="__('messages.search')">
                        <input type="text" name="search" id="search" class="form-control"
                            placeholder="{{ __('messages.search_quiz_name') }}"
                            value="{{ request('search') }}">
                    </x-form-field>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search me-1"></i> {{ __('messages.search') }}
                        </button>
                        <a href="{{ route('quizzes.index') }}" class="btn btn-secondary" aria-label="{{ __('messages.reset_filters') }}">
                            <i class="fa fa-redo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </x-card>

        @if ($quizzes->count())
            {{-- Desktop Table --}}
            <x-card class="d-none d-md-block" :body="false">
                <x-responsive-table>
                    <x-slot:head>
                        <th>{{ __('messages.name') }}</th>
                        <th>{{ __('messages.competition') }}</th>
                        <th>{{ __('messages.help') }}</th>
                        <th>{{ __('messages.date') }}</th>
                        <th class="text-center">{{ __('messages.actions') }}</th>
                    </x-slot>

                    @foreach ($quizzes as $quiz)
                        <tr>
                            <td class="fw-semibold">{{ $quiz->name }}</td>
                            <td>{{ $quiz->competition->name ?? '-' }}</td>
                            <td>
                                @if ($quiz->help)
                                    <a href="{{ $quiz->help }}" class="badge bg-info text-decoration-none" target="_blank">{{ __('messages.help') }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($quiz->date)->translatedFormat('d M Y') }}</td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('quizzes.edit', $quiz->id) }}"
                                        class="btn btn-sm btn-outline-primary" title="{{ __('messages.edit') }}">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <form action="{{ route('quizzes.delete', $quiz->id) }}" method="POST"
                                        class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="delete-modal"
                                            data-message="{{ __('messages.confirm_delete_quiz', ['name' => $quiz->name]) }}"
                                            title="{{ __('messages.delete') }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('questions.create', ['quiz_id' => $quiz->id]) }}"
                                        class="btn btn-sm btn-outline-success"
                                        title="{{ __('messages.create_question') }}">
                                        <i class="fa fa-plus"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-responsive-table>

                @if ($quizzes->hasPages())
                    <div class="card-footer d-flex justify-content-center bg-white">
                        {{ $quizzes->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </x-card>

            {{-- Mobile Cards --}}
            <div class="d-md-none">
                @foreach ($quizzes as $quiz)
                    <x-card class="mb-3">
                        <h5 class="rs-title-lg mb-2">{{ $quiz->name }}</h5>
                        <p class="mb-1"><strong>{{ __('messages.competition') }}:</strong>
                            {{ $quiz->competition->name ?? '-' }}</p>
                        <p class="mb-3"><strong>{{ __('messages.date') }}:</strong>
                            {{ \Carbon\Carbon::parse($quiz->date)->translatedFormat('d M Y') }}</p>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('quizzes.edit', $quiz->id) }}" class="btn btn-sm btn-outline-primary" aria-label="{{ __('messages.edit') }}">
                                <i class="fa fa-edit"></i>
                            </a>
                            <form action="{{ route('quizzes.delete', $quiz->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="delete-modal"
                                    data-message="{{ __('messages.confirm_delete_quiz', ['name' => $quiz->name]) }}"
                                    aria-label="{{ __('messages.delete') }}">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                            <a href="{{ route('questions.create', ['quiz_id' => $quiz->id]) }}"
                                class="btn btn-sm btn-outline-success" aria-label="{{ __('messages.create_question') }}">
                                <i class="fa fa-plus"></i>
                            </a>
                        </div>
                    </x-card>
                @endforeach

                @if ($quizzes->hasPages())
                    <div class="d-flex justify-content-center">
                        {{ $quizzes->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        @else
            <x-notice>{{ __('messages.no_quizzes_found') }}</x-notice>
        @endif
    </div>

@endsection
