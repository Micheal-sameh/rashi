<!-- Mobile Header -->
<header class="mobile-header">
    <button id="toggleSidebar" type="button" class="btn-menu" aria-label="{{ __('messages.menu') }}" aria-controls="sidebar"><i class="fas fa-bars" aria-hidden="true"></i></button>
    <button id="backButton" type="button" class="btn-menu" aria-label="{{ __('messages.back') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i></button>
</header>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
    <div class="brand">
        <div class="brand-inner">
            <img src="{{ $faviconUrl }}" alt="App Logo" data-fallback="{{ mb_substr(config('app.name', 'Rashi'), 0, 1) }}">
            <div>
                <p class="brand-title">{{ config('app.name', 'Rashi') }}</p>
                <p class="brand-subtitle">{{ $panelRoleLabel }}</p>
            </div>
        </div>
    </div>

    {{-- The menu itself is defined in App\View\Composers\SidebarComposer. --}}
    @auth
        <nav>
            <div class="nav-sections">
                @foreach ($navSections as $key => $section)
                    <div class="nav-section" data-section="{{ $key }}">
                        <button type="button" class="nav-section-toggle" aria-expanded="true">
                            <span class="nav-label nav-section-label">{{ __($section['label']) }}</span>
                            <i class="fas fa-chevron-down nav-section-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="nav-section-body">
                            <ul class="nav-section-list">
                                @foreach ($section['items'] as $item)
                                    <li>
                                        <a href="{{ route($item['route']) }}" @class(['active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                                            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                                            <span class="nav-label">
                                                {{ __($item['label']) }}
                                                @if ($item['badge'])
                                                    <span class="badge {{ $item['badgeClass'] }}">{{ $item['badge'] }}</span>
                                                @endif
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
        </nav>
    @endauth
</aside>
