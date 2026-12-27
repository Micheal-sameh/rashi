<a href="{{ route('users.show', $user->id) }}" class="btn btn-sm btn-primary" title="{{ __('messages.view') }}"
    aria-label="{{ __('messages.view') }}: {{ $user->name }}">
    <i class="fa fa-eye" aria-hidden="true"></i>
</a>
