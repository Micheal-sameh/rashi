<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
@php
    $faviconUrl = Cache::remember('app_logo_url', 3600, function () {
        $logo = \App\Models\Setting::where('name', 'logo')->first();
        return $logo?->getFirstMediaUrl('app_logo') ?? asset('default-logo.png');
    });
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
        })();
    </script>
    <title>@yield('title', config('app.name'))</title>

    <!-- Favicon -->
    <link rel="icon" href="{{ $faviconUrl }}" type="image/png">

    <!-- PWA -->
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="#5a3df0">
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        :root {
            /* Override Bootstrap's own primary so .text-primary/.bg-primary/.border-primary/
               .btn-outline-primary/.form-check-input:checked etc. all follow the brand color too */
            --bs-primary: #5a3df0;
            --bs-primary-rgb: 90, 61, 240;
            --bs-link-color: #5a3df0;
            --bs-link-color-rgb: 90, 61, 240;
            --bs-link-hover-color: #4730c7;
            --bs-link-hover-color-rgb: 71, 48, 199;

            /* Rashi Management System design tokens (Vivid Indigo / Teal / Amber) */
            --color-primary: #5a3df0;
            --color-primary-container: #4730c7;
            --color-primary-soft: #ece8fd;
            --color-on-primary: #ffffff;
            --color-on-primary-container: #2a1f6e;
            --color-secondary: #5c5f78;
            --color-secondary-container: #e0e2fa;
            --color-tertiary: #4b4f6b;
            --color-tertiary-container: #5f6688;
            --color-accent-2: #0ea894;
            --color-accent-2-soft: #dff5f1;
            --color-accent-3: #b4650f;
            --color-accent-3-soft: #fdeed2;
            --color-error: #d3273e;
            --color-on-error: #ffffff;
            --color-error-container: #fbe6e9;
            --color-on-error-container: #7a1626;
            --color-success: #19864a;
            --color-success-container: #e3f6ea;
            --color-on-success-container: #0f5c2c;
            --color-warning: #b4650f;
            --color-warning-container: #fdeed2;

            --color-background: #f3f4fb;
            --color-surface: #f3f4fb;
            --color-surface-container-lowest: #ffffff;
            --color-surface-container-low: #f5f6fc;
            --color-surface-container: #f8f9fd;
            --color-surface-container-high: #e9ebf7;
            --color-on-surface: #15162c;
            --color-on-surface-variant: #5c5f78;
            --color-outline: #8d90a8;
            --color-outline-variant: #e1e3f1;
            --color-border: #e1e3f1;

            --sidebar-bg: var(--color-surface-container-lowest);
            --sidebar-hover: rgba(90, 61, 240, 0.08);
            --sidebar-text: var(--color-on-surface-variant);
            --sidebar-width: 260px;
            --mobile-header-height: 60px;

            --font-display: 'Space Grotesk', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

            --radius-card: 20px;
            --radius-btn: 12px;
            --radius-input: 10px;
            --radius-badge: 9999px;

            --shadow-1: 0px 1px 2px rgba(21, 22, 60, 0.04), 0px 10px 28px -8px rgba(21, 22, 60, 0.10);
            --shadow-2: 0px 4px 10px rgba(21, 22, 60, 0.06), 0px 20px 48px -12px rgba(21, 22, 60, 0.16);
            --card-shadow: var(--shadow-1);
            --hover-shadow: var(--shadow-2);

            /* Tone down Bootstrap's own contextual palette (text-*/bg-*/border-*/alert-*
               utilities used throughout every page) so the whole app reads as one calmer,
               professional system instead of stock Bootstrap red/green/yellow/blue. */
            --bs-success: #19864a;
            --bs-success-rgb: 25, 134, 74;
            --bs-danger: #d3273e;
            --bs-danger-rgb: 211, 39, 62;
            --bs-warning: #b4650f;
            --bs-warning-rgb: 180, 101, 15;
            --bs-info: #0ea894;
            --bs-info-rgb: 14, 168, 148;
            --bs-secondary: #5c5f78;
            --bs-secondary-rgb: 92, 95, 120;
            --bs-secondary-color: #5c5f78;
            --bs-secondary-color-rgb: 92, 95, 120;
            --bs-light: #f5f6fc;
            --bs-light-rgb: 245, 246, 252;
            --bs-dark: #15162c;
            --bs-dark-rgb: 21, 22, 44;
            --bs-body-color: #15162c;
            --bs-body-color-rgb: 21, 22, 44;
            --bs-body-bg: #f3f4fb;
            --bs-body-bg-rgb: 243, 244, 251;
            --bs-border-color: #e1e3f1;
            --bs-secondary-bg: #f5f6fc;
            --bs-tertiary-bg: #f8f9fd;
            --bs-emphasis-color: #15162c;

            /* "-subtle"/"-emphasis" variants (bg-success-subtle, text-danger-emphasis, etc.) */
            --bs-primary-text-emphasis: #4730c7;
            --bs-primary-bg-subtle: var(--color-primary-soft);
            --bs-primary-border-subtle: #d6d1fb;
            --bs-success-text-emphasis: #0f5c2c;
            --bs-success-bg-subtle: #e3f6ea;
            --bs-success-border-subtle: #b9e8c9;
            --bs-danger-text-emphasis: #7a1626;
            --bs-danger-bg-subtle: #fbe6e9;
            --bs-danger-border-subtle: #f6c3cb;
            --bs-warning-text-emphasis: #7c4a09;
            --bs-warning-bg-subtle: #fdeed2;
            --bs-warning-border-subtle: #f8dca3;
            --bs-info-text-emphasis: #0a5c52;
            --bs-info-bg-subtle: #dff5f1;
            --bs-info-border-subtle: #bfeae3;
            --bs-secondary-text-emphasis: #3f4260;
            --bs-secondary-bg-subtle: #eceefa;
            --bs-secondary-border-subtle: #d6d8ec;
            --bs-light-text-emphasis: #44465c;
            --bs-light-bg-subtle: #f9f9fd;
            --bs-light-border-subtle: #eef0f9;
            --bs-dark-text-emphasis: #0a0a0b;
            --bs-dark-bg-subtle: #e6e6f2;
            --bs-dark-border-subtle: #c7c7dc;
        }

        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bs-primary: #9389ff;
                --bs-primary-rgb: 147, 137, 255;
                --bs-link-color: #9389ff;
                --bs-link-color-rgb: 147, 137, 255;
                --bs-link-hover-color: #b2a9ff;
                --bs-link-hover-color-rgb: 178, 169, 255;

                --color-primary: #9389ff;
                --color-primary-container: #7467e8;
                --color-primary-soft: rgba(147, 137, 255, 0.16);
                --color-on-primary: #11102a;
                --color-on-primary-container: #e4defd;
                --color-secondary: #a9abb0;
                --color-secondary-container: #262a4a;
                --color-tertiary: #b9bdd8;
                --color-tertiary-container: #363b55;
                --color-accent-2: #2fd4bd;
                --color-accent-2-soft: #163531;
                --color-accent-3: #fbb94a;
                --color-accent-3-soft: #3a2c13;
                --color-error: #ff8599;
                --color-on-error: #2a0a12;
                --color-error-container: rgba(255, 133, 153, 0.14);
                --color-on-error-container: #ffc2cc;
                --color-success: #52d489;
                --color-success-container: rgba(82, 212, 137, 0.14);
                --color-on-success-container: #a8e9c0;
                --color-warning: #fbb94a;
                --color-warning-container: rgba(251, 185, 74, 0.16);

                --color-background: #121214;
                --color-surface: #121214;
                --color-surface-container-lowest: #1b1b1e;
                --color-surface-container-low: #19191c;
                --color-surface-container: #1e1e21;
                --color-surface-container-high: #26262a;
                --color-on-surface: #eceef0;
                --color-on-surface-variant: #a9abb0;
                --color-outline: #808086;
                --color-outline-variant: #333338;
                --color-border: #333338;

                --shadow-1: 0px 1px 2px rgba(0, 0, 0, 0.3), 0px 10px 28px -8px rgba(0, 0, 0, 0.45);
                --shadow-2: 0px 4px 10px rgba(0, 0, 0, 0.35), 0px 20px 48px -12px rgba(0, 0, 0, 0.55);

                --bs-success: #52d489;
                --bs-success-rgb: 82, 212, 137;
                --bs-danger: #ff8599;
                --bs-danger-rgb: 255, 133, 153;
                --bs-warning: #fbb94a;
                --bs-warning-rgb: 251, 185, 74;
                --bs-info: #2fd4bd;
                --bs-info-rgb: 47, 212, 189;
                --bs-secondary: #a9abb0;
                --bs-secondary-rgb: 169, 171, 176;
                --bs-secondary-color: #a9abb0;
                --bs-secondary-color-rgb: 169, 171, 176;
                --bs-light: #19191c;
                --bs-light-rgb: 25, 25, 28;
                --bs-dark: #eceef0;
                --bs-dark-rgb: 236, 238, 240;
                --bs-body-color: #eceef0;
                --bs-body-color-rgb: 236, 238, 240;
                --bs-body-bg: #121214;
                --bs-body-bg-rgb: 18, 18, 20;
                --bs-border-color: #333338;
                --bs-secondary-bg: #19191c;
                --bs-tertiary-bg: #1e1e21;
                --bs-emphasis-color: #eceef0;

                --bs-primary-text-emphasis: #e4defd;
                --bs-primary-bg-subtle: #272153;
                --bs-primary-border-subtle: #3d3570;
                --bs-success-text-emphasis: #a8e9c0;
                --bs-success-bg-subtle: #123524;
                --bs-success-border-subtle: #1e4a34;
                --bs-danger-text-emphasis: #ffc2cc;
                --bs-danger-bg-subtle: #3a1420;
                --bs-danger-border-subtle: #4a2030;
                --bs-warning-text-emphasis: #fcdca0;
                --bs-warning-bg-subtle: #3a2c13;
                --bs-warning-border-subtle: #4a3a1e;
                --bs-info-text-emphasis: #a0e8de;
                --bs-info-bg-subtle: #163531;
                --bs-info-border-subtle: #1f4a44;
                --bs-secondary-text-emphasis: #c9cace;
                --bs-secondary-bg-subtle: #212124;
                --bs-secondary-border-subtle: #38383d;
                --bs-light-text-emphasis: #dfe0e3;
                --bs-light-bg-subtle: #19191c;
                --bs-light-border-subtle: #333338;
                --bs-dark-text-emphasis: #f4f4f5;
                --bs-dark-bg-subtle: #0a0a0b;
                --bs-dark-border-subtle: #29292d;
            }
        }

        /* Manual theme override (day/night toggle) — takes precedence over OS preference */
        :root[data-theme="dark"] {
            --bs-primary: #9389ff;
            --bs-primary-rgb: 147, 137, 255;
            --bs-link-color: #9389ff;
            --bs-link-color-rgb: 147, 137, 255;
            --bs-link-hover-color: #b2a9ff;
            --bs-link-hover-color-rgb: 178, 169, 255;

            --color-primary: #9389ff;
            --color-primary-container: #7467e8;
            --color-primary-soft: rgba(147, 137, 255, 0.16);
            --color-on-primary: #11102a;
            --color-on-primary-container: #e4defd;
            --color-secondary: #a9abb0;
            --color-secondary-container: #262a4a;
            --color-tertiary: #b9bdd8;
            --color-tertiary-container: #363b55;
            --color-accent-2: #2fd4bd;
            --color-accent-2-soft: #163531;
            --color-accent-3: #fbb94a;
            --color-accent-3-soft: #3a2c13;
            --color-error: #ff8599;
            --color-on-error: #2a0a12;
            --color-error-container: rgba(255, 133, 153, 0.14);
            --color-on-error-container: #ffc2cc;
            --color-success: #52d489;
            --color-success-container: rgba(82, 212, 137, 0.14);
            --color-on-success-container: #a8e9c0;
            --color-warning: #fbb94a;
            --color-warning-container: rgba(251, 185, 74, 0.16);

            --color-background: #121214;
            --color-surface: #121214;
            --color-surface-container-lowest: #1b1b1e;
            --color-surface-container-low: #19191c;
            --color-surface-container: #1e1e21;
            --color-surface-container-high: #26262a;
            --color-on-surface: #eceef0;
            --color-on-surface-variant: #a9abb0;
            --color-outline: #808086;
            --color-outline-variant: #333338;
            --color-border: #333338;

            --shadow-1: 0px 1px 2px rgba(0, 0, 0, 0.3), 0px 10px 28px -8px rgba(0, 0, 0, 0.45);
            --shadow-2: 0px 4px 10px rgba(0, 0, 0, 0.35), 0px 20px 48px -12px rgba(0, 0, 0, 0.55);

            --bs-success: #52d489;
            --bs-success-rgb: 82, 212, 137;
            --bs-danger: #ff8599;
            --bs-danger-rgb: 255, 133, 153;
            --bs-warning: #fbb94a;
            --bs-warning-rgb: 251, 185, 74;
            --bs-info: #2fd4bd;
            --bs-info-rgb: 47, 212, 189;
            --bs-secondary: #a9abb0;
            --bs-secondary-rgb: 169, 171, 176;
            --bs-secondary-color: #a9abb0;
            --bs-secondary-color-rgb: 169, 171, 176;
            --bs-light: #19191c;
            --bs-light-rgb: 25, 25, 28;
            --bs-dark: #eceef0;
            --bs-dark-rgb: 236, 238, 240;
            --bs-body-color: #eceef0;
            --bs-body-color-rgb: 236, 238, 240;
            --bs-body-bg: #121214;
            --bs-body-bg-rgb: 18, 18, 20;
            --bs-border-color: #333338;
            --bs-secondary-bg: #19191c;
            --bs-tertiary-bg: #1e1e21;
            --bs-emphasis-color: #eceef0;

            --bs-primary-text-emphasis: #e4defd;
            --bs-primary-bg-subtle: #272153;
            --bs-primary-border-subtle: #3d3570;
            --bs-success-text-emphasis: #a8e9c0;
            --bs-success-bg-subtle: #123524;
            --bs-success-border-subtle: #1e4a34;
            --bs-danger-text-emphasis: #ffc2cc;
            --bs-danger-bg-subtle: #3a1420;
            --bs-danger-border-subtle: #4a2030;
            --bs-warning-text-emphasis: #fcdca0;
            --bs-warning-bg-subtle: #3a2c13;
            --bs-warning-border-subtle: #4a3a1e;
            --bs-info-text-emphasis: #a0e8de;
            --bs-info-bg-subtle: #163531;
            --bs-info-border-subtle: #1f4a44;
            --bs-secondary-text-emphasis: #c9cace;
            --bs-secondary-bg-subtle: #212124;
            --bs-secondary-border-subtle: #38383d;
            --bs-light-text-emphasis: #dfe0e3;
            --bs-light-bg-subtle: #19191c;
            --bs-light-border-subtle: #333338;
            --bs-dark-text-emphasis: #f4f4f5;
            --bs-dark-bg-subtle: #0a0a0b;
            --bs-dark-border-subtle: #29292d;
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: var(--color-primary) var(--color-surface-container-low);
        }

        *::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        *::-webkit-scrollbar-track {
            background: var(--color-surface-container-low);
        }

        *::-webkit-scrollbar-thumb {
            background: var(--color-primary);
            border-radius: 10px;
        }

        *::-webkit-scrollbar-thumb:hover {
            background: var(--color-primary-container);
        }

        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            overflow-x: hidden;
            background: var(--color-background);
            color: var(--color-on-surface);
        }

        [dir="rtl"] body {
            line-height: 1.75;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-display);
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: none;
            -ms-overflow-style: none;
            z-index: 1040;
            transition: transform .3s cubic-bezier(0.4, 0, 0.2, 1), width .25s ease, box-shadow .25s ease;
            will-change: transform, width;
            border-inline-end: 1px solid var(--color-outline-variant);
            box-shadow: var(--shadow-1);
            display: flex;
            flex-direction: column;
        }

        .sidebar::-webkit-scrollbar {
            display: none;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .sidebar nav > .nav-sections {
            flex: 1;
        }

        .sidebar .sidebar-footer {
            padding: 10px 12px 16px;
            border-top: 1px solid var(--color-outline-variant);
            margin-top: auto;
        }

        .sidebar .sidebar-footer button.text-danger:hover {
            background: var(--color-error-container) !important;
            color: var(--color-on-error-container) !important;
        }

        [dir="rtl"] .sidebar {
            left: auto;
            right: 0;
        }

        .sidebar .brand {
            padding: 24px 20px 16px;
            border-bottom: 1px solid var(--color-outline-variant);
        }

        .sidebar .brand-inner {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar .brand img,
        .brand-logo-fallback {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            object-fit: cover;
            box-shadow: var(--shadow-1);
        }

        .brand-logo-fallback {
            flex-shrink: 0;
            background: var(--color-primary);
            color: var(--color-on-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .sidebar .brand-title {
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 1.15rem;
            color: var(--color-primary);
            margin: 0;
            line-height: 1.2;
        }

        .sidebar .brand-subtitle {
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--color-on-surface-variant);
            margin: 0;
        }

        .nav-sections {
            padding: 10px 12px;
        }

        .sidebar nav a,
        .sidebar .sidebar-footer button {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            margin: 3px 0;
            color: var(--sidebar-text);
            text-decoration: none;
            transition: all .2s ease;
            border-radius: var(--radius-input);
            position: relative;
            font-weight: 500;
            font-size: 0.92rem;
            line-height: 1.35;
        }

        .sidebar nav a:hover {
            background: var(--color-surface-container-high);
        }

        .sidebar nav a.active {
            background: var(--color-primary);
            color: var(--color-on-primary);
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(var(--bs-primary-rgb), 0.25);
        }

        .sidebar nav a.active:hover {
            background: var(--color-primary);
        }

        .sidebar nav i {
            width: 20px;
            font-size: 1rem;
            text-align: center;
            color: inherit;
        }

        [dir="rtl"] .sidebar nav i {
            margin: 0;
        }

        /* Collapsible section headers */
        .nav-section + .nav-section {
            margin-top: 6px;
        }

        .nav-section-toggle {
            display: flex;
            align-items: center;
            width: 100%;
            gap: 10px;
            padding: 10px 14px 10px 12px;
            margin: 0;
            border: none;
            background: transparent;
            color: var(--color-outline);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border-radius: var(--radius-input);
            cursor: pointer;
            transition: background .2s ease, color .2s ease;
        }

        [dir="rtl"] .nav-section-toggle {
            padding: 10px 12px 10px 14px;
        }

        .nav-section-toggle:hover {
            background: var(--color-surface-container-high);
            color: var(--color-on-surface-variant);
        }

        .nav-section-toggle i:first-child {
            width: 18px;
            font-size: 0.85rem;
            text-align: center;
        }

        .nav-section-chevron {
            width: auto;
            font-size: 0.68rem !important;
            margin-inline-start: auto;
            color: var(--color-outline);
            transition: transform .25s ease;
        }

        .nav-section.collapsed .nav-section-chevron {
            transform: rotate(-90deg);
        }

        [dir="rtl"] .nav-section.collapsed .nav-section-chevron {
            transform: rotate(90deg);
        }

        .nav-section-body {
            display: grid;
            grid-template-rows: 1fr;
            transition: grid-template-rows .25s ease;
        }

        .nav-section.collapsed .nav-section-body {
            grid-template-rows: 0fr;
        }

        .nav-section-body > .nav-section-list {
            overflow: hidden;
            min-height: 0;
        }

        .nav-section-list {
            list-style: none;
            margin: 0;
            padding: 2px 0 10px;
        }

        /* Mobile Header */
        .mobile-header {
            display: none;
            position: fixed;
            top: 0;
            inset-inline: 0;
            height: var(--mobile-header-height);
            background: var(--color-surface-container-lowest);
            color: var(--color-on-surface);
            padding: 0 15px;
            align-items: center;
            justify-content: space-between;
            z-index: 1050;
            border-bottom: 1px solid var(--color-outline-variant);
            box-shadow: var(--shadow-1);
        }

        .btn-menu {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 1.4rem;
            padding: 8px 12px;
            border-radius: var(--radius-input);
            transition: background 0.2s ease;
        }

        .btn-menu:hover {
            background: var(--color-surface-container-high);
        }

        /* Top Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 1030;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            height: 64px;
            padding: 0 24px;
            background: color-mix(in srgb, var(--color-background) 85%, transparent);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--color-outline-variant);
        }

        .topbar-icon-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            color: var(--color-on-surface-variant);
            background: transparent;
            transition: background 0.2s ease, color 0.2s ease;
            font-size: 1rem;
            position: relative;
        }

        .topbar-icon-btn:hover {
            background: var(--color-surface-container-high);
            color: var(--color-primary);
        }

        .lang-switch-btn {
            width: auto;
            min-width: 40px;
            border-radius: var(--radius-btn);
            padding: 0 10px;
        }

        .lang-switch-btn .lang-code {
            font-weight: 700;
            font-size: 0.78rem;
            letter-spacing: 0.03em;
        }

        .topbar .user-menu-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            border: none;
            background: transparent;
            padding: 6px 10px 6px 6px;
            border-radius: 999px;
            transition: background 0.2s ease;
        }

        [dir="rtl"] .topbar .user-menu-toggle {
            padding: 6px 6px 6px 10px;
        }

        .topbar .user-menu-toggle:hover {
            background: var(--color-surface-container-high);
        }

        .topbar .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            background: var(--color-primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .topbar .user-name {
            font-weight: 600;
            font-size: 0.88rem;
            color: var(--color-on-surface);
            line-height: 1.2;
        }

        .topbar .user-role {
            font-size: 0.72rem;
            color: var(--color-on-surface-variant);
        }

        .topbar .user-menu-toggle .fa-chevron-down {
            font-size: 0.7rem;
            color: var(--color-on-surface-variant);
        }

        .topbar .dropdown-menu {
            border: none;
            border-radius: var(--radius-card);
            box-shadow: var(--shadow-2);
            padding: 8px;
            min-width: 220px;
        }

        .topbar .dropdown-menu .dropdown-header {
            font-weight: 700;
            color: var(--color-on-surface);
            font-size: 0.85rem;
            padding: 6px 10px 2px;
        }

        .topbar .dropdown-menu .dropdown-item-text {
            color: var(--color-on-surface-variant);
            font-size: 0.75rem;
            padding: 0 10px 8px;
        }

        .topbar .dropdown-menu .dropdown-item {
            border-radius: var(--radius-input);
            padding: 8px 10px;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .topbar .dropdown-menu .dropdown-item:hover {
            background: var(--color-surface-container-high);
        }

        .topbar .dropdown-menu .dropdown-item.text-danger:hover {
            background: var(--color-error-container);
            color: var(--color-on-error-container) !important;
        }

        .notifications-menu {
            min-width: 320px;
            max-width: 360px;
            padding: 8px;
        }

        .notification-item {
            padding: 10px 10px;
            border-radius: var(--radius-input);
            transition: background 0.2s ease;
        }

        .notification-item:hover {
            background: var(--color-surface-container-high);
        }

        .notification-title {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--color-on-surface);
        }

        .notification-message {
            font-size: 0.78rem;
            color: var(--color-on-surface-variant);
            margin-top: 2px;
            white-space: normal;
        }

        .notification-time {
            font-size: 0.7rem;
            color: var(--color-outline);
            margin-top: 4px;
        }

        @media (max-width: 991px) {
            .topbar {
                top: var(--mobile-header-height);
            }
        }

        /* Main Content */
        .content-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin .3s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--color-background);
            will-change: margin;
        }

        [dir="rtl"] .content-wrapper {
            margin-left: 0;
            margin-right: var(--sidebar-width);
        }

        /* Collapsed sidebar that expands on hover (desktop only) */
        @media (min-width: 992px) {
            :root {
                --sidebar-collapsed-width: 80px;
            }

            .sidebar {
                width: var(--sidebar-collapsed-width);
            }

            .sidebar:hover {
                width: var(--sidebar-width);
                box-shadow: var(--shadow-2);
            }

            .content-wrapper {
                margin-left: var(--sidebar-collapsed-width);
            }

            [dir="rtl"] .content-wrapper {
                margin-left: 0;
                margin-right: var(--sidebar-collapsed-width);
            }

            .sidebar .brand {
                padding: 20px 8px;
                display: flex;
                justify-content: center;
                transition: padding .25s ease;
            }

            .sidebar:hover .brand {
                padding: 24px 20px 16px;
                justify-content: flex-start;
            }

            .sidebar .brand-inner {
                overflow: hidden;
            }

            .sidebar .brand img,
            .brand-logo-fallback {
                width: 36px;
                height: 36px;
                flex-shrink: 0;
                transition: width .25s ease, height .25s ease;
            }

            .sidebar:hover .brand img,
            .sidebar:hover .brand-logo-fallback {
                width: 44px;
                height: 44px;
            }

            .sidebar nav a,
            .sidebar .sidebar-footer button,
            .nav-section-toggle {
                overflow: hidden;
                white-space: nowrap;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: justify-content .2s ease, padding .2s ease;
            }

            .sidebar:hover nav a,
            .sidebar:hover .sidebar-footer button,
            .sidebar:hover .nav-section-toggle {
                justify-content: flex-start;
            }

            .nav-section-chevron {
                display: none;
            }

            .sidebar:hover .nav-section-chevron {
                display: inline-block;
            }

            .sidebar .nav-label,
            .sidebar .brand-title,
            .sidebar .brand-subtitle {
                display: inline-block;
                opacity: 0;
                max-width: 0;
                overflow: hidden;
                white-space: nowrap;
                transition: opacity .15s ease, max-width .2s ease;
                vertical-align: middle;
            }

            .sidebar:hover .nav-label,
            .sidebar:hover .brand-title,
            .sidebar:hover .brand-subtitle {
                opacity: 1;
                max-width: 200px;
            }

            .sidebar .brand-title,
            .sidebar .brand-subtitle {
                display: block;
                max-width: 0;
            }

            .sidebar:hover .brand-title,
            .sidebar:hover .brand-subtitle {
                max-width: 180px;
            }
        }

        /* Enhanced Card Styles */
        .card {
            border: none;
            border-radius: var(--radius-card) !important;
            box-shadow: var(--card-shadow);
            transition: box-shadow 0.2s ease;
            overflow: hidden;
            background: var(--color-surface-container-lowest);
        }

        .card:hover {
            box-shadow: var(--hover-shadow);
        }

        .card-header {
            background: var(--color-surface-container-lowest);
            border-bottom: 1px solid var(--color-outline-variant);
            padding: 1.25rem 1.5rem;
            color: var(--color-on-surface);
            font-weight: 700;
        }

        /* Enhanced Table Styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: var(--radius-card);
            background: var(--color-surface-container-lowest);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead {
            background: var(--color-surface-container-low);
        }

        .table thead th {
            border: none;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: var(--color-on-surface-variant);
            padding: 1rem 1.25rem;
        }

        .table tbody tr {
            transition: background 0.2s ease;
            border-bottom: 1px solid var(--color-outline-variant);
        }

        .table tbody tr:hover {
            background: var(--color-surface-container-low);
        }

        .table tbody td {
            padding: 1rem 1.25rem;
            vertical-align: middle;
        }

        /* Enhanced Button Styles */
        .btn {
            border-radius: var(--radius-btn);
            padding: 0.625rem 1.25rem;
            font-weight: 600;
            transition: all 0.2s ease;
            border: none;
        }

        .btn:hover {
            filter: brightness(0.96);
        }

        .btn:focus-visible {
            outline: 2px solid var(--color-primary);
            outline-offset: 2px;
        }

        .btn-primary {
            background: var(--color-primary);
            color: var(--color-on-primary);
        }

        .btn-secondary {
            background: var(--color-surface-container-high);
            color: var(--color-on-surface);
        }

        .btn-success {
            background: var(--color-success);
            color: #fff;
        }

        .btn-danger {
            background: var(--color-error);
            color: var(--color-on-error);
        }

        .btn-warning {
            background: var(--color-warning-container);
            color: var(--color-warning);
        }

        .btn-info {
            background: var(--color-secondary-container);
            color: var(--color-secondary);
        }

        /* Enhanced Form Controls */
        .form-control,
        .form-select {
            border-radius: var(--radius-input);
            border: 1px solid var(--color-border);
            padding: 0.75rem 1rem;
            transition: all 0.2s ease;
            background: var(--color-surface-container-lowest);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px var(--color-primary-soft);
        }

        label,
        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--color-on-surface-variant);
        }

        /* Enhanced Alert Styles */
        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.25rem;
            box-shadow: var(--card-shadow);
        }

        .alert-success {
            background: var(--color-success-container);
            color: var(--color-on-success-container);
        }

        .alert-danger {
            background: var(--color-error-container);
            color: var(--color-on-error-container);
        }

        /* Enhanced Badge Styles */
        .badge {
            padding: 0.4rem 0.85rem;
            border-radius: var(--radius-badge);
            font-weight: 600;
            font-size: 0.75rem;
        }

        /* Zoomable Images */
        .zoomable-image {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            border-radius: 12px;
            box-shadow: var(--shadow-1);
        }

        .zoomable-image:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-2);
        }

        @media (max-width: 991px) {
            .sidebar {
                transform: translateX(-100%);
            }

            [dir="rtl"] .sidebar {
                transform: translateX(100%);
            }

            .sidebar.show {
                transform: translateX(0);
                box-shadow: var(--shadow-2);
            }

            .mobile-header {
                display: flex;
            }

            .content-wrapper {
                margin-left: 0;
                padding-top: calc(var(--mobile-header-height) + 15px);
            }

            [dir="rtl"] .content-wrapper {
                margin-right: 0;
            }

            /* Enhanced mobile table scrolling */
            .table-responsive {
                margin: 0 -15px;
                padding: 0 15px;
                border-radius: 0;
                position: relative;
            }

            .table-responsive::after {
                content: '';
                position: absolute;
                top: 0;
                right: 0;
                bottom: 0;
                width: 20px;
                background: linear-gradient(to left, var(--color-background), transparent);
                pointer-events: none;
                z-index: 1;
            }

            .table-responsive::-webkit-scrollbar {
                height: 8px;
            }

            .table-responsive::-webkit-scrollbar-track {
                background: var(--color-surface-container-low);
                border-radius: 4px;
            }

            .table-responsive::-webkit-scrollbar-thumb {
                background: var(--color-primary);
                border-radius: 4px;
            }

            /* Mobile card enhancements */
            .card {
                margin-bottom: 1rem;
            }

            .btn {
                font-size: 0.9rem;
                padding: 0.5rem 1rem;
            }
        }

        /* Loading Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .content-wrapper > * {
            animation: fadeIn 0.4s ease-out;
        }

        /* Custom Utility Classes */
        .rounded-4 {
            border-radius: var(--radius-card) !important;
        }

        .shadow-soft {
            box-shadow: var(--card-shadow) !important;
        }

        .hover-lift {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .hover-lift:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
        }

        .text-gradient {
            color: var(--color-primary);
        }

        /* ---- Type scale (DESIGN.md) ---- */
        .rs-display {
            font-size: 48px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .rs-headline-lg {
            font-size: 32px;
            font-weight: 700;
            line-height: 1.3;
            letter-spacing: -0.01em;
            color: var(--color-on-surface);
        }

        .rs-headline-md {
            font-size: 24px;
            font-weight: 600;
            line-height: 1.4;
            color: var(--color-on-surface);
        }

        .rs-title-lg {
            font-size: 20px;
            font-weight: 600;
            line-height: 1.5;
            color: var(--color-on-surface);
        }

        .rs-body-lg {
            font-size: 16px;
            line-height: 1.6;
            color: var(--color-on-surface-variant);
        }

        .rs-label-md {
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--color-on-surface-variant);
        }

        @media (max-width: 767px) {
            .rs-headline-lg {
                font-size: 28px;
            }
        }

        /* ---- Page Header ---- */
        .rs-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .rs-page-header .rs-page-header-titles {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .rs-page-header .rs-page-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: var(--radius-input);
            background: var(--color-primary-soft);
            color: var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .rs-page-header .rs-page-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ---- KPI / Bento Stat Card ---- */
        .rs-stat-card {
            background: var(--color-surface-container-lowest);
            border-radius: var(--radius-card);
            box-shadow: var(--shadow-1);
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 116px;
            position: relative;
            overflow: hidden;
        }

        .rs-stat-card .rs-stat-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }

        .rs-stat-card .rs-stat-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-input);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .rs-stat-card .rs-stat-value {
            font-size: 32px;
            font-weight: 700;
            line-height: 1.2;
            color: var(--color-on-surface);
            margin-top: 8px;
        }

        .rs-stat-card.tone-primary .rs-stat-icon { background: var(--color-primary-soft); color: var(--color-primary); }
        .rs-stat-card.tone-success .rs-stat-icon { background: var(--color-success-container); color: var(--color-on-success-container); }
        .rs-stat-card.tone-error .rs-stat-icon { background: var(--color-error-container); color: var(--color-on-error-container); }
        .rs-stat-card.tone-warning .rs-stat-icon { background: var(--color-warning-container); color: var(--color-warning); }
        .rs-stat-card.tone-secondary .rs-stat-icon { background: var(--color-secondary-container); color: var(--color-secondary); }

        /* ---- Section card body padding per DESIGN.md Bento Cards spec ---- */
        .card-body {
            padding: 24px;
        }
    </style>


</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button id="toggleSidebar" type="button" class="btn-menu" aria-label="{{ __('messages.menu') }}" aria-controls="sidebar"><i class="fas fa-bars" aria-hidden="true"></i></button>
        <button id="backButton" type="button" class="btn-menu" aria-label="{{ __('messages.back') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i></button>
    </header>

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar">
        <div class="brand">
            <div class="brand-inner">
                <img src="{{ $faviconUrl }}" alt="App Logo"
                    onerror="this.replaceWith(Object.assign(document.createElement('span'), {className: 'brand-logo-fallback', textContent: '{{ mb_substr(config('app.name', 'Rashi'), 0, 1) }}'}))">
                <div>
                    <p class="brand-title">{{ config('app.name', 'Rashi') }}</p>
                    <p class="brand-subtitle">{{ __('messages.admin_users') }}</p>
                </div>
            </div>
        </div>

        @auth
            @php
                $navSections = [
                    [
                        'key' => 'user-management',
                        'icon' => 'fa-users-cog',
                        'label' => 'messages.user_management',
                        'items' => [
                            ['route' => 'users.index', 'icon' => 'fa-users', 'label' => 'messages.users', 'active' => $activeRoutes['users']],
                            ['route' => 'users.admins', 'icon' => 'fa-user-shield', 'label' => 'messages.admin_users', 'active' => request()->routeIs('users.admins')],
                            ['route' => 'families.index', 'icon' => 'fa-house-user', 'label' => 'messages.families', 'active' => request()->routeIs('families.*')],
                            ['route' => 'user-history.index', 'icon' => 'fa-history', 'label' => 'messages.user_history', 'active' => request()->routeIs('user-history.*')],
                            ['route' => 'users.leaderboard', 'icon' => 'fa-trophy', 'label' => 'messages.leaderboard', 'active' => $activeRoutes['leaderboard']],
                        ],
                    ],
                    [
                        'key' => 'competitions',
                        'icon' => 'fa-graduation-cap',
                        'label' => 'messages.competitions_section',
                        'items' => [
                            ['route' => 'competitions.index', 'icon' => 'fa-flag', 'label' => 'messages.competitions', 'active' => $activeRoutes['competitions']],
                            ['route' => 'quizzes.index', 'icon' => 'fa-question-circle', 'label' => 'messages.quizzes', 'active' => $activeRoutes['quizzes']],
                            ['route' => 'questions.index', 'icon' => 'fa-edit', 'label' => 'messages.questions', 'active' => $activeRoutes['questions']],
                        ],
                    ],
                    [
                        'key' => 'points-rewards',
                        'icon' => 'fa-coins',
                        'label' => 'messages.points_rewards',
                        'items' => array_values(array_filter([
                            ['route' => 'bonus-penalties.index', 'icon' => 'fa-balance-scale', 'label' => 'messages.bonus-penalties', 'active' => $activeRoutes['bonus-penalties']],
                            $isAdmin ? ['route' => 'bonus-penalties.pending', 'icon' => 'fa-clock', 'label' => 'messages.pending_approvals', 'active' => request()->routeIs('bonus-penalties.pending'), 'badge' => $pendingApprovals, 'badgeClass' => 'bg-danger'] : null,
                            $isAdmin ? ['route' => 'point-transfers.index', 'icon' => 'fa-exchange-alt', 'label' => 'messages.point_transfers', 'active' => request()->routeIs('point-transfers.*')] : null,
                            ['route' => 'rewards.index', 'icon' => 'fa-gift', 'label' => 'messages.rewards', 'active' => $activeRoutes['rewards']],
                            ['route' => 'orders.index', 'icon' => 'fa-shopping-cart', 'label' => 'messages.orders', 'active' => $activeRoutes['orders'], 'badge' => $pendingOrdersCount, 'badgeClass' => 'bg-warning text-dark'],
                        ])),
                    ],
                    [
                        'key' => 'system-settings',
                        'icon' => 'fa-cogs',
                        'label' => 'messages.system_settings',
                        'items' => [
                            ['route' => 'settings.index', 'icon' => 'fa-cog', 'label' => 'messages.settings', 'active' => $activeRoutes['settings']],
                            ['route' => 'groups.index', 'icon' => 'fa-layer-group', 'label' => 'messages.groups', 'active' => $activeRoutes['groups']],
                            ['route' => 'groups.competitions', 'icon' => 'fa-project-diagram', 'label' => 'messages.groups_competitions', 'active' => request()->routeIs('groups.competitions*')],
                            ['route' => 'notifications.index', 'icon' => 'fa-bell', 'label' => 'messages.notifications', 'active' => $activeRoutes['notifications']],
                        ],
                    ],
                    [
                        'key' => 'content-management',
                        'icon' => 'fa-folder',
                        'label' => 'messages.content_management',
                        'items' => [
                            ['route' => 'about_us.show', 'icon' => 'fa-info-circle', 'label' => 'messages.about_us', 'active' => $activeRoutes['about_us']],
                            ['route' => 'terms.show', 'icon' => 'fa-file-contract', 'label' => 'messages.terms', 'active' => $activeRoutes['terms']],
                            ['route' => 'social-media.index', 'icon' => 'fa-share-alt', 'label' => 'messages.social_media', 'active' => $activeRoutes['social-media']],
                            ['route' => 'info-videos.index', 'icon' => 'fa-video', 'label' => 'messages.info_videos', 'active' => $activeRoutes['info-videos']],
                        ],
                    ],
                ];
            @endphp
            <nav>
                <div class="nav-sections">
                    @foreach ($navSections as $section)
                        <div class="nav-section" data-section="{{ $section['key'] }}">
                            <button type="button" class="nav-section-toggle" aria-expanded="true">
                                <i class="fas {{ $section['icon'] }}"></i>
                                <span class="nav-label nav-section-label">{{ __($section['label']) }}</span>
                                <i class="fas fa-chevron-down nav-section-chevron"></i>
                            </button>
                            <div class="nav-section-body">
                                <ul class="nav-section-list">
                                    @foreach ($section['items'] as $item)
                                        <li>
                                            <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}">
                                                <i class="fas {{ $item['icon'] }}"></i>
                                                <span class="nav-label">{{ __($item['label']) }}
                                                    @if(!empty($item['badge']))
                                                        <span class="badge {{ $item['badgeClass'] ?? 'bg-danger' }} ms-2">{{ $item['badge'] }}</span>
                                                    @endif
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="sidebar-footer">
                    <ul class="list-unstyled m-0">
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-100 text-danger">
                                    <i class="fas fa-sign-out-alt"></i>
                                    {{ __('messages.logout') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </nav>
        @endauth
    </aside>

    <!-- Main Content -->
    <main class="content-wrapper">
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
                            <span class="user-role">{{ __('messages.admin_users') }}</span>
                        </span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuToggle">
                        <li class="dropdown-header">{{ auth()->user()->name }}</li>
                        <li class="dropdown-item-text">{{ auth()->user()->email }}</li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('users.show', auth()->id()) }}">
                                <i class="fas fa-user"></i> {{ __('messages.view_profile') }}
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger" id="deleteModalLabel">
                        <i class="fa fa-exclamation-triangle me-2"></i> {{ __('messages.confirm_delete') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="deleteModalMessage">{{ __('messages.confirm_delete_message') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">{{ __('messages.delete') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.getElementById('toggleSidebar');
            const back = document.getElementById('backButton');

            toggle?.addEventListener('click', () => sidebar.classList.toggle('show'));
            back?.addEventListener('click', () => window.history.back());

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

            // Collapsible sidebar sections — state persisted per-section, but the
            // section containing the current page is always forced open so users
            // never lose track of where they are.
            document.querySelectorAll('.nav-section').forEach((section) => {
                const id = section.dataset.section;
                const toggleBtn = section.querySelector('.nav-section-toggle');
                const storageKey = `sidebarSectionCollapsed:${id}`;
                const hasActiveLink = !!section.querySelector('.nav-section-list a.active');

                const setCollapsed = (collapsed) => {
                    section.classList.toggle('collapsed', collapsed);
                    toggleBtn?.setAttribute('aria-expanded', String(!collapsed));
                };

                setCollapsed(!hasActiveLink && localStorage.getItem(storageKey) === '1');

                toggleBtn?.addEventListener('click', () => {
                    const collapsed = !section.classList.contains('collapsed');
                    setCollapsed(collapsed);
                    localStorage.setItem(storageKey, collapsed ? '1' : '0');
                });
            });

            document.addEventListener('click', e => {
                if (window.innerWidth < 992 && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            });

            // Delete confirmation modal
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'), {
                backdrop: true,
                keyboard: true
            });
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            let deleteForm = null;

            document.addEventListener('click', function(e) {
                if (e.target.closest('[data-bs-toggle="delete-modal"]')) {
                    e.preventDefault();
                    const btn = e.target.closest('[data-bs-toggle="delete-modal"]');
                    const message = btn.getAttribute('data-message') || '{{ __('messages.confirm_delete_message') }}';
                    document.getElementById('deleteModalMessage').textContent = message;
                    deleteForm = btn.closest('form');
                    deleteModal.show();
                }
            });

            confirmDeleteBtn.addEventListener('click', function() {
                if (deleteForm) {
                    deleteForm.submit();
                }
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

    @stack('scripts')

    <!-- Pusher-protocol client & Laravel Echo, connected to Laravel Reverb -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
    <script>
        // Wrap in try-catch to prevent errors from breaking the page
        try {
            const DEBUG = @json((bool) config('app.debug'));
            const reverbPort = @json((int) config('broadcasting.connections.reverb.options.port'));
            Pusher.logToConsole = DEBUG;

            window.Echo = new Echo({
                broadcaster: 'reverb',
                key: @json(config('broadcasting.connections.reverb.key')),
                wsHost: @json(config('broadcasting.connections.reverb.options.host')),
                wsPort: reverbPort,
                wssPort: reverbPort,
                forceTLS: @json((bool) config('broadcasting.connections.reverb.options.useTLS')),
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
