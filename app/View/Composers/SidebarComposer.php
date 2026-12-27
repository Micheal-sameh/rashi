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
 * Supplies the layout/sidebar with the active menu entry, admin flag and badge counts.
 */
class SidebarComposer
{
    /** Sidebar key => route name pattern that marks it active. */
    private const ACTIVE_ROUTE_PATTERNS = [
        'users' => 'users.*',
        'leaderboard' => 'users.leaderboard',
        'competitions' => 'competitions.*',
        'quizzes' => 'quizzes.*',
        'questions' => 'questions.*',
        'settings' => 'settings.*',
        'groups' => 'groups.*',
        'bonus-penalties' => 'bonus-penalties.*',
        'rewards' => 'rewards.*',
        'orders' => 'orders.*',
        'notifications' => 'notifications.*',
        'about_us' => 'about_us.*',
        'terms' => 'terms.*',
        'social-media' => 'social-media.*',
        'info-videos' => 'info-videos.*',
    ];

    private const BADGE_CACHE_SECONDS = 60;

    public function compose(View $view): void
    {
        $user = Auth::user();
        $isAdmin = (bool) $user?->hasRole('admin');

        $view->with([
            'activeRoutes' => $this->activeRoutes(),
            'isAdmin' => $isAdmin,
            'pendingApprovals' => $isAdmin ? $this->pendingApprovals() : 0,
            'pendingOrdersCount' => $isAdmin ? $this->pendingOrders() : 0,
            'recentNotifications' => $isAdmin ? Notification::latest()->take(5)->get() : collect(),
            'panelRoleLabel' => __($isAdmin ? 'messages.admin_users' : 'messages.role_reward_agent'),
        ]);
    }

    /** @return array<string, bool> */
    private function activeRoutes(): array
    {
        $route = request()->route();

        return array_map(
            fn (string $pattern) => (bool) $route?->named($pattern),
            self::ACTIVE_ROUTE_PATTERNS
        );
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
