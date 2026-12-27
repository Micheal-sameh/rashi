<div class="answer-row row align-items-center mb-3">
    <div class="col-7">
        <input type="text" name="answers[{{ $i }}]" class="form-control answer-input"
            placeholder="{{ __('messages.answer') }} {{ $i }}" value="{{ $value }}" required>
    </div>
    <div class="col-3 text-end">
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="correct" value="{{ $i }}"
                {{ $checked ? 'checked' : '' }} required>
            <label class="form-check-label fw-bold text-success">
                <i class="fa fa-check-circle me-1"></i> {{ __('messages.correct') }}
            </label>
        </div>
    </div>
    <div class="col-2 text-end">
        @if ($i > 2)
            <button type="button" class="btn btn-sm btn-outline-danger remove-answer" aria-label="{{ __('messages.remove_answer') }}">
                <i class="fa fa-trash"></i>
            </button>
        @endif
    </div>
</div>
