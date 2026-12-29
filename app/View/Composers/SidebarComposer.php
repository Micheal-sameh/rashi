<?php

namespace App\View\Composers;

use App\Enums\BonusPenaltyStatus;
use App\Enums\OrderStatus;
use App\Models\BonusPenalty;
use App\Models\Notification;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Supplies the dashboard layout: the sidebar menu, the admin flag and the badge counts.
 */
class SidebarComposer
{
    /**
     * The admin's menu, by section. Each item is [route, icon, label key, route names that light it up].
     * The patterns must not overlap, so that only one item is ever active.
     */
    private const MENU = [
        'user-management' => ['user_management', [
            ['users.index', 'fa-users', 'users', ['users.index', 'users.show']],
            ['users.admins', 'fa-user-shield', 'admin_users', ['users.admins']],
            ['families.index', 'fa-house-user', 'families', ['families.*']],
            ['user-history.index', 'fa-history', 'user_history', ['user-history.*']],
            ['users.leaderboard', 'fa-trophy', 'leaderboard', ['users.leaderboard']],
        ]],
        'competitions' => ['competitions_section', [
            ['competitions.index', 'fa-flag', 'competitions', ['competitions.*']],
            ['quizzes.index', 'fa-question-circle', 'quizzes', ['quizzes.*']],
            ['questions.index', 'fa-edit', 'questions', ['questions.*']],
        ]],
        'points-rewards' => ['points_rewards', [
            ['redeem.show', 'fa-qrcode', 'redeem_reward', ['redeem.*']],
            ['bonus-penalties.index', 'fa-balance-scale', 'bonus-penalties', ['bonus-penalties.index', 'bonus-penalties.create', 'bonus-penalties.show']],
            ['bonus-penalties.pending', 'fa-clock', 'pending_approvals', ['bonus-penalties.pending']],
            ['point-transfers.index', 'fa-exchange-alt', 'point_transfers', ['point-transfers.*']],
            ['rewards.index', 'fa-gift', 'rewards', ['rewards.*']],
            ['orders.index', 'fa-shopping-cart', 'orders', ['orders.*']],
        ]],
        'system-settings' => ['system_settings', [
            ['settings.index', 'fa-cog', 'settings', ['settings.*']],
            ['services.index', 'fa-church', 'services', ['services.*']],
            ['groups.index', 'fa-layer-group', 'groups', ['groups.index', 'groups.create', 'groups.edit', 'groups.usersedit']],
            ['groups.competitions', 'fa-project-diagram', 'groups_competitions', ['groups.competitions*']],
            ['notifications.index', 'fa-bell', 'notifications', ['notifications.*']],
        ]],
        'content-management' => ['content_management', [
            ['about_us.show', 'fa-info-circle', 'about_us', ['about_us.*']],
            ['terms.show', 'fa-file-contract', 'terms', ['terms.*']],
            ['social-media.index', 'fa-share-alt', 'social_media', ['social-media.*']],
            ['info-videos.index', 'fa-video', 'info_videos', ['info-videos.*']],
        ]],
    ];

    /** A reward agent has the redeem page and nothing else. */
    private const AGENT_ROUTES = ['redeem.show'];

    private const BADGE_CACHE_SECONDS = 60;

    public function compose(View $view): void
    {
        $user = Auth::user();
        $isAdmin = (bool) $user?->hasRole('admin');

        $pendingApprovals = $isAdmin ? $this->pendingApprovals() : 0;
        $pendingOrders = $isAdmin ? $this->pendingOrders() : 0;

        $view->with([
            'navSections' => $this->menu($isAdmin, [
                'bonus-penalties.pending' => [$pendingApprovals, 'bg-danger'],
                'orders.index' => [$pendingOrders, 'bg-warning text-dark'],
            ]),
            'isAdmin' => $isAdmin,
            'pendingApprovals' => $pendingApprovals,
            'pendingOrdersCount' => $pendingOrders,
            'recentNotifications' => $isAdmin ? Notification::latest()->take(5)->get() : collect(),
            'panelRoleLabel' => __($isAdmin ? 'messages.admin_users' : 'messages.role_reward_agent'),
        ]);
    }

    /**
     * @param  array<string, array{int, string}>  $badges  count and badge colour, by route
     * @return array<string, array{label: string, items: list<array{route: string, icon: string, label: string, active: bool, badge: int, badgeClass: string}>}>
     */
    private function menu(bool $isAdmin, array $badges): array
    {
        $current = request()->route();
        $sections = [];

        foreach (self::MENU as $key => [$label, $items]) {
            foreach ($items as [$route, $icon, $itemLabel, $patterns]) {
                if (! $isAdmin && ! in_array($route, self::AGENT_ROUTES, true)) {
                    continue;
                }

                $sections[$key]['label'] = 'messages.'.$label;
                $sections[$key]['items'][] = [
                    'route' => $route,
                    'icon' => $icon,
                    'label' => 'messages.'.$itemLabel,
                    'active' => (bool) $current?->named(...$patterns),
                    'badge' => $badges[$route][0] ?? 0,
                    'badgeClass' => $badges[$route][1] ?? '',
                ];
            }
        }

        return $sections;
    }

    private function pendingApprovals(): int
    {
        return Cache::remember(
            'layout.pending_approvals',
            self::BADGE_CACHE_SECONDS,
            fn () => BonusPenalty::where('status', BonusPenaltyStatus::PENDING_APPROVAL)->count()
        );
    }

    private function pendingOrders(): int
    {
        return Cache::remember(
            'layout.pending_orders',
            self::BADGE_CACHE_SECONDS,
            fn () => Order::where('status', OrderStatus::PENDING)->count()
        );
    }
}
