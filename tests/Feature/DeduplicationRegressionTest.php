<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyType;
use App\Enums\CompetitionStatus;
use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Listeners\SendOrderNotification;
use App\Models\FcmToken;
use App\Models\Order;
use App\Models\Reward;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\FamilyService;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Mockery;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * Guards the code paths that were merged when removing duplicated logic.
 */
class DeduplicationRegressionTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_enum_helpers_return_locale_labels(): void
    {
        app()->setLocale('en');
        $this->assertSame('Active', CompetitionStatus::getStringValue(CompetitionStatus::ACTIVE));
        $this->assertSame([1, 2, 3, 4], CompetitionStatus::getValues());
        $this->assertSame(['name' => 'Completed', 'value' => OrderStatus::COMPLETED], OrderStatus::options()[0]);

        app()->setLocale('ar');
        $this->assertSame('مكافأة', BonusPenaltyType::getStringValue(BonusPenaltyType::BONUS));
    }

    public function test_order_pending_label_has_no_stray_whitespace(): void
    {
        app()->setLocale('en');

        $this->assertSame('Pending', OrderStatus::getStringValue(OrderStatus::PENDING));
    }

    public function test_reward_pages_show_flash_messages_once(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();

        foreach (['rewards.index', 'rewards.create'] as $route) {
            foreach (['success', 'error'] as $type) {
                $message = "Flash-{$type}-on-{$route}";

                $html = $this->actingAs($admin)
                    ->withSession([$type => $message])
                    ->get(route($route))
                    ->assertOk()
                    ->getContent();

                $this->assertSame(1, substr_count($html, $message), "{$type} message on {$route} should render once");
            }
        }
    }

    public function test_enum_rejects_unknown_value_with_its_own_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid competition status value: 99');

        CompetitionStatus::getStringValue(99);
    }

    public function test_family_code_is_read_from_the_start_of_the_membership_code(): void
    {
        $this->assertSame('E1C2F34', User::familyCodeFrom('E1C2F34NR5'));
        $this->assertNull(User::familyCodeFrom('XE1C2F34NR5'));
        $this->assertNull(User::familyCodeFrom(null));
    }

    public function test_family_total_counts_distinct_families(): void
    {
        User::factory()->inFamily(1, 1)->create();
        User::factory()->inFamily(1, 2)->create();
        User::factory()->inFamily(2, 1)->create();
        User::factory()->create(['membership_code' => 'NOT-A-FAMILY']);

        $this->assertSame(2, app(UserRepository::class)->getTotalFamilies());
        $this->assertSame(2, app(FamilyService::class)->totalCount());
    }

    public function test_order_notification_goes_to_every_device_of_user_and_servant(): void
    {
        $order = $this->orderWithRecipients(userTokens: ['u1', 'u2'], servantTokens: ['s1']);

        $firebase = Mockery::mock(FirebaseService::class);
        $firebase->shouldReceive('sendToDevice')
            ->times(3)
            ->withArgs(fn ($token, $title) => in_array($token, ['u1', 'u2', 's1'], true)
                && $title === __('messages.order_cancelled'))
            ->andReturnTrue();

        (new SendOrderNotification($firebase))->handle(new OrderCancelled($order));
    }

    public function test_order_notification_skips_missing_servant(): void
    {
        $order = $this->orderWithRecipients(userTokens: ['u1'], servantTokens: null);

        $firebase = Mockery::mock(FirebaseService::class);
        $firebase->shouldReceive('sendToDevice')->once()->with('u1', __('messages.new_order_created'), Mockery::type('string'))->andReturnTrue();

        (new SendOrderNotification($firebase))->handle(new OrderCreated($order));
    }

    public function test_translation_parts_define_each_key_once(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $seen = [];

            foreach (['core', 'features', 'pages'] as $part) {
                $path = lang_path("{$locale}/messages/{$part}.php");
                if (! is_file($path)) {
                    $path = resource_path("lang/{$locale}/messages/{$part}.php");
                }

                foreach (file($path) as $number => $line) {
                    if (preg_match("/^\s*'(.+?)'\s*=>\s*(?!\[)/", $line, $m)) {
                        $this->assertArrayNotHasKey(
                            $m[1],
                            $seen,
                            "'{$m[1]}' in {$locale}/messages/{$part}.php:".($number + 1).' is already defined at '.($seen[$m[1]] ?? '')
                        );
                        $seen[$m[1]] = "{$part}.php:".($number + 1);
                    }
                }
            }
        }
    }

    /**
     * @param  list<string>  $userTokens
     * @param  list<string>|null  $servantTokens  null = no servant assigned
     */
    private function orderWithRecipients(array $userTokens, ?array $servantTokens): Order
    {
        $withTokens = function (array $tokens): User {
            $user = new User;
            $user->setRelation('fcmTokens', collect($tokens)->map(fn ($t) => (new FcmToken)->forceFill(['token' => $t])));

            return $user;
        };

        $order = (new Order)->forceFill(['id' => 42]);
        $order->setRelation('reward', (new Reward)->forceFill(['name' => 'Prize']));
        $order->setRelation('user', $withTokens($userTokens));
        $order->setRelation('servant', $servantTokens === null ? null : $withTokens($servantTokens));

        return $order;
    }
}
