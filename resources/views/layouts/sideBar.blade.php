<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
@php
    $faviconUrl = \App\Models\Setting::logoUrl() ?: asset('default-logo.png');
    // Ensure absolute URL for social media sharing
    $absoluteLogoUrl = filter_var($faviconUrl, FILTER_VALIDATE_URL) ? $faviconUrl : url($faviconUrl);
@endphp

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        // Applied before first paint so a saved theme preference never flashes the other theme.
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
            try {
                if (localStorage.getItem('sidebarRail') === '1') document.documentElement.classList.add('sidebar-rail');
            } catch (e) {}
        })();

        // Escape text (e.g. server messages, user-entered names) before it goes into innerHTML.
        // Blade-translated strings are already escaped and must not go through this again.
        window.escapeHtml = function (value) {
            var div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        };
    </script>
    <title>@yield('title', config('app.name'))</title>

    <!-- Favicon -->
    <link rel="icon" href="{{ $faviconUrl }}" type="image/png">

    <!-- PWA -->
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="#2e7d32">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

    <!-- Open Graph Meta Tags for Social Media Sharing -->
    <meta property="og:title" content="@yield('title', config('app.name'))">
    <meta property="og:description" content="@yield('description', config('app.name') . ' - ' . __('messages.app_tagline'))">
    <meta property="og:image" content="{{ $absoluteLogoUrl }}">
    <meta property="og:image:secure_url" content="{{ $absoluteLogoUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', config('app.name'))">
    <meta name="twitter:description" content="@yield('description', config('app.name') . ' - ' . __('messages.app_tagline'))">
    <meta name="twitter:image" content="{{ $absoluteLogoUrl }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous">
    @if (app()->isLocale('ar'))
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" integrity="sha384-PJsj/BTMqILvmcej7ulplguok8ag4xFTPryRq8xevL7eBYSmpXKcbNVuy+P0RMgq" crossorigin="anonymous">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    @endif

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v={{ filemtime(public_path('css/sidebar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui.css') }}?v={{ filemtime(public_path('css/ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/select.css') }}?v={{ filemtime(public_path('css/select.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/design.css') }}?v={{ filemtime(public_path('css/design.css')) }}">
    @yield('styles')
    @stack('styles')
</head>

<body>
    <a href="#main-content" class="skip-link">{{ __('messages.skip_to_content') }}</a>
    @include('layouts.partials.sidebar')

    <!-- Main Content -->
    <main class="content-wrapper" id="main-content" tabindex="-1">
        @auth
            <div class="topbar">
                <button class="topbar-icon-btn" type="button" id="themeToggle" title="{{ __('messages.toggle_theme') }}"
                    aria-label="{{ __('messages.toggle_theme') }}">
                    <i class="fas fa-sun" aria-hidden="true"></i>
                </button>
                <div class="dropdown">
                    <button class="topbar-icon-btn lang-switch-btn" type="button" id="langSwitchToggle" data-bs-toggle="dropdown"
                        aria-expanded="false" title="{{ __('messages.language') }}" aria-label="{{ __('messages.language') }}">
                        <span class="lang-code">{{ strtoupper(app()->getLocale()) }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="langSwitchToggle">
                        <li>
                            <a class="dropdown-item {{ app()->isLocale('en') ? 'active' : '' }}" href="{{ route('lang.switch', 'en') }}">
                                <span class="lang-code me-2">EN</span> English
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item {{ app()->isLocale('ar') ? 'active' : '' }}" href="{{ route('lang.switch', 'ar') }}">
                                <span class="lang-code me-2">AR</span> العربية
                            </a>
                        </li>
                    </ul>
                </div>
                @if ($isAdmin)
                <div class="dropdown">
                    <button class="topbar-icon-btn" type="button" id="notificationsToggle" data-bs-toggle="dropdown"
                        aria-expanded="false" title="{{ __('messages.notifications') }}" aria-label="{{ __('messages.notifications') }}">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end notifications-menu" aria-labelledby="notificationsToggle">
                        <li class="dropdown-header">{{ __('messages.notifications') }}</li>
                        @forelse ($recentNotifications as $notification)
                            <li>
                                <div class="notification-item">
                                    <div class="notification-title">{{ $notification->title }}</div>
                                    <div class="notification-message">{{ Str::limit($notification->message, 80) }}</div>
                                    <div class="notification-time">{{ $notification->created_at->diffForHumans() }}</div>
                                </div>
                            </li>
                        @empty
                            <li class="dropdown-item-text">{{ __('messages.no_notifications_found') }}</li>
                        @endforelse
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item text-center justify-content-center" href="{{ route('notifications.index') }}">
                                {{ __('messages.view_all') }}
                            </a>
                        </li>
                    </ul>
                </div>
                @endif
                <div class="dropdown">
                    <button class="user-menu-toggle" type="button" id="userMenuToggle" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        @if (auth()->user()->hasMedia('profile_images'))
                            <img src="{{ auth()->user()->getFirstMediaUrl('profile_images') }}"
                                alt="{{ auth()->user()->name }}" class="user-avatar">
                        @else
                            <span class="user-avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                        <span class="d-none d-sm-flex flex-column align-items-start">
                            <span class="user-name">{{ auth()->user()->name }}</span>
                            <span class="user-role">{{ $panelRoleLabel }}</span>
                        </span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuToggle">
                        <li class="dropdown-header">{{ auth()->user()->name }}</li>
                        <li class="dropdown-item-text">{{ auth()->user()->email }}</li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @if ($isAdmin)
                        <li>
                            <a class="dropdown-item" href="{{ route('users.show', auth()->id()) }}">
                                <i class="fas fa-user"></i> {{ __('messages.view_profile') }}
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @endif
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt"></i> {{ __('messages.logout') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        @endauth
        <div class="container-fluid px-3 px-md-4 py-4">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-soft">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fs-4"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('messages.close') }}"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-soft">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-circle me-3 fs-4"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('messages.close') }}"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-soft">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle me-3 fs-4 mt-1"></i>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('messages.close') }}"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger" id="deleteModalLabel">
                        <i class="fa fa-exclamation-triangle me-2"></i> <span id="deleteModalTitle">{{ __('messages.confirm_delete') }}</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p id="deleteModalMessage">{{ __('messages.confirm_delete_message') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="dismissConfirmBtn">{{ __('messages.cancel') }}</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">{{ __('messages.delete') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Day/night theme toggle
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = themeToggle?.querySelector('i');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

            const isDark = () => {
                const explicit = document.documentElement.getAttribute('data-theme');
                return explicit ? explicit === 'dark' : prefersDark.matches;
            };

            const updateIcon = () => {
                themeIcon?.classList.toggle('fa-sun', !isDark());
                themeIcon?.classList.toggle('fa-moon', isDark());
            };
            updateIcon();

            themeToggle?.addEventListener('click', () => {
                const next = isDark() ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try {
                    localStorage.setItem('theme', next);
                } catch (e) {}
                updateIcon();
            });

            // Confirmation modal: deletes by default; data-confirm buttons override the wording
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'), {
                backdrop: true,
                keyboard: true
            });
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            const dismissBtn = document.getElementById('dismissConfirmBtn');
            const titleEl = document.getElementById('deleteModalTitle');
            const defaults = {
                title: titleEl.textContent,
                message: @json(__('messages.confirm_delete_message')),
                label: confirmDeleteBtn.textContent.trim(),
                dismiss: dismissBtn.textContent.trim(),
                style: 'btn-danger',
            };
            let pendingForm = null;

            document.addEventListener('click', function(e) {
                const btn = e.target.closest('[data-bs-toggle="delete-modal"], [data-confirm]');
                if (!btn) return;
                e.preventDefault();

                const data = btn.dataset;
                const isDelete = btn.getAttribute('data-bs-toggle') === 'delete-modal';
                titleEl.textContent = data.confirmTitle || (isDelete ? defaults.title : @json(__('messages.confirm_action')));
                document.getElementById('deleteModalMessage').textContent = data.confirm || data.message || defaults.message;
                confirmDeleteBtn.textContent = data.confirmLabel || (isDelete ? defaults.label : @json(__('messages.confirm')));
                confirmDeleteBtn.className = 'btn ' + (data.confirmStyle || defaults.style);
                // Red heading and warning sign only for actions with a red button.
                const danger = confirmDeleteBtn.classList.contains('btn-danger');
                titleEl.parentElement.classList.toggle('text-danger', danger);
                titleEl.previousElementSibling.classList.toggle('d-none', !danger);
                dismissBtn.textContent = data.confirmDismiss || defaults.dismiss;
                pendingForm = btn.closest('form');
                deleteModal.show();
            });

            confirmDeleteBtn.addEventListener('click', function() {
                const form = pendingForm;
                pendingForm = null;
                // requestSubmit fires the submit event, so the double-submit lock applies.
                form?.requestSubmit();
                deleteModal.hide();
            });
        });
    </script>

    <!-- Double-submit protection for non-GET forms (opt out with data-allow-multi-submit) -->
    <script>
        (() => {
            const busyForms = new Set();

            const release = (form) => {
                form.removeAttribute('aria-busy');
                form.querySelectorAll('[data-submit-locked]').forEach((btn) => {
                    btn.disabled = false;
                    btn.removeAttribute('data-submit-locked');
                    btn.querySelector('.js-submit-spinner')?.remove();
                });
                form.querySelectorAll('input[data-submitter-copy]').forEach((input) => input.remove());
                busyForms.delete(form);
            };

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-multi-submit')) {
                    return;
                }
                if ((form.method || 'get').toLowerCase() === 'get') {
                    return;
                }

                // Form-level handlers (e.g. onsubmit confirmations) run before this document-level
                // listener, so defaultPrevented already reflects them.
                if (event.defaultPrevented) {
                    return;
                }
                busyForms.add(form);
                form.setAttribute('aria-busy', 'true');

                // Disabled buttons are not submitted, so keep the submitter's name/value as a hidden field.
                const submitter = event.submitter;
                if (submitter && submitter.name) {
                    const copy = document.createElement('input');
                    copy.type = 'hidden';
                    copy.name = submitter.name;
                    copy.value = submitter.value;
                    copy.setAttribute('data-submitter-copy', '');
                    form.appendChild(copy);
                }

                form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                    btn.setAttribute('data-submit-locked', '');
                });

                if (submitter && submitter.tagName === 'BUTTON') {
                    const spinner = document.createElement('span');
                    spinner.className = 'spinner-border spinner-border-sm ms-2 js-submit-spinner';
                    spinner.setAttribute('role', 'status');
                    spinner.setAttribute('aria-hidden', 'true');
                    submitter.appendChild(spinner);
                }

                // File-download responses never navigate away, so unlock eventually.
                setTimeout(() => release(form), 15000);
            });

            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    busyForms.forEach(release);
                }
            });
        })();
    </script>

    <!-- PWA: service worker registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}').catch((err) => {
                    console.warn('Service worker registration failed:', err);
                });
            });
        }
    </script>

    @auth
        @if (session('show_install_prompt'))
            <!-- PWA Install Prompt -->
            <div id="pwaInstallPrompt" class="pwa-install-prompt" role="dialog" aria-live="polite">
                <div class="pwa-install-icon">
                    <img src="{{ $faviconUrl }}" alt="{{ config('app.name') }}"
                        onerror="this.style.display='none'">
                </div>
                <div class="pwa-install-body">
                    <p class="pwa-install-title" id="pwaInstallTitle">{{ __('messages.install_app_title', ['app_name' => config('app.name')]) }}</p>
                    <p class="pwa-install-text" id="pwaInstallText">{{ __('messages.install_app_text') }}</p>
                    <p class="pwa-install-ios-steps" id="pwaInstallIosSteps" style="display:none;">
                        <span>{{ __('messages.install_ios_step_share') }} <i class="fa-solid fa-arrow-up-from-bracket"></i></span>
                        <span>{{ __('messages.install_ios_step_add') }} <i class="fa-solid fa-square-plus"></i></span>
                    </p>
                </div>
                <div class="pwa-install-actions">
                    <button type="button" id="pwaInstallBtn" class="btn btn-primary btn-sm">{{ __('messages.install') }}</button>
                    <button type="button" id="pwaDismissBtn" class="btn-close" aria-label="{{ __('messages.close') }}"></button>
                </div>
            </div>

            <style>
                .pwa-install-prompt {
                    position: fixed;
                    bottom: 24px;
                    inset-inline-end: 24px;
                    max-width: 340px;
                    background: var(--color-surface-container-lowest, #fff);
                    border-radius: var(--radius-card, 16px);
                    box-shadow: var(--shadow-2, 0 10px 15px -3px rgba(15,23,42,.15));
                    padding: 16px;
                    display: flex;
                    align-items: flex-start;
                    gap: 12px;
                    z-index: 2000;
                    opacity: 0;
                    transform: translateY(16px);
                    transition: opacity .25s ease, transform .25s ease;
                }

                .pwa-install-prompt.show {
                    opacity: 1;
                    transform: translateY(0);
                }

                .pwa-install-icon img {
                    width: 40px;
                    height: 40px;
                    border-radius: 10px;
                    object-fit: cover;
                    flex-shrink: 0;
                }

                .pwa-install-body {
                    flex: 1;
                    min-width: 0;
                }

                .pwa-install-title {
                    font-weight: 700;
                    font-size: .9rem;
                    margin: 0 0 4px;
                    color: var(--color-on-surface, #2f3142);
                }

                .pwa-install-text {
                    font-size: .78rem;
                    margin: 0;
                    color: var(--color-on-surface-variant, #666a7c);
                }

                .pwa-install-ios-steps {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                    margin: 8px 0 0;
                    font-size: .78rem;
                    color: var(--color-on-surface-variant, #5c5f78);
                }

                .pwa-install-ios-steps i {
                    color: var(--color-primary, #5a3df0);
                    margin-inline-start: 4px;
                }

                .pwa-install-actions {
                    display: flex;
                    flex-direction: column;
                    align-items: flex-end;
                    gap: 8px;
                    flex-shrink: 0;
                }

                @media (max-width: 480px) {
                    .pwa-install-prompt {
                        inset-inline: 16px;
                        max-width: none;
                    }
                }
            </style>

            <script>
                (() => {
                    let deferredPrompt = null;
                    const prompt = document.getElementById('pwaInstallPrompt');
                    const installBtn = document.getElementById('pwaInstallBtn');
                    const dismissBtn = document.getElementById('pwaDismissBtn');
                    const titleEl = document.getElementById('pwaInstallTitle');
                    const textEl = document.getElementById('pwaInstallText');
                    const iosStepsEl = document.getElementById('pwaInstallIosSteps');
                    let hideTimer = null;

                    const hidePrompt = () => {
                        prompt.classList.remove('show');
                        setTimeout(() => prompt.remove(), 250);
                    };

                    const clearHideTimer = () => {
                        if (hideTimer) {
                            clearTimeout(hideTimer);
                            hideTimer = null;
                        }
                    };

                    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
                        || window.navigator.standalone === true;

                    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
                        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

                    if (isStandalone) {
                        // Already installed/running as an app — nothing to prompt.
                        return;
                    }

                    if (isIos) {
                        // iOS Safari never fires beforeinstallprompt; show manual
                        // "Share > Add to Home Screen" instructions instead.
                        titleEl.textContent = @json(__('messages.install_app_title', ['app_name' => config('app.name')]));
                        textEl.style.display = 'none';
                        iosStepsEl.style.display = 'flex';
                        installBtn.style.display = 'none';

                        prompt.classList.add('show');
                        hideTimer = setTimeout(hidePrompt, 5000);

                        dismissBtn?.addEventListener('click', () => {
                            clearHideTimer();
                            hidePrompt();
                        });

                        return;
                    }

                    window.addEventListener('beforeinstallprompt', (e) => {
                        e.preventDefault();
                        deferredPrompt = e;
                        prompt.classList.add('show');

                        hideTimer = setTimeout(hidePrompt, 5000);
                    });

                    installBtn?.addEventListener('click', async () => {
                        clearHideTimer();
                        if (!deferredPrompt) {
                            hidePrompt();
                            return;
                        }
                        deferredPrompt.prompt();
                        await deferredPrompt.userChoice;
                        deferredPrompt = null;
                        hidePrompt();
                    });

                    dismissBtn?.addEventListener('click', () => {
                        clearHideTimer();
                        hidePrompt();
                    });

                    window.addEventListener('appinstalled', () => {
                        clearHideTimer();
                        hidePrompt();
                    });
                })();
            </script>
        @endif
    @endauth

    <script src="{{ asset('js/sidebar.js') }}?v={{ filemtime(public_path('js/sidebar.js')) }}" defer></script>
    <script src="{{ asset('js/keyboard-access.js') }}?v={{ filemtime(public_path('js/keyboard-access.js')) }}" defer></script>
    <script src="{{ asset('js/row-link.js') }}" defer></script>
    <script src="{{ asset('js/select.js') }}?v={{ filemtime(public_path('js/select.js')) }}" defer></script>
    @stack('scripts')

    <!-- Pusher-protocol client & Laravel Echo, connected to Laravel Reverb -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js" integrity="sha384-gA0TPBlnosOv77mNKhqDqUd7BMOqU7f5VlaEGFdyCus4A5l7JHELZ4K5dQMBSL1j" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js" integrity="sha384-kXMb9TeRl71+fbBi+MgXNRaz6hQlxkKuTq+ZQ3V2KGShvN07Ge/fsCNce1mb/pCB" crossorigin="anonymous"></script>
    <script>
        // Wrap in try-catch to prevent errors from breaking the page
        try {
            const DEBUG = @json((bool) config('app.debug'));
            const reverbPort = @json((int) config('broadcasting.connections.reverb.client.port'));
            Pusher.logToConsole = DEBUG;

            window.Echo = new Echo({
                broadcaster: 'reverb',
                key: @json(config('broadcasting.connections.reverb.key')),
                wsHost: @json(config('broadcasting.connections.reverb.client.host')),
                wsPort: reverbPort,
                wssPort: reverbPort,
                forceTLS: @json(config('broadcasting.connections.reverb.client.scheme') === 'https'),
                enabledTransports: ['ws', 'wss'],
                authEndpoint: '/broadcasting/auth',
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                },
            });

            if (DEBUG && window.Echo && window.Echo.connector && window.Echo.connector.pusher) {
                const connection = window.Echo.connector.pusher.connection;
                console.log('WebSocket Config:', {
                    host: @json(config('broadcasting.connections.reverb.options.host')),
                    port: reverbPort,
                    scheme: @json(config('broadcasting.connections.reverb.options.scheme'))
                });
                connection.bind('connected', () => console.log('WebSocket connected'));
                connection.bind('connecting', () => console.log('WebSocket connecting'));
                connection.bind('disconnected', () => console.log('WebSocket disconnected'));
                connection.bind('error', (err) => console.error('WebSocket connection error:', err));
                connection.bind('state_change', (states) => console.log('WebSocket state:', states.previous, '->', states.current));
            }
        } catch (error) {
            // Dummy Echo so pages calling Echo.* keep working without real-time features
            window.Echo = {
                channel: function() { return this; },
                private: function() { return this; },
                listen: function() { return this; },
                notification: function() { return this; },
                listenForWhisper: function() { return this; },
                error: function() { return this; },
                leave: function() { return this; },
                stopListening: function() { return this; },
                connector: null
            };
        }
    </script>
</body>

</html>
