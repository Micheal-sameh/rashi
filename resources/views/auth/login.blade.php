<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --font-display: 'Space Grotesk', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --color-primary: #5a3df0;
            --color-primary-container: #4730c7;
            --color-primary-soft: #ece8fd;
            --color-on-primary: #ffffff;
            --color-on-surface: #15162c;
            --color-on-surface-variant: #5c5f78;
            --color-outline: #8d90a8;
            --color-outline-variant: #e1e3f1;
            --color-background: #f3f4fb;
            --color-surface-container-lowest: #ffffff;
            --color-surface-container: #f8f9fd;
            --color-danger: #d3273e;
            --color-danger-bg: #fbe6e9;
            --color-success: #19864a;
            --color-success-bg: #e3f6ea;
            --radius-card: 20px;
            --radius-btn: 12px;
            --radius-input: 10px;
            --shadow-1: 0px 1px 2px rgba(21, 22, 60, 0.04), 0px 10px 28px -8px rgba(21, 22, 60, 0.10);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --color-primary: #9389ff;
                --color-primary-container: #7467e8;
                --color-primary-soft: rgba(147, 137, 255, 0.16);
                --color-on-primary: #11102a;
                --color-on-surface: #eceef0;
                --color-on-surface-variant: #a9abb0;
                --color-outline: #808086;
                --color-outline-variant: #333338;
                --color-background: #121214;
                --color-surface-container-lowest: #1b1b1e;
                --color-surface-container: #1e1e21;
                --color-danger: #ff8599;
                --color-danger-bg: rgba(255, 133, 153, 0.12);
                --color-success: #52d489;
                --color-success-bg: rgba(82, 212, 137, 0.12);
                --shadow-1: 0px 1px 2px rgba(0, 0, 0, 0.3), 0px 10px 28px -8px rgba(0, 0, 0, 0.45);
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--color-background);
            color: var(--color-on-surface);
            -webkit-font-smoothing: antialiased;
        }

        .auth-brand-title {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 1.75rem;
            letter-spacing: -0.02em;
            color: var(--color-on-surface);
            margin-bottom: 0.25rem;
        }

        .auth-brand-subtitle {
            color: var(--color-on-surface-variant);
            font-size: 0.95rem;
        }

        .auth-card {
            background: var(--color-surface-container-lowest);
            border-radius: var(--radius-card);
            box-shadow: var(--shadow-1);
            border: 1px solid var(--color-outline-variant);
            padding: 2.25rem;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 1.5rem;
                border-radius: 16px;
            }
        }

        label,
        .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: var(--color-on-surface-variant);
            margin-bottom: 0.4rem;
        }

        .form-control {
            border-radius: var(--radius-input);
            border: 1px solid var(--color-outline-variant);
            padding: 0.7rem 0.9rem;
            background: var(--color-surface-container);
            color: var(--color-on-surface);
            font-size: 0.95rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        .form-control:focus {
            border-color: var(--color-primary);
            background: var(--color-surface-container-lowest);
            box-shadow: 0 0 0 3px var(--color-primary-soft);
            color: var(--color-on-surface);
        }

        .form-control::placeholder {
            color: var(--color-outline);
        }

        .btn {
            transition: transform 0.1s ease, background 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .btn:active {
            transform: scale(0.99);
        }

        .btn-primary {
            background: var(--color-primary);
            border: none;
            border-radius: var(--radius-btn);
            padding: 0.75rem 1.25rem;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--color-on-primary);
        }

        .btn-primary:hover,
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

        a {
            color: var(--color-primary);
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 12px;
            border: none;
            font-size: 0.88rem;
        }

        .alert-danger {
            background: var(--color-danger-bg);
            color: var(--color-danger);
        }

        .alert-success {
            background: var(--color-success-bg);
            color: var(--color-success);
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

        #qrPane {
            display: none;
        }

        #qrReader {
            display: none;
            width: 100%;
            border-radius: var(--radius-input);
            overflow: hidden;
            margin-bottom: 1rem;
            background: #000;
        }

    </style>
</head>

<body>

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

    <div class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="w-100" style="max-width: 420px;">
            @php
                $logo = App\Models\Setting::where('name', 'logo')->first();
            @endphp

            <!-- Brand -->
            <div class="text-center mb-4">
                @if ($logo?->getFirstMediaUrl('app_logo'))
                    <img src="{{ $logo?->getFirstMediaUrl('app_logo') }}" alt="Logo" class="img-fluid mb-3"
                        style="max-height: 72px; border-radius: 12px;">
                @endif
                <h1 class="auth-brand-title">{{ config('app.name') }}</h1>
                <p class="auth-brand-subtitle mb-0">{{ __('messages.auth_subtitle') }}</p>
            </div>

            <div class="auth-card">
                <!-- Global Messages -->
                @if (session('error'))
                    <div class="alert alert-danger small">
                        {{ session('error') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success small">
                        {{ session('success') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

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
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
