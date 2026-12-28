<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RewardStatus;
use App\Models\Group;
use App\Models\Order;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * The reward agent role and the page a scanned member card leads to.
 */
class RedeemRewardTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private User $agent;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->agent = $this->makeUser();
        $this->agent->syncRoles(['reward_agent']);
        $this->member = $this->makeUser(['points' => 100, 'score' => 500]);
    }

    private function reward(array $attributes = []): Reward
    {
        return Reward::create($attributes + ['name' => 'Ball', 'quantity' => 2, 'points' => 60, 'status' => RewardStatus::ACTIVE, 'group_id' => null]);
    }

    private function redeem(Reward $reward, ?string $requestId = null)
    {
        return $this->actingAs($this->agent)->post('/admin/redeem', [
            'card' => $this->member->cardCode(),
            'reward_id' => $reward->id,
            'request_id' => $requestId ?? (string) Str::uuid(),
        ]);
    }

    public function test_the_code_read_from_a_card_can_be_entered_on_the_redeem_page(): void
    {
        $this->actingAs($this->agent)->get('/admin/redeem')->assertOk()->assertSee('name="card"', false);

        // What the box on that page sends.
        $this->get('/admin/redeem?card='.$this->member->cardCode())->assertOk()->assertSee($this->member->name);
    }

    public function test_redeeming_takes_points_and_stock_and_records_a_received_order(): void
    {
        $reward = $this->reward();

        $this->redeem($reward)->assertSessionHas('success');

        $this->assertEquals(40, $this->member->fresh()->points);
        $this->assertEquals(500, $this->member->fresh()->score);
        $this->assertEquals(1, $reward->fresh()->quantity);
        $order = Order::sole();
        $this->assertEquals([$this->member->id, $this->agent->id, OrderStatus::COMPLETED, 60],
            [$order->user_id, $order->servant_id, (int) $order->status, (int) $order->points]);
        $this->assertDatabaseHas('point_histories', ['user_id' => $this->member->id, 'amount' => 60, 'points' => 40]);
    }

    public function test_the_same_form_sent_twice_charges_once(): void
    {
        $reward = $this->reward(['points' => 10]);
        $id = (string) Str::uuid();

        $this->redeem($reward, $id);
        $this->redeem($reward, $id)->assertSessionHas('error');

        $this->assertEquals(90, $this->member->fresh()->points);
        $this->assertSame(1, Order::count());
    }

    public function test_nothing_is_taken_when_the_member_may_not_have_the_reward(): void
    {
        $other = Group::factory()->create();
        $this->member->groups()->attach(Group::factory()->create());

        foreach ([
            $this->reward(['points' => 101, 'group_id' => $this->member->groups()->value('groups.id')]),
            $this->reward(['group_id' => $other->id]),
            $this->reward(['status' => RewardStatus::CANCELLED]),
            $this->reward(['quantity' => 0]),
        ] as $reward) {
            $this->redeem($reward)->assertSessionHas('error');
        }

        $this->assertEquals(100, $this->member->fresh()->points);
        $this->assertSame(0, Order::count());
    }

    public function test_the_page_shows_the_member_and_blocks_what_they_cannot_afford(): void
    {
        $this->reward(['name' => 'Cheap', 'points' => 10]);
        $this->reward(['name' => 'Dear', 'points' => 1000]);

        $response = $this->actingAs($this->agent)->get('/admin/redeem?card='.$this->member->cardCode())
            ->assertOk()
            ->assertSee($this->member->name)
            ->assertSeeInOrder(['Cheap', 'Dear'])
            ->assertDontSee(__('messages.redeem_bonus_link'))
            ->assertDontSee('notificationsToggle', false);

        $this->assertSame(1, substr_count($response->getContent(), 'name="request_id"') - substr_count($response->getContent(), 'btn-secondary w-100" disabled'));
        $this->get('/admin/redeem?card=unknown')->assertOk()->assertSee(__('messages.redeem_unknown_card'));
    }

    public function test_a_scanned_card_opens_the_redeem_page(): void
    {
        $path = '/admin/bonus-penalties/create?card='.$this->member->cardCode();

        $this->actingAs($this->agent)->get($path)
            ->assertRedirect(route('redeem.show', ['card' => $this->member->cardCode()]));
        $this->get($path.'&manual=1')->assertForbidden();
        $this->get('/admin/bonus-penalties/create')->assertForbidden();
    }

    public function test_an_agent_can_reach_nothing_else_in_the_dashboard(): void
    {
        $this->actingAs($this->agent);

        foreach (['/admin/users', '/admin/competitions', '/admin/rewards', '/admin/orders', '/admin/bonus-penalties', '/admin/settings', "/admin/users/{$this->member->id}/show"] as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->post('/admin/bonus-penalties', ['user_id' => $this->member->id, 'type' => 1, 'points' => 999, 'reason' => 'x'])->assertForbidden();
        $this->put("/admin/users/{$this->agent->id}/update-role", ['role' => 'admin'])->assertForbidden();
        $this->get('/admin')->assertRedirect(route('redeem.show'));
    }

    public function test_an_agent_can_sign_in_and_lands_on_the_redeem_page(): void
    {
        $this->agent->update(['password' => 'secret-pass']);

        $this->post('/admin/auth/login', ['membership_code' => $this->agent->membership_code, 'password' => 'secret-pass'])
            ->assertRedirect(route('redeem.show'));
        $this->assertAuthenticatedAs($this->agent);
    }

    public function test_members_cannot_redeem_and_admins_can_make_agents(): void
    {
        $this->actingAs($this->member)->get('/admin/redeem')->assertForbidden();

        $admin = $this->makeAdmin();
        $this->actingAs($admin)->put("/admin/users/{$this->member->id}/update-role", ['role' => 'reward_agent'])->assertRedirect();
        $this->assertTrue($this->member->fresh()->hasRole('reward_agent'));
    }
}
