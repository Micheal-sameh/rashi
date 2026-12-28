{{--
    A Bootstrap popup. The slot goes under the header: usually .modal-body and .modal-footer, or a form holding both.
      title           slot or string; gives the standard header with a close button (white on a coloured header)
      header-class    colours of that header, e.g. "bg-primary text-white"
      title-class     extra classes for the heading
      size            modal-md, modal-lg...
      content-class   extra classes for the box
      :centered       false to open at the top of the screen
    Leave the title out to write a custom header inside the slot.
--}}
@props(['id', 'title' => null, 'headerClass' => '', 'titleClass' => '', 'size' => '', 'contentClass' => '', 'centered' => true])
<div {{ $attributes->class('modal fade') }} id="{{ $id }}" tabindex="-1" @if ($title) aria-labelledby="{{ $id }}Label" @endif aria-hidden="true">
    <div @class(['modal-dialog', 'modal-dialog-centered' => $centered, $size])>
        <div @class(['modal-content', $contentClass])>
            @if ($title)
                <div @class(['modal-header', $headerClass])>
                    <h5 @class(['modal-title', $titleClass]) id="{{ $id }}Label">{{ $title }}</h5>
                    <button type="button" @class(['btn-close', 'btn-close-white' => str_contains($headerClass, 'text-white')])
                        data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
