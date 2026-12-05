<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\Reward;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderCreated::class, OrderCancelled::class]);
    }

    public function test_store_deducts_points_and_stock(): void
    {
        $user = User::factory()->create(['points' => 500]);
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);
        $this->actingAs($user);

        $order = app(OrderService::class)->store($reward->id, 2);

        $this->assertEquals(200, $order->points);
        $this->assertSame(300, $user->fresh()->points);
        $this->assertSame(3, $reward->fresh()->quantity);
        $this->assertDatabaseHas('point_histories', ['user_id' => $user->id, 'amount' => 200]);
        Event::assertDispatched(OrderCreated::class);
    }

    public function test_store_rolls_back_when_points_are_insufficient(): void
    {
        $user = User::factory()->create(['points' => 150]);
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);
        $this->actingAs($user);

        try {
            app(OrderService::class)->store($reward->id, 2);
            $this->fail('Expected an exception for insufficient points.');
        } catch (\Exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->assertSame(150, $user->fresh()->points);
        $this->assertSame(5, $reward->fresh()->quantity);
        $this->assertSame(0, Order::count());
        Event::assertNotDispatched(OrderCreated::class);
    }

    public function test_cancel_returns_points_and_stock(): void
    {
        $user = User::factory()->create(['points' => 500]);
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);
        $this->actingAs($user);

        $service = app(OrderService::class);
        $order = $service->store($reward->id, 2);

        $service->cancel($order->id);

        $this->assertSame(500, $user->fresh()->points);
        $this->assertSame(5, $reward->fresh()->quantity);
        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        Event::assertDispatched(OrderCancelled::class);
    }
}
