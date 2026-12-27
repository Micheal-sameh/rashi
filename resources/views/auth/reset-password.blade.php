@extends('layouts.auth')

@section('title', __('messages.reset_password_title'))

@push('styles')
    <style>
        .btn-outline-secondary {
            border-radius: var(--radius-input);
            border-color: var(--color-outline-variant);
            color: var(--color-outline);
        }

        .btn-outline-secondary:hover {
            background: var(--color-primary-soft);
            border-color: var(--color-outline);
            color: var(--color-on-surface);
        }
    </style>
@endpush

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <div class="text-center mb-4">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;border-radius:var(--radius-input);background:var(--color-primary-soft);color:var(--color-primary);">
                <i class="bi bi-shield-lock fs-5"></i>
            </div>
            <h4 class="fw-bold mb-1">{{ __('messages.reset_password_title') }}</h4>
            <p class="text-muted small mb-0">{{ __('messages.reset_password_description') }}</p>
        </div>

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('messages.email_address') }}</label>
            <input id="email" type="email" name="email" required autofocus
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $request->email) }}">

            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        @foreach ([
            ['id' => 'password', 'label' => 'messages.new_password', 'toggle' => 'togglePassword'],
            ['id' => 'password_confirmation', 'label' => 'messages.confirm_new_password', 'toggle' => 'toggleConfirmPassword'],
        ] as $field)
            <div class="mb-3">
                <label for="{{ $field['id'] }}" class="form-label">{{ __($field['label']) }}</label>
                <div class="input-group">
                    <input id="{{ $field['id'] }}" type="password" name="{{ $field['id'] }}" required
                        class="form-control @error($field['id']) is-invalid @enderror">
                    <button class="btn btn-outline-secondary js-toggle-password" type="button" id="{{ $field['toggle'] }}"
                        data-target="{{ $field['id'] }}" aria-label="{{ __('messages.toggle_password') }}">
                        <i class="bi bi-eye"></i>
                    </button>
                    @error($field['id'])
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        @endforeach

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary">{{ __('messages.reset_password_button') }}</button>
        </div>

        <div class="text-center">
            <a href="{{ route('loginPage') }}" class="text-decoration-none small fw-semibold">{{ __('messages.back_to_login') }}</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.js-toggle-password').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                const icon = this.querySelector('i');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            });
        });
    </script>
@endpush
