@php
    // previous() follows the Referer header, which another site can set.
    $back = url()->previous();
    if (! str_starts_with($back, rtrim(url('/'), '/').'/')) {
        $back = url('/');
    }
@endphp
<main class="min-h-screen flex items-center justify-center p-gutter">
    <div class="max-w-lg w-full bg-surface-container-lowest rounded-2xl shadow-level-2 p-12 text-center">
        <span class="material-symbols-outlined text-6xl text-primary" aria-hidden="true">{{ $icon }}</span>
        <p class="font-display text-display text-primary">{{ $code }}</p>
        <h1 class="font-headline-md text-headline-md text-on-surface mb-stack_sm">{{ $heading }}</h1>
        <p class="font-body-lg text-body-lg text-on-surface-variant mb-stack_lg">{{ $description }}</p>
        <a href="{{ $back }}"
            class="inline-flex items-center justify-center gap-2 bg-primary text-on-primary font-title-lg text-title-lg px-8 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            {{ __('messages.error_try_again') }}
        </a>
    </div>
</main>
