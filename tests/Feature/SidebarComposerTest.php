<?php

namespace Tests\Feature;

use App\View\Composers\SidebarComposer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class SidebarComposerTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private function composed(): array
    {
        $view = view('errors.404');
        app(SidebarComposer::class)->compose($view);

        return $view->getData();
    }

    public function test_guest_gets_empty_badges_and_no_active_entries(): void
    {
        $data = $this->composed();

        $this->assertFalse($data['isAdmin']);
        $this->assertSame(0, $data['pendingApprovals']);
        $this->assertSame(0, $data['pendingOrdersCount']);
        $this->assertCount(0, $data['recentNotifications']);
        // A reward agent's menu is all a non-admin gets.
        $this->assertSame(['redeem.show'], array_column($this->items($data), 'route'));
        $this->assertSame([], $this->activeItems($data));
    }

    public function test_exactly_one_item_is_active_even_on_pages_under_another_item(): void
    {
        $this->seedRoles();
        $this->actingAs($this->makeAdmin());

        foreach ([
            'competitions.index' => 'competitions.index',
            'users.show' => 'users.index',
            'users.admins' => 'users.admins',
            'users.leaderboard' => 'users.leaderboard',
            'groups.edit' => 'groups.index',
            'groups.competitions' => 'groups.competitions',
            'bonus-penalties.show' => 'bonus-penalties.index',
            'bonus-penalties.pending' => 'bonus-penalties.pending',
        ] as $page => $item) {
            $this->visit($page);

            $this->assertSame([$item], $this->activeItems($this->composed()), $page);
        }
    }

    private function visit(string $name): void
    {
        $route = app('router')->getRoutes()->getByName($name);
        $request = request()->duplicate();
        $request->setRouteResolver(fn () => $route);
        app()->instance('request', $request);
    }

    private function items(array $data): array
    {
        return array_merge(...array_values(array_column($data['navSections'], 'items')));
    }

    private function activeItems(array $data): array
    {
        return array_values(array_column(array_filter($this->items($data), fn ($item) => $item['active']), 'route'));
    }
}
