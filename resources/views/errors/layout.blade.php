<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - {{ config('app.name', 'Rashi') }}</title>

    <script src="https://cdn.tailwindcss.com/3.4.17?plugins=forms,container-queries" integrity="sha384-1DcZPGeODWbGGjS/i/n4ULX/pEc0DPcKK2WhyuWEmBXRfzOwoVTDQBN9C3C5jJHK" crossorigin="anonymous"></script>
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
                        'on-tertiary-fixed-variant': '#4b4f6b',
                        'on-tertiary': '#ffffff',
                        'secondary-fixed-dim': '#c5c8e8',
                        'surface-container': '#f8f9fd',
                        'on-error': '#ffffff',
                        'error': '#d3273e',
                        'on-primary-fixed-variant': '#4730c7',
                        'on-secondary-container': '#3f4260',
                        'tertiary-fixed': '#dfe1f5',
                        'primary': '#5a3df0',
                        'surface-container-low': '#f5f6fc',
                        'background': '#f3f4fb',
                        'on-primary-container': '#e4defd',
                        'surface': '#f3f4fb',
                        'surface-variant': '#e1e3f1',
                        'surface-container-lowest': '#ffffff',
                        'secondary-fixed': '#e0e2fa',
                        'surface-dim': '#dcdef0',
                        'inverse-surface': '#242440',
                        'on-background': '#15162c',
                        'surface-container-high': '#e9ebf7',
                        'surface-container-highest': '#e1e3f1',
                        'primary-fixed': '#ece8fd',
                        'secondary-container': '#e0e2fa',
                        'on-primary-fixed': '#2a1f6e',
                        'on-secondary-fixed-variant': '#3f4260',
                        'on-surface': '#15162c',
                        'inverse-on-surface': '#eef0ff',
                        'outline-variant': '#e1e3f1',
                        'tertiary': '#4b4f6b',
                        'on-tertiary-fixed': '#1c1f33',
                        'on-secondary': '#ffffff',
                        'on-error-container': '#7a1626',
                        'error-container': '#fbe6e9',
                        'surface-bright': '#f3f4fb',
                        'outline': '#8d90a8',
                        'surface-tint': '#5a3df0',
                        'inverse-primary': '#c7bbfc',
                        'on-secondary-fixed': '#23264a',
                        'secondary': '#5c5f78',
                        'tertiary-fixed-dim': '#c3c6dd',
                        'on-tertiary-container': '#dde0f5',
                        'tertiary-container': '#5f6688',
                        'primary-fixed-dim': '#c7bbfc',
                        'primary-container': '#4730c7',
                        'on-primary': '#ffffff',
                        'on-surface-variant': '#5c5f78',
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
            box-shadow: 0px 1px 2px rgba(20, 21, 46, 0.035), 0px 8px 24px -4px rgba(20, 21, 46, 0.065);
        }
        .shadow-level-2 {
            box-shadow: 0px 4px 8px rgba(20, 21, 46, 0.05), 0px 16px 40px -8px rgba(20, 21, 46, 0.11);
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
