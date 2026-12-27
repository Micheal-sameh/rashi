<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - {{ config('app.name', 'Rashi') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    {{-- Self-hosted: the CDN redirects without CORS headers, so the browser blocked it --}}
    <script src="{{ asset('js/tailwind-3.4.17.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'on-tertiary-fixed-variant': '#4d564d',
                        'on-tertiary': '#ffffff',
                        'secondary-fixed-dim': '#c8d2c8',
                        'surface-container': '#eef3ee',
                        'on-error': '#ffffff',
                        'error': '#d3273e',
                        'on-primary-fixed-variant': '#1b5e20',
                        'on-secondary-container': '#384038',
                        'tertiary-fixed': '#e8eee8',
                        'primary': '#2e7d32',
                        'surface-container-low': '#f8faf8',
                        'background': '#f4f7f4',
                        'on-primary-container': '#d5ecd6',
                        'surface': '#f4f7f4',
                        'surface-variant': '#dfe6df',
                        'surface-container-lowest': '#ffffff',
                        'secondary-fixed': '#e8eee8',
                        'surface-dim': '#d8e0d8',
                        'inverse-surface': '#293029',
                        'on-background': '#1b1b1b',
                        'surface-container-high': '#e8eee8',
                        'surface-container-highest': '#dfe6df',
                        'primary-fixed': '#e3f1e4',
                        'secondary-container': '#e8eee8',
                        'on-primary-fixed': '#0f3d13',
                        'on-secondary-fixed-variant': '#384038',
                        'on-surface': '#1b1b1b',
                        'inverse-on-surface': '#eef3ee',
                        'outline-variant': '#dfe6df',
                        'tertiary': '#4d564d',
                        'on-tertiary-fixed': '#1b1b1b',
                        'on-secondary': '#ffffff',
                        'on-error-container': '#7a1626',
                        'error-container': '#fbe6e9',
                        'surface-bright': '#f4f7f4',
                        'outline': '#878f87',
                        'surface-tint': '#2e7d32',
                        'inverse-primary': '#b7d9b9',
                        'on-secondary-fixed': '#293029',
                        'secondary': '#586058',
                        'tertiary-fixed-dim': '#c8d2c8',
                        'on-tertiary-container': '#e8eee8',
                        'tertiary-container': '#5c665c',
                        'primary-fixed-dim': '#b7d9b9',
                        'primary-container': '#1b5e20',
                        'on-primary': '#ffffff',
                        'on-surface-variant': '#586058',
                    },
                    borderRadius: {
                        DEFAULT: '0.25rem',
                        lg: '0.5rem',
                        xl: '0.75rem',
                        full: '9999px',
                    },
                    spacing: {
                        gutter: '24px',
                        stack_lg: '24px',
                        sidebar_width: '260px',
                        container_padding: '32px',
                        stack_md: '16px',
                        stack_sm: '8px',
                    },
                    fontFamily: {
                        'headline-lg': ['Inter'],
                        'headline-lg-mobile': ['Inter'],
                        'title-lg': ['Inter'],
                        'headline-md': ['Inter'],
                        'body-lg': ['Inter'],
                        'label-md': ['Inter'],
                        'display': ['Inter'],
                        'body-md': ['Inter'],
                    },
                    fontSize: {
                        'headline-lg': ['32px', { lineHeight: '1.3', letterSpacing: '-0.01em', fontWeight: '700' }],
                        'headline-lg-mobile': ['28px', { lineHeight: '1.3', fontWeight: '700' }],
                        'title-lg': ['20px', { lineHeight: '1.5', fontWeight: '600' }],
                        'headline-md': ['24px', { lineHeight: '1.4', fontWeight: '600' }],
                        'body-lg': ['16px', { lineHeight: '1.6', fontWeight: '400' }],
                        'label-md': ['12px', { lineHeight: '1', letterSpacing: '0.05em', fontWeight: '600' }],
                        'display': ['48px', { lineHeight: '1.2', letterSpacing: '-0.02em', fontWeight: '700' }],
                        'body-md': ['14px', { lineHeight: '1.6', fontWeight: '400' }],
                    },
                },
            },
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .icon-fill {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .shadow-level-1 {
            box-shadow: 0px 1px 2px rgba(27, 27, 27, 0.035), 0px 8px 24px -4px rgba(27, 27, 27, 0.065);
        }
        .shadow-level-2 {
            box-shadow: 0px 4px 8px rgba(27, 27, 27, 0.05), 0px 16px 40px -8px rgba(27, 27, 27, 0.11);
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        /* Inter has no Arabic glyphs; use a proper Arabic face (Tailwind font-* utilities set Inter explicitly). */
        [dir="rtl"] body,
        [dir="rtl"] [class*="font-"]:not(.material-symbols-outlined) {
            font-family: 'Cairo', 'Inter', sans-serif;
            letter-spacing: 0;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-background text-on-surface antialiased">
    @yield('content')
</body>
</html>
