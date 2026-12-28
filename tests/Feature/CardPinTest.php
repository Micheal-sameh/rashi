<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CardPinTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('admin', 'web');
        $this->member = User::factory()->create();
        Sanctum::actingAs($this->member);
    }

    private function open(string $pin)
    {
        return $this->postJson('/api/v1/wallet/qr', ['pin' => $pin]);
    }

    private function hasPin(): bool
    {
        return $this->getJson('/api/v1/wallet/pin')->assertOk()->json('data.has_pin');
    }

    public function test_the_first_pin_becomes_the_members_own_and_cannot_be_replaced(): void
    {
        $this->assertFalse($this->hasPin());
        $this->open('1234')->assertOk()->assertJsonStructure(['data' => ['qr_svg']]);
        $this->assertTrue($this->hasPin());

        $this->open('9999')->assertStatus(422)->assertJsonMissingPath('data');
        $this->open('1234')->assertOk();
        // Typed on an Arabic keyboard.
        $this->open('١٢٣٤')->assertOk();

        $this->assertNotSame('1234', $this->member->fresh()->card_pin);
        $this->assertArrayNotHasKey('card_pin', $this->getJson('/api/v1/users/me')->json('data'));
        $this->assertArrayNotHasKey('card_pin', $this->member->fresh()->toArray());
    }

    public function test_only_four_digits_are_accepted(): void
    {
        foreach (['', '123', '12345', 'abcd'] as $pin) {
            $this->open($pin)->assertStatus(422);
        }
        $this->assertFalse($this->hasPin());
    }

    public function test_five_wrong_tries_lock_the_card_even_for_the_right_pin(): void
    {
        $this->open('1234')->assertOk();
        foreach (range(1, 5) as $try) {
            $this->open('0000')->assertStatus(422);
        }
        $this->open('1234')->assertStatus(429)->assertJsonMissingPath('data');

        // Another member is not locked out with them.
        Sanctum::actingAs(User::factory()->create());
        $this->open('5678')->assertOk();

        $this->travel(16)->minutes();
        Sanctum::actingAs($this->member);
        $this->open('1234')->assertOk();
    }

    public function test_only_an_admin_can_reset_a_forgotten_pin(): void
    {
        $this->open('1234')->assertOk();
        $url = "/admin/users/{$this->member->id}/card-pin";

        $this->actingAs($this->member, 'web')->delete($url)->assertForbidden();
        $this->assertNotNull($this->member->fresh()->card_pin);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin, 'web')->get("/admin/users/{$this->member->id}/show")->assertSee($url);
        $this->actingAs($admin, 'web')->delete($url)->assertRedirect();
        $this->assertNull($this->member->fresh()->card_pin);
    }
}
