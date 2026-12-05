<?php

namespace Tests\Feature;

use App\View\Composers\SidebarComposer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarComposerTest extends TestCase
{
    use RefreshDatabase;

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
        $this->assertCount(15, $data['activeRoutes']);
        $this->assertSame([false], array_values(array_unique($data['activeRoutes'])));
    }

    public function test_active_route_follows_the_current_route_name(): void
    {
        $route = app('router')->getRoutes()->getByName('competitions.index');
        $request = request()->duplicate();
        $request->setRouteResolver(fn () => $route);
        app()->instance('request', $request);

        $active = $this->composed()['activeRoutes'];

        $this->assertTrue($active['competitions']);
        $this->assertFalse($active['users']);
    }
}
