{{-- Edit / delete buttons for a quiz question (desktop table cell and mobile card). --}}
<a href="{{ route('questions.edit', $question->id) }}"
    class="btn btn-sm btn-outline-primary">
    <i class="fa fa-edit"></i>
</a>
<form action="{{ route('questions.delete', $question->id) }}" method="POST"
    class="d-inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger"
        data-bs-toggle="delete-modal"
        data-message="{{ __('messages.confirm_delete_question') }}">
        <i class="fa fa-trash"></i>
    </button>
</form>
