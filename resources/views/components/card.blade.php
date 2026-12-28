{{--
    A card. The slot goes inside the card body.
      plain        without the usual rounded corners and shadow
      :body        false when the slot brings its own header, body or table
      body-class   extra classes for the card body
--}}
@props(['plain' => false, 'body' => true, 'bodyClass' => ''])
<div {{ $attributes->class(['card', 'rounded-4 shadow-soft' => ! $plain]) }}>
    @if ($body)
        <div @class(['card-body', $bodyClass])>
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</div>
