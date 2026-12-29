@extends('member.layout')

@section('content')
    <main class="card">
        <img src="{{ asset('wallet/hero.png') }}" alt="راشي ورافي">
        <h1>{{ $user->name }}</h1>
        <p class="points">{{ (int) $user->points }} طايو</p>

        @forelse ($wallets as $platform => $wallet)
            @include('member.wallet-button')
        @empty
            <p>المحفظة غير متاحة حالياً</p>
        @endforelse
    </main>

    @if ($wallets)
        <dialog id="wallet-prompt" aria-labelledby="wallet-prompt-title">
            <img src="{{ asset('wallet/hero.png') }}" alt="">
            <h2 id="wallet-prompt-title">{{ $user->name }}</h2>
            <p class="points">{{ (int) $user->points }} طايو</p>
            @foreach ($wallets as $platform => $wallet)
                @include('member.wallet-button')
            @endforeach
            <button type="button" class="link" id="wallet-later">لاحقاً</button>
        </dialog>
    @endif

    <form method="POST" action="{{ route('member.logout') }}">
        @csrf
        <button type="submit" class="link">تسجيل الخروج</button>
    </form>

    <script>
        (() => {
            const ua = navigator.userAgent;
            const isApple = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const isAndroid = /Android/.test(ua);

            // A phone only gets its own wallet's button.
            document.querySelectorAll('[data-wallet]').forEach((button) => {
                button.hidden = (isApple && button.dataset.wallet === 'google')
                    || (isAndroid && button.dataset.wallet === 'apple');
            });

            const dialog = document.getElementById('wallet-prompt');
            if (!dialog) return;

            const laterKey = 'walletLater-{{ $user->id }}';
            if (@json((bool) session('just_logged_in'))) sessionStorage.removeItem(laterKey);

            const buttons = [...dialog.querySelectorAll('[data-wallet]')].filter((button) => !button.hidden);
            const added = buttons.some((button) => button.dataset.added === '1');
            if (!buttons.length || added || sessionStorage.getItem(laterKey)) return;

            // Closing by "later", Escape or adding all count as dismissed.
            dialog.addEventListener('close', () => sessionStorage.setItem(laterKey, '1'));
            document.getElementById('wallet-later').addEventListener('click', () => dialog.close());
            buttons.forEach((button) => button.addEventListener('click', () => dialog.close()));
            dialog.showModal();
        })();
    </script>
@endsection
