@extends('layouts.auth')

@section('title', __('messages.forgot_password_title'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="text-center mb-4">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;border-radius:var(--radius-input);background:var(--color-primary-soft);color:var(--color-primary);">
                <i class="bi bi-key fs-5"></i>
            </div>
            <h4 class="fw-bold mb-1">{{ __('messages.forgot_password_title') }}</h4>
            <p class="text-muted small mb-0">{{ __('messages.forgot_password_description') }}</p>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('messages.email_address') }}</label>
            <input id="email" type="email" name="email" required autofocus
                class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">

            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary">{{ __('messages.send_password_reset_link') }}</button>
        </div>

        <div class="text-center">
            <a href="{{ route('loginPage') }}" class="text-decoration-none small fw-semibold">{{ __('messages.back_to_login') }}</a>
        </div>
    </form>
@endsection
