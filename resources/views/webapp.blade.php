<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4caf50">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>راشي ورافي</title>
    <link rel="manifest" href="{{ asset('webapp/manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('webapp/img/app_logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('webapp/img/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-title" content="راشي ورافي">
    <link rel="stylesheet" href="{{ asset('webapp/app.css') }}?v={{ filemtime(public_path('webapp/app.css')) }}">
</head>
<body>
    <!-- The splash is in the page itself, so it shows before the script has run. -->
    <div id="app"><div class="splash" role="img" aria-label="راشي ورافي"></div></div>
    <noscript>يحتاج هذا التطبيق إلى تشغيل JavaScript.</noscript>
    <script type="application/json" id="boot">{!! json_encode([
        'signedIn' => $signedIn,
        'justLoggedIn' => $justLoggedIn,
        'error' => $errors->first('membership_code') ?: null,
        'assets' => asset('webapp'),
        'urls' => [
            'api' => url('/api'),
            'login' => route('webapp.login'),
            'token' => route('webapp.token'),
            'switch' => route('webapp.switch'),
            'logout' => route('webapp.logout'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script src="{{ asset('webapp/app.js') }}?v={{ filemtime(public_path('webapp/app.js')) }}" defer></script>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
        }
    </script>
</body>
</html>
