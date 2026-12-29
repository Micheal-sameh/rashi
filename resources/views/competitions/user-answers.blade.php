@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-4">
        <x-page-header icon="fa-users" :title="__('messages.competitions') . ': ' . $competition->name">
            <x-slot:actions>
                <form method="POST" action="{{ route('competitions.leaderboard.send', array_merge(['id' => $competition->id], request()->only(['user_ids', 'group_id', 'service_id']))) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-download me-1"></i> {{ __('messages.export_leaderboard_pdf') }}
                    </button>
                </form>
                <x-back-button :href="route('competitions.index')" />
            </x-slot>
        </x-page-header>

        <!-- Filter Form -->
        <x-card plain class="mb-4">
            <form method="GET" action="{{ route('competitions.userAnswers', $competition->id) }}" class="row g-3">
                <x-form-field col="col-md-4" for="group_id" :label="__('messages.group')">
                    <x-select name="group_id" id="group_id">
                        <option value="">{{ __('messages.all_groups') }}</option>
                        @foreach(\App\Models\Group::all() as $group)
                            <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>
                @php
                    $services = \App\Models\Service::orderBy('name')->get();
                @endphp
                @if ($services->isNotEmpty())
                    <x-form-field col="col-md-4" for="service_id" :label="__('messages.service')">
                        <x-select name="service_id" id="service_id">
                            <option value="">{{ __('messages.all_services') }}</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" {{ request('service_id') == $service->id ? 'selected' : '' }}>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                @endif
                <x-form-field col="col-md-6" for="user_ids" :label="__('messages.select_users')">
                    <x-select name="user_ids[]" id="user_ids" multiple data-placeholder="{{ __('messages.select_users') }}">
                        @foreach($users as $user)
                            @php
                                $fullUser = \App\Models\User::with('groups', 'services')->find($user->id);
                                $groupIds = $fullUser ? $fullUser->groups->pluck('id')->toArray() : [];
                            @endphp
                            <option value="{{ $user->id }}"
                                data-services="{{ json_encode($fullUser ? $fullUser->services->pluck('id') : []) }}"
                                data-groups="{{ json_encode($groupIds) }}"
                                {{ in_array($user->id, request('user_ids', [])) ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa fa-filter me-1"></i> {{ __('messages.apply_filters') }}
                    </button>
                </div>
            </form>
        </x-card>

        @if ($competition->quizzes->count())
            @foreach ($competition->quizzes as $quiz)
                <x-card plain class="mb-4" :body="false">
                    <div class="card-header rs-title-lg">
                        {{ $quiz->name }} ({{ \Carbon\Carbon::parse($quiz->date)->translatedFormat('d M Y') }})
                    </div>
                    <div class="card-body">
                        @if ($quiz->questions->count())
                            @if(isset($quizStats[$quiz->id]) && count($quizStats[$quiz->id]))
                                <div class="mb-4">
                                    <h6 class="fw-bold">{{ __('messages.user_summary') }}</h6>
                                    <x-responsive-table table-class="table">
                                        <x-slot:head>
                                            <th>{{ __('messages.user') }}</th>
                                            <th>{{ __('messages.total_correct_answers') }}</th>
                                            <th>{{ __('messages.total_points') }}</th>
                                        </x-slot>

                                        @foreach ($quizStats[$quiz->id] as $stat)
                                            <tr>
                                                <td>{{ $stat['name'] }}</td>
                                                <td>{{ $stat['total_correct'] }} / {{ $stat['total_questions'] }}</td>
                                                <td>{{ $stat['total_points'] }}</td>
                                            </tr>
                                        @endforeach
                                    </x-responsive-table>
                                </div>
                            @endif

                            @foreach ($quiz->questions as $question)
                                <div class="mb-4">
                                    <h6 class="fw-bold">{{ $question->question }} ({{ $question->points }} {{ __('messages.points') }})</h6>
                                    @if ($question->userAnswers->count())
                                        <x-responsive-table table-class="table">
                                            <x-slot:head>
                                                <th>{{ __('messages.user') }}</th>
                                                <th>{{ __('messages.answer') }}</th>
                                                <th>{{ __('messages.correct') }}</th>
                                                <th>{{ __('messages.points') }}</th>
                                            </x-slot>

                                            @foreach ($question->userAnswers as $userAnswer)
                                                <tr>
                                                    <td>{{ $userAnswer->user->name }}</td>
                                                    <td>{{ $userAnswer->answer->answer }}</td>
                                                    <td>
                                                        @if($userAnswer->answer->is_correct)
                                                            <span class="badge bg-success"><i class="fa fa-check me-1"></i>{{ __('messages.yes') }}</span>
                                                        @else
                                                            <span class="badge bg-danger"><i class="fa fa-times me-1"></i>{{ __('messages.no') }}</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $userAnswer->points }}</td>
                                                </tr>
                                            @endforeach
                                        </x-responsive-table>
                                    @else
                                        <p class="text-muted">{{ __('messages.no_answers_submitted_yet') }}</p>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted">{{ __('messages.no_questions_in_this_quiz') }}</p>
                        @endif
                    </div>
                </x-card>
            @endforeach
        @else
            <x-notice>{{ __('messages.no_quizzes_in_this_competition') }}</x-notice>
        @endif
    </div>

    @push('scripts')
    <x-page-script name="competitions-user-answers" />
    @endpush
@endsection
