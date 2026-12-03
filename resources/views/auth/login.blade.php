@extends('layouts.auth')

{{-- The login page is always shown in the light (day) theme. --}}
@section('light_only', '1')

@section('brand_subtitle', __('messages.auth_subtitle'))

@push('styles')
    <style>
        :root {
            --color-surface-container: #f8f9fd;
        }

        .form-control {
            background: var(--color-surface-container);
            font-size: 0.95rem;
        }

        .form-control::placeholder {
            color: var(--color-outline);
        }

        .btn {
            transition: transform 0.1s ease, background 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .btn-primary {
            font-size: 0.95rem;
        }

        .btn-primary:focus {
            background: var(--color-primary-container);
            color: var(--color-on-primary);
            box-shadow: 0 4px 12px -2px rgba(90, 61, 240, 0.35);
        }

        .btn-outline-secondary {
            border-radius: var(--radius-input);
            border: 1px solid var(--color-outline-variant);
            color: var(--color-on-surface-variant);
            background: transparent;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .btn-outline-secondary:hover {
            background: var(--color-surface-container);
            border-color: var(--color-outline);
            color: var(--color-on-surface);
        }

        .form-check-input:checked {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .form-check-input:focus {
            box-shadow: 0 0 0 3px var(--color-primary-soft);
            border-color: var(--color-primary);
        }

        .form-check-label {
            color: var(--color-on-surface-variant);
            font-size: 0.88rem;
        }

        .lang-switcher-fixed {
            position: fixed;
            top: 20px;
            inset-inline-end: 20px;
            z-index: 10;
        }

        .lang-switcher-fixed .btn {
            border-radius: var(--radius-btn);
            border: 1px solid var(--color-outline-variant);
            background: var(--color-surface-container-lowest);
            color: var(--color-on-surface-variant);
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 0.03em;
        }

        .dropdown-menu {
            background: var(--color-surface-container-lowest);
            border: 1px solid var(--color-outline-variant);
            box-shadow: var(--shadow-1);
            border-radius: var(--radius-input);
        }

        .dropdown-item {
            color: var(--color-on-surface-variant);
            font-size: 0.88rem;
        }

        .dropdown-item.active,
        .dropdown-item:active {
            background: var(--color-primary-soft);
            color: var(--color-primary);
        }

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 1.75rem 0 1.25rem;
            color: var(--color-outline);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--color-outline-variant);
        }

        .dev-login-panel {
            background: var(--color-surface-container);
            border: 1px dashed var(--color-outline-variant);
            border-radius: var(--radius-input);
            padding: 1.25rem;
        }

        .dev-login-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--color-on-surface-variant);
            background: var(--color-outline-variant);
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
            margin-bottom: 0.9rem;
        }
    </style>
@endpush

@section('before_container')
    <div class="dropdown lang-switcher-fixed">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="langSwitchToggle"
            data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('messages.language') }}">
            {{ strtoupper(app()->getLocale()) }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="langSwitchToggle">
            <li>
                <a class="dropdown-item {{ app()->isLocale('en') ? 'active' : '' }}" href="{{ route('lang.switch', 'en') }}">
                    English
                </a>
            </li>
            <li>
                <a class="dropdown-item {{ app()->isLocale('ar') ? 'active' : '' }}" href="{{ route('lang.switch', 'ar') }}">
                    العربية
                </a>
            </li>
        </ul>
    </div>
@endsection

@section('content')
    <div class="d-grid">
        <a href="{{ route('avarewase.login') }}" class="btn btn-primary btn-lg">
            <i class="bi bi-box-arrow-in-right"></i> {{ __('messages.login_with_sso') }}
        </a>
    </div>

    @unless (app()->isProduction())
        <div class="auth-divider">{{ __('messages.or_divider') }}</div>
        <div class="dev-login-panel">
            <span class="dev-login-badge"><i class="bi bi-terminal"></i> {{ strtoupper(app()->environment()) }} {{ __('messages.dev_only_suffix') }}</span>
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="membership_code" class="form-label">{{ __('messages.membership_code') }}</label>
                    <input type="text" class="form-control" id="membership_code" name="membership_code"
                        value="{{ old('membership_code') }}" placeholder="{{ __('messages.membership_code_placeholder') }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('messages.password') }}</label>
                    <input type="password" class="form-control" id="password" name="password"
                        placeholder="••••••••" required>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">{{ __('messages.remember_me') }}</label>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-lg">
                        {{ __('messages.sign_in') }}
                    </button>
                </div>
            </form>
        </div>
    @endunless
@endsection
