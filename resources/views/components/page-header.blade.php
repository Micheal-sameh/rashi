{{--
    The green banner at the top of a page.
      actions   slot with the page's buttons
      stats     slot of <div><i/><dt/><dd/></div> tiles shown inside the banner
    Stat cards or a search card placed right after it float over its lower edge (css/design.css).
--}}
@props(['icon' => null, 'title', 'subtitle' => null])

<div class="rs-page-header">
    <div class="rs-page-header-top">
        <div class="rs-page-header-titles">
            @if($icon)
                <div class="rs-page-icon"><i class="fa {{ $icon }}" aria-hidden="true"></i></div>
            @endif
            <div>
                <h1 class="rs-headline-lg mb-0">{{ $title }}</h1>
                @if($subtitle)
                    <p class="rs-body-lg mb-0">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @isset($actions)
            <div class="rs-page-header-actions">
                {{ $actions }}
            </div>
        @endisset
    </div>
    @isset($stats)
        <dl class="rs-page-header-stats">
            {{ $stats }}
        </dl>
    @endisset
</div>
