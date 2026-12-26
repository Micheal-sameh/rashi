<!DOCTYPE html>
<html lang="@yield('lang', 'ar')" dir="@yield('dir', 'rtl')">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#c8553d">
    <title>{{ config('wallet.organization_name') }}</title>
    @section('manifest')
        <link rel="manifest" href="{{ route('member.manifest') }}">
    @show
    <link rel="apple-touch-icon" href="{{ asset('wallet/logo.png') }}">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; padding: 16px; box-sizing: border-box; font-family: system-ui, sans-serif; background: #fbf5f2; color: #1b1b1b; }
        .card, dialog { width: min(100%, 360px); box-sizing: border-box; border: 0; border-radius: 20px; padding: 24px; text-align: center; background: #fff; box-shadow: 0 8px 24px rgba(0, 0, 0, .12); }
        dialog::backdrop { background: rgba(0, 0, 0, .5); }
        img { max-width: 100%; }
        .points { font-size: 2rem; font-weight: 700; color: #c8553d; margin: 4px 0 16px; }
        .button { display: block; width: 100%; box-sizing: border-box; margin-top: 8px; padding: 14px; border: 0; border-radius: 10px; background: #c8553d; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .link { background: none; border: 0; padding: 12px; font: inherit; color: #555; cursor: pointer; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    @yield('content')
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
        }
    </script>
</body>
</html>
