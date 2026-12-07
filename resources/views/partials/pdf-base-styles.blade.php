{{-- Base CSS for server-rendered PDFs: embedded Arabic-capable font and locale direction. Include inside <style>. --}}
        @font-face {
            font-family: 'ArabicFont';
            src: url('{{ public_path('fonts/arial.ttf') }}') format('truetype');
        }
        body {
            font-family: 'ArabicFont', Arial, sans-serif;
            margin: 20px;
            direction: {{ app()->isLocale('ar') ? 'rtl' : 'ltr' }};
        }
