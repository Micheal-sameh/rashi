{{-- The two everyday actions stay visible; the rest sit in a labelled menu. --}}
<div class="row-actions d-inline-flex align-items-center gap-2">
    <a href="{{ route('competitions.userAnswers', $competition->id) }}" class="btn btn-sm btn-secondary">
        <i class="fa fa-users me-1" aria-hidden="true"></i> {{ __('messages.answers') }}
    </a>
    <a href="{{ route('competitions.edit', $competition->id) }}" class="btn btn-sm btn-secondary">
        <i class="fa fa-edit me-1" aria-hidden="true"></i> {{ __('messages.edit') }}
    </a>

    <div class="dropdown">
        {{-- Fixed positioning keeps the menu from being clipped by the scrolling table. --}}
        <button type="button" class="btn btn-sm btn-secondary action-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'
            aria-expanded="false" title="{{ __('messages.actions') }}" aria-label="{{ __('messages.actions') }}: {{ $competition->name }}">
            <i class="fa fa-ellipsis-h" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end action-menu">
            <li>
                <button type="button" class="dropdown-item" onclick="openUploadModal({{ $competition->id }}, @js($competition->name))">
                    <i class="fa fa-file-excel tone-green" aria-hidden="true"></i>{{ __('messages.upload_quizzes') }}
                </button>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('competitions.quizzesFlowchart', $competition->id) }}">
                    <i class="fa fa-project-diagram tone-purple" aria-hidden="true"></i>{{ __('messages.quiz_flowchart_report') }}
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('competitions.export', $competition->id) }}">
                    <i class="fa fa-download tone-blue" aria-hidden="true"></i>{{ __('messages.export_competition') }}
                </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form action="{{ route('competitions.setActive', $competition->id) }}" method="POST">
                    @csrf
                    @method('put')
                    <button type="submit" class="dropdown-item"
                        data-confirm="{{ __('messages.confirm_set_active_competition', ['name' => $competition->name]) }}"
                        data-confirm-label="{{ __('messages.set_active') }}"
                        data-confirm-style="btn-success">
                        <i class="fa fa-play tone-amber" aria-hidden="true"></i>{{ __('messages.set_active') }}
                    </button>
                </form>
            </li>
            <li>
                <form action="{{ route('competitions.cancel', $competition->id) }}" method="POST">
                    @csrf
                    @method('put')
                    <button type="submit" class="dropdown-item text-danger"
                        data-confirm="{{ __('messages.confirm_cancel_competition', ['name' => $competition->name]) }}"
                        data-confirm-title="{{ __('messages.cancel_competition') }}"
                        data-confirm-label="{{ __('messages.cancel_competition') }}"
                        data-confirm-dismiss="{{ __('messages.back') }}">
                        <i class="fa fa-ban tone-red" aria-hidden="true"></i>{{ __('messages.cancel_competition') }}
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>
