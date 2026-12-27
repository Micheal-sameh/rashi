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

    @auth
        @php
            $navSections = [
                [
                    'key' => 'user-management',
                    'icon' => 'fa-users-cog',
                    'label' => 'messages.user_management',
                    'items' => [
                        ['route' => 'users.index', 'icon' => 'fa-users', 'label' => 'messages.users', 'active' => $activeRoutes['users']],
                        ['route' => 'users.admins', 'icon' => 'fa-user-shield', 'label' => 'messages.admin_users', 'active' => request()->routeIs('users.admins')],
                        ['route' => 'families.index', 'icon' => 'fa-house-user', 'label' => 'messages.families', 'active' => request()->routeIs('families.*')],
                        ['route' => 'user-history.index', 'icon' => 'fa-history', 'label' => 'messages.user_history', 'active' => request()->routeIs('user-history.*')],
                        ['route' => 'users.leaderboard', 'icon' => 'fa-trophy', 'label' => 'messages.leaderboard', 'active' => $activeRoutes['leaderboard']],
                    ],
                ],
                [
                    'key' => 'competitions',
                    'icon' => 'fa-graduation-cap',
                    'label' => 'messages.competitions_section',
                    'items' => [
                        ['route' => 'competitions.index', 'icon' => 'fa-flag', 'label' => 'messages.competitions', 'active' => $activeRoutes['competitions']],
                        ['route' => 'quizzes.index', 'icon' => 'fa-question-circle', 'label' => 'messages.quizzes', 'active' => $activeRoutes['quizzes']],
                        ['route' => 'questions.index', 'icon' => 'fa-edit', 'label' => 'messages.questions', 'active' => $activeRoutes['questions']],
                    ],
                ],
                [
                    'key' => 'points-rewards',
                    'icon' => 'fa-coins',
                    'label' => 'messages.points_rewards',
                    'items' => array_values(array_filter([
                        ['route' => 'redeem.show', 'icon' => 'fa-qrcode', 'label' => 'messages.redeem_reward', 'active' => request()->routeIs('redeem.*')],
                        ['route' => 'bonus-penalties.index', 'icon' => 'fa-balance-scale', 'label' => 'messages.bonus-penalties', 'active' => $activeRoutes['bonus-penalties']],
                        $isAdmin ? ['route' => 'bonus-penalties.pending', 'icon' => 'fa-clock', 'label' => 'messages.pending_approvals', 'active' => request()->routeIs('bonus-penalties.pending'), 'badge' => $pendingApprovals, 'badgeClass' => 'bg-danger'] : null,
                        $isAdmin ? ['route' => 'point-transfers.index', 'icon' => 'fa-exchange-alt', 'label' => 'messages.point_transfers', 'active' => request()->routeIs('point-transfers.*')] : null,
                        ['route' => 'rewards.index', 'icon' => 'fa-gift', 'label' => 'messages.rewards', 'active' => $activeRoutes['rewards']],
                        ['route' => 'orders.index', 'icon' => 'fa-shopping-cart', 'label' => 'messages.orders', 'active' => $activeRoutes['orders'], 'badge' => $pendingOrdersCount, 'badgeClass' => 'bg-warning text-dark'],
                    ])),
                ],
                [
                    'key' => 'system-settings',
                    'icon' => 'fa-cogs',
                    'label' => 'messages.system_settings',
                    'items' => [
                        ['route' => 'settings.index', 'icon' => 'fa-cog', 'label' => 'messages.settings', 'active' => $activeRoutes['settings']],
                        ['route' => 'services.index', 'icon' => 'fa-church', 'label' => 'messages.services', 'active' => request()->routeIs('services.*')],
                        ['route' => 'groups.index', 'icon' => 'fa-layer-group', 'label' => 'messages.groups', 'active' => $activeRoutes['groups']],
                        ['route' => 'groups.competitions', 'icon' => 'fa-project-diagram', 'label' => 'messages.groups_competitions', 'active' => request()->routeIs('groups.competitions*')],
                        ['route' => 'notifications.index', 'icon' => 'fa-bell', 'label' => 'messages.notifications', 'active' => $activeRoutes['notifications']],
                    ],
                ],
                [
                    'key' => 'content-management',
                    'icon' => 'fa-folder',
                    'label' => 'messages.content_management',
                    'items' => [
                        ['route' => 'about_us.show', 'icon' => 'fa-info-circle', 'label' => 'messages.about_us', 'active' => $activeRoutes['about_us']],
                        ['route' => 'terms.show', 'icon' => 'fa-file-contract', 'label' => 'messages.terms', 'active' => $activeRoutes['terms']],
                        ['route' => 'social-media.index', 'icon' => 'fa-share-alt', 'label' => 'messages.social_media', 'active' => $activeRoutes['social-media']],
                        ['route' => 'info-videos.index', 'icon' => 'fa-video', 'label' => 'messages.info_videos', 'active' => $activeRoutes['info-videos']],
                    ],
                ],
            ];

            // A reward agent has the redeem page and nothing else.
            if (! $isAdmin) {
                $navSections = [[
                    'key' => 'points-rewards',
                    'icon' => 'fa-coins',
                    'label' => 'messages.points_rewards',
                    'items' => [['route' => 'redeem.show', 'icon' => 'fa-qrcode', 'label' => 'messages.redeem_reward', 'active' => request()->routeIs('redeem.*')]],
                ]];
            }
        @endphp
        <nav>
            <div class="nav-sections">
                @foreach ($navSections as $section)
                    <div class="nav-section" data-section="{{ $section['key'] }}">
                        <button type="button" class="nav-section-toggle" aria-expanded="true">
                            <i class="fas {{ $section['icon'] }}"></i>
                            <span class="nav-label nav-section-label">{{ __($section['label']) }}</span>
                            <i class="fas fa-chevron-down nav-section-chevron"></i>
                        </button>
                        <div class="nav-section-body">
                            <ul class="nav-section-list">
                                @foreach ($section['items'] as $item)
                                    <li>
                                        <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}">
                                            <i class="fas {{ $item['icon'] }}"></i>
                                            <span class="nav-label">{{ __($item['label']) }}
                                                @if(!empty($item['badge']))
                                                    <span class="badge {{ $item['badgeClass'] ?? 'bg-danger' }} ms-2">{{ $item['badge'] }}</span>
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
