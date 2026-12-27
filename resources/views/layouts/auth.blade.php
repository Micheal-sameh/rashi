{{--
    Shared shell for the auth pages (login, forgot / reset password).

    Sections: title, content, brand_subtitle, before_container, light_only.
    Stacks:   styles (page CSS, after the shared sheet), scripts.
    Set @section('light_only', '1') to force the light theme; otherwise the page follows the OS theme.
--}}
@php
    $lightOnly = trim($__env->yieldContent('light_only')) !== '';
    $logoUrl = App\Models\Setting::logoUrl();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}" @if ($lightOnly) data-theme="light" @endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if ($lightOnly)
        <meta name="color-scheme" content="light">
    @endif
    <title>{{ config('app.name') }}@hasSection('title') - @yield('title')@endif</title>

    <!-- Bootstrap 5 CDN -->
    <link rel="icon" href="{{ $logoUrl ?: asset('favicon.ico') }}">
    @if (app()->isLocale('ar'))
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet" integrity="sha384-PJsj/BTMqILvmcej7ulplguok8ag4xFTPryRq8xevL7eBYSmpXKcbNVuy+P0RMgq" crossorigin="anonymous">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    @endif
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet" integrity="sha384-4LISF5TTJX/fLmGSxO53rV4miRxdg84mZsxmO8Rx5jGtp/LbrixFETvWa5a6sESd" crossorigin="anonymous">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">

    @unless ($lightOnly)
        <style>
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
                    --color-danger: #ff8599;
                    --color-danger-bg: rgba(255, 133, 153, 0.12);
                    --color-success: #52d489;
                    --color-success-bg: rgba(82, 212, 137, 0.12);
                    --shadow-1: 0px 1px 2px rgba(0, 0, 0, 0.3), 0px 10px 28px -8px rgba(0, 0, 0, 0.45);
                }
            }
        </style>
    @endunless

    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    @stack('styles')
</head>

<body>
    @yield('before_container')

    <div class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="w-100" style="max-width: 420px;">
            <!-- Brand -->
            <div class="text-center mb-4">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo" class="img-fluid mb-3"
                        style="max-height: 72px; border-radius: 12px;">
                @endif
                <h1 class="auth-brand-title">{{ config('app.name') }}</h1>
                @hasSection('brand_subtitle')
                    <p class="auth-brand-subtitle mb-0">@yield('brand_subtitle')</p>
                @endif
            </div>

            <div class="auth-card">
                <!-- Global Messages -->
                @foreach (['status', 'success'] as $flash)
                    @if (session($flash))
                        <div class="alert alert-success small">
                            {{ session($flash) }}
                        </div>
                    @endif
                @endforeach
                @if (session('error'))
                    <div class="alert alert-danger small">
                        {{ session('error') }}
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

                @yield('content')
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>

</html>
