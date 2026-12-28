@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4">
        <x-page-header icon="fa-trophy" :title="__('messages.competitions')" :subtitle="__('messages.manage_all_competitions')">
            <x-slot:actions>
                <a href="{{ route('competitions.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus-circle me-2"></i> {{ __('messages.create_competitions') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Competition Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <x-stat-card icon="fas fa-trophy" tone="warning" :label="__('messages.active_competitions')">{{ $competitionCounts['active'] }}</x-stat-card>
            </div>
            <div class="col-md-4">
                <x-stat-card icon="fas fa-clock" :label="__('messages.pending_competitions')">{{ $competitionCounts['pending'] }}</x-stat-card>
            </div>
            <div class="col-md-4">
                <x-stat-card icon="fas fa-flag-checkered" tone="secondary" :label="__('messages.finished_competitions')">{{ $competitionCounts['finished'] }}</x-stat-card>
            </div>
        </div>

        @if ($competitions->count())
            <!-- Desktop Table View -->
            <x-card class="border-0 d-none d-md-block mb-4" :body="false">
                <x-responsive-table>
                    <x-slot:head>
                        <th><i class="fas fa-flag me-2"></i>{{ __('messages.name') }}</th>
                        <th><i class="fas fa-calendar-start me-2"></i>{{ __('messages.start_at') }}</th>
                        <th><i class="fas fa-calendar-check me-2"></i>{{ __('messages.end_at') }}</th>
                        <th><i class="fas fa-info-circle me-2"></i>{{ __('messages.status') }}</th>
                        <th><i class="fas fa-image me-2"></i>{{ __('messages.image') }}</th>
                        <th class="text-center"><i class="fas fa-cog me-2"></i>{{ __('messages.actions') }}</th>
                    </x-slot>

                    @foreach ($competitions as $competition)
                        @php
                            $btnClasses = [
                                App\Enums\CompetitionStatus::PENDING => 'btn-primary',
                                App\Enums\CompetitionStatus::ACTIVE => 'btn-warning',
                                App\Enums\CompetitionStatus::FINISHED => 'btn-info',
                                App\Enums\CompetitionStatus::CANCELLED => 'btn-danger',
                            ];
                            $btnClass = $btnClasses[$competition->status] ?? 'btn-secondary';
                        @endphp
                        <tr>
                            <td class="fw-semibold">
                                <i class="fas fa-trophy text-primary me-2"></i>{{ $competition->name }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    {{ \Carbon\Carbon::parse($competition->start_at)->translatedFormat('d M Y') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    {{ \Carbon\Carbon::parse($competition->end_at)->translatedFormat('d M Y') }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('competitions.changeStatus', $competition->id) }}"
                                    method="POST" class="status-form d-inline" data-id="{{ $competition->id }}">
                                    @csrf
                                    @method('put')
                                    <button type="submit" class="btn btn-sm {{ $btnClass }}">
                                        {{ App\Enums\CompetitionStatus::getStringValue($competition->status) }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                @if ($competition->hasMedia('competitions_images'))
                                    <button type="button" class="image-trigger" data-preview="{{ $competition->getFirstMediaUrl('competitions_images') }}"
                                        data-preview-title="{{ $competition->name }}" aria-label="{{ __('messages.view') }}: {{ $competition->name }}">
                                        <img src="{{ $competition->getFirstMediaUrl('competitions_images') }}" alt="" class="rounded-3 shadow-sm zoomable-image"
                                            style="width: 70px; height: 70px; object-fit: cover;">
                                    </button>
                                @else
                                    <div class="text-center p-3 bg-light rounded-3">
                                        <i class="fas fa-image text-muted"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('competitions.edit', $competition->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="{{ __('messages.edit') }}">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <a href="{{ route('competitions.export', $competition->id) }}"
                                        class="btn btn-sm btn-outline-info"
                                        title="{{ __('messages.export_competition') }}">
                                        <i class="fa fa-download"></i>
                                    </a>
                                    <a href="{{ route('competitions.quizzesFlowchart', $competition->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="{{ __('messages.quiz_flowchart_report') }}">
                                        <i class="fa fa-project-diagram"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                        title="{{ __('messages.upload_quizzes') }}"
                                        onclick="openUploadModal({{ $competition->id }}, @js($competition->name))">
                                        <i class="fa fa-file-excel"></i>
                                    </button>
                                    <a href="{{ route('competitions.userAnswers', $competition->id) }}"
                                        class="btn btn-sm btn-outline-info"
                                        title="{{ __('messages.user_answers') }}">
                                        <i class="fa fa-users"></i>
                                    </a>
                                    <form action="{{ route('competitions.setActive', $competition->id) }}"
                                        method="POST" class="d-inline">
                                        @csrf
                                        @method('put')
                                        <button type="submit" class="btn btn-sm btn-outline-success"
                                            data-confirm="{{ __('messages.confirm_set_active_competition', ['name' => $competition->name]) }}"
                                            data-confirm-label="{{ __('messages.set_active') }}"
                                            data-confirm-style="btn-success"
                                            title="{{ __('messages.set_active') }}">
                                            <i class="fa fa-play"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('competitions.cancel', $competition->id) }}"
                                        method="POST" class="d-inline">
                                        @csrf
                                        @method('put')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                            data-confirm="{{ __('messages.confirm_cancel_competition', ['name' => $competition->name]) }}"
                                            data-confirm-title="{{ __('messages.cancel_competition') }}"
                                            data-confirm-label="{{ __('messages.cancel_competition') }}"
                                            data-confirm-dismiss="{{ __('messages.back') }}"
                                            title="{{ __('messages.cancel_competition') }}">
                                            <i class="fa fa-ban"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-responsive-table>

                @if ($competitions->hasPages())
                    <div class="card-footer bg-white border-0 d-flex justify-content-center py-3">
                        {{ $competitions->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </x-card>

            {{-- Mobile Cards --}}
            <div class="d-md-none">
                @foreach ($competitions as $competition)
                    @php
                        $btnClasses = [
                            App\Enums\CompetitionStatus::PENDING => 'btn-primary',
                            App\Enums\CompetitionStatus::ACTIVE => 'btn-warning',
                            App\Enums\CompetitionStatus::FINISHED => 'btn-info',
                            App\Enums\CompetitionStatus::CANCELLED => 'btn-danger',
                        ];
                        $btnClass = $btnClasses[$competition->status] ?? 'btn-secondary';
                    @endphp

                    <x-card class="mb-3 border-0 hover-lift">
                        <div class="d-flex align-items-start mb-3">
                            @if ($competition->hasMedia('competitions_images'))
                                <button type="button" class="image-trigger me-3" data-preview="{{ $competition->getFirstMediaUrl('competitions_images') }}"
                                    data-preview-title="{{ $competition->name }}" aria-label="{{ __('messages.view') }}: {{ $competition->name }}">
                                    <img src="{{ $competition->getFirstMediaUrl('competitions_images') }}" alt="" class="rounded-3 shadow-sm zoomable-image"
                                        style="width: 80px; height: 80px; object-fit: cover;">
                                </button>
                            @endif
                            <div class="flex-grow-1">
                                <h5 class="mb-1 fw-bold text-primary">
                                    <i class="fas fa-trophy me-1"></i>{{ $competition->name }}
                                </h5>
                                <form action="{{ route('competitions.changeStatus', $competition->id) }}"
                                    method="POST"
                                    class="status-form d-inline" data-id="{{ $competition->id }}">
                                    @csrf
                                    @method('put')
                                    <button type="submit" class="btn btn-sm {{ $btnClass }}">
                                        {{ App\Enums\CompetitionStatus::getStringValue($competition->status) }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="mb-3">
                            <p class="mb-1">
                                <i class="fas fa-calendar-start text-primary me-2"></i>
                                <strong>{{ __('messages.start_at') }}:</strong>
                                {{ \Carbon\Carbon::parse($competition->start_at)->translatedFormat('d M Y') }}
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-calendar-check text-success me-2"></i>
                                <strong>{{ __('messages.end_at') }}:</strong>
                                {{ \Carbon\Carbon::parse($competition->end_at)->translatedFormat('d M Y') }}
                            </p>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('competitions.edit', $competition->id) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-edit me-1"></i>{{ __('messages.edit') }}
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-success"
                                onclick="openUploadModal({{ $competition->id }}, @js($competition->name))">
                                <i class="fa fa-file-excel me-1"></i>{{ __('messages.upload') }}
                            </button>
                            <a href="{{ route('competitions.quizzesFlowchart', $competition->id) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-project-diagram me-1"></i>{{ __('messages.report') }}
                            </a>
                            <a href="{{ route('competitions.userAnswers', $competition->id) }}"
                                class="btn btn-sm btn-outline-info">
                                <i class="fa fa-users me-1"></i>{{ __('messages.answers') }}
                            </a>
                        </div>
                    </x-card>
                @endforeach

                @if ($competitions->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $competitions->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        @else
            <!-- Empty State -->
            <x-card class="border-0" body-class="text-center py-5">
                <x-empty-state icon="fa-trophy" :title="__('messages.no_competitions')">
                    {{ __('messages.create_first_competition') }}
                    <x-slot:action>
                        <a href="{{ route('competitions.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-2" aria-hidden="true"></i>{{ __('messages.create_competition') }}
                        </a>
                    </x-slot>
                </x-empty-state>
            </x-card>
        @endif
    </div>

    <x-image-viewer />

    <!-- Upload Quizzes Modal -->
    <x-modal id="uploadQuizzesModal" size="modal-lg" content-class="rounded-4 border-0 shadow-lg" header-class="bg-primary text-white">
        <x-slot:title>
            <i class="fa fa-file-excel me-2"></i>{{ __('messages.upload_quizzes_excel') }}
        </x-slot>
        <form id="uploadQuizzesForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body p-4">
                <div class="alert alert-info rounded-3 mb-4">
                    <i class="fas fa-info-circle me-2"></i>
                    {{ __('messages.uploading_for') }} <strong id="competitionName"></strong>
                </div>

                <x-form-field col="mb-4" for="quiz_file" label-class="form-label fw-semibold">
                    <x-slot:label>
                        <i class="fas fa-file me-2"></i>{{ __('messages.select_excel_file') }}
                    </x-slot>

                    <input type="file" name="file" id="quiz_file"
                        class="form-control form-control-lg"
                        accept=".xlsx,.xls,.csv" required>
                    <small class="text-muted">
                        <i class="fas fa-check-circle me-1"></i>
                        {{ __('messages.accepted_formats') }}: .xlsx, .xls, .csv ({{ __('messages.max_file_size_10mb') }})
                    </small>
                </x-form-field>

                <!-- Excel Format Guide -->
                <x-card plain class="bg-light border-0 rounded-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-primary mb-0">
                            <i class="fa fa-table me-2"></i>{{ __('messages.excel_format_guide') }}
                        </h6>
                        <a href="{{ route('competitions.downloadExampleExcel') }}"
                           class="btn btn-primary btn-sm">
                            <i class="fa fa-download me-1"></i>{{ __('messages.download_template') }}
                        </a>
                    </div>
                    <ul class="mb-0 small">
                        <li class="mb-2">
                            <strong>{{ __('messages.required_columns') }}:</strong>
                            quiz_name, date, question, points, answer_1, answer_2, answer_3, answer_4, correct
                        </li>
                        <li class="mb-2">
                            <strong>{{ __('messages.date_format') }}:</strong> {{ __('messages.date_format_hint') }}
                        </li>
                        <li class="mb-2">
                            <strong>{{ __('messages.correct_answer') }}:</strong> {{ __('messages.correct_answer_hint') }}
                        </li>
                        <li>
                            <strong>{{ __('messages.grouping') }}:</strong> {{ __('messages.grouping_hint') }}
                        </li>
                    </ul>
                </x-card>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times me-2"></i>{{ __('messages.cancel') }}
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fa fa-upload me-2"></i>{{ __('messages.upload') }}
                </button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <x-page-script name="competitions-index" :data="[
        'errorUpdatingStatus' => __('messages.error_updating_status'),
        'uploading' => __('messages.uploading'),
        'uploadError' => __('messages.upload_error'),
    ]" />
    @endpush
@endsection
