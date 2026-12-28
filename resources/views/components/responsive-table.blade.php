{{--
    A table that scrolls sideways on narrow screens. Slots: head (the <th> cells), the default slot (the <tr> rows) and an optional footer.
    Classes go to the scrolling wrapper, e.g. class="d-none d-md-block" when a card list replaces it on phones.
--}}
@props(['tableClass' => 'table table-hover align-middle mb-0', 'headClass' => '', 'bodyId' => null])
<div {{ $attributes->class('table-responsive') }}>
    <table class="{{ $tableClass }}">
        <thead @if ($headClass) class="{{ $headClass }}" @endif>
            <tr>
                {{ $head }}
            </tr>
        </thead>
        <tbody @if ($bodyId) id="{{ $bodyId }}" @endif>
            {{ $slot }}
        </tbody>
    </table>
    {{ $footer ?? '' }}
</div>
