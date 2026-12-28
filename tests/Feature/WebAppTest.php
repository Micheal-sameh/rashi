<?php

namespace Tests\Feature;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Models\User;
use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\DataObjects\AvarewaseTokens;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Avarewase\SsoClient\Events\AvarewaseUserAuthenticated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class WebAppTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_guest_gets_the_login_screen(): void
    {
        $this->get('/app')->assertOk()->assertSee('"signedIn":false', false);
        $this->postJson('/me/app/token')->assertUnauthorized();
    }

    public function test_the_web_app_can_be_installed(): void
    {
        $this->get('/app')->assertSee('webapp/manifest.webmanifest')->assertSee('sw.js');

        $folder = public_path('webapp');
        $manifest = json_decode(file_get_contents("$folder/manifest.webmanifest"), true, flags: JSON_THROW_ON_ERROR);

        // Browsers offer to install only with icons of at least these real sizes.
        $sizes = array_map(function (array $icon) use ($folder) {
            [$width, $height] = getimagesize("$folder/{$icon['src']}");
            $this->assertSame($icon['sizes'], "{$width}x{$height}");

            return $icon['sizes'];
        }, $manifest['icons']);

        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_the_page_shows_a_splash_before_the_script_runs(): void
    {
        $this->get('/app')->assertSee('class="splash"', false);
        $this->assertFileExists(public_path('webapp/img/splash.jpg'));
    }

    public function test_the_offline_page_holds_no_session_data(): void
    {
        $page = file_get_contents(public_path('webapp/offline.html'));

        // It is stored on the device, so it must never carry a token or a member.
        $this->assertStringContainsString('<meta name="csrf-token" content="">', $page);
        $this->assertStringContainsString('"offline": true', $page);
        $this->assertStringContainsString('webapp/offline.html', file_get_contents(public_path('sw.js')));
    }

    public function test_login_link_redirects_to_the_sso(): void
    {
        config(['avarewase-sso.client_id' => 'client', 'avarewase-sso.redirect_uri' => 'http://localhost/cb']);

        $this->get('/me/app/login?add=1')
            ->assertRedirectContains('/oauth/authorize')
            ->assertRedirectContains('prompt=login')
            ->assertSessionHas('avarewase_sso.return', 'app');
    }

    public function test_an_admin_session_does_not_take_over_a_members_token(): void
    {
        $member = $this->makeUser();
        $this->actingAs($member, 'member')->get('/app');
        $token = $this->postJson('/me/app/token')->json('token');

        // Without cookies, as app.js sends it, the token alone decides who is calling.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/users/me')->assertJsonPath('data.id', $member->id);
    }

    public function test_member_session_mints_a_token_the_api_accepts(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user, 'member')->get('/app')->assertOk()->assertSee('"signedIn":true', false);

        $token = $this->postJson('/me/app/token')
            ->assertOk()
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('accounts.0.id', $user->id)
            ->json('token');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/users/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_cannot_switch_to_an_account_that_never_signed_in_here(): void
    {
        $user = $this->makeUser(['membership_code' => 'E1C1F1NR1']);
        $other = $this->makeUser(['membership_code' => 'E1C1F2NR1']);

        $this->actingAs($user, 'member')->get('/app');

        $this->postJson('/me/app/switch', ['user_id' => $other->id])->assertForbidden();
        $this->postJson('/me/app/logout', ['user_id' => $other->id])->assertForbidden();
    }

    public function test_switching_and_signing_out_between_two_accounts(): void
    {
        $first = $this->makeUser(['membership_code' => 'E1C1F3NR1']);
        $second = $this->makeUser(['membership_code' => 'E1C1F3NR2']);

        $this->actingAs($first, 'member')->get('/app');
        $this->actingAs($second, 'member')->get('/app');

        $this->postJson('/me/app/switch', ['user_id' => $first->id])->assertOk();
        $this->assertAuthenticatedAs($first->fresh(), 'member');

        $this->postJson('/me/app/logout')->assertOk()->assertJson(['signed_in' => true]);
        $this->assertAuthenticatedAs($second->fresh(), 'member');

        $this->postJson('/me/app/logout')->assertOk()->assertJson(['signed_in' => false]);
        $this->assertGuest('member');
    }

    public function test_a_revoked_account_is_dropped_from_the_switcher(): void
    {
        $first = $this->makeUser(['membership_code' => 'E1C1F4NR1']);
        $second = $this->makeUser(['membership_code' => 'E1C1F4NR2']);

        $this->actingAs($first, 'member')->get('/app');
        $this->actingAs($second, 'member')->get('/app');

        // What the SSO revocation webhook does to a user.
        $first->forceFill(['remember_token' => str_repeat('x', 60)])->save();

        $this->postJson('/me/app/switch', ['user_id' => $first->id])->assertForbidden();
    }

    public function test_revocation_ends_the_current_session(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user, 'member')->get('/app');

        $user->forceFill(['remember_token' => str_repeat('x', 60)])->save();

        $this->postJson('/me/app/token')->assertUnauthorized();
        $this->assertGuest('member');
    }

    public function test_revoking_the_current_account_keeps_the_others_signed_in(): void
    {
        $first = $this->makeUser(['membership_code' => 'E1C1F5NR1']);
        $second = $this->makeUser(['membership_code' => 'E1C1F5NR2']);

        foreach (['a' => ['get', '/app'], 'b' => ['postJson', '/me/app/token']] as $seed => [$method, $url]) {
            $this->actingAs($first, 'member')->get('/app');
            $this->actingAs($second, 'member')->get('/app');

            $second->forceFill(['remember_token' => str_repeat($seed, 60)])->save();

            // The token request fails so that the page reloads as the next account.
            $response = $this->{$method}($url);
            $method === 'get' ? $response->assertSee('"signedIn":true', false) : $response->assertUnauthorized();

            $this->assertAuthenticatedAs($first->fresh(), 'member');
            $this->postJson('/me/app/token')
                ->assertOk()
                ->assertJsonPath('user_id', $first->id)
                ->assertJsonCount(1, 'accounts');
        }
    }

    public function test_sso_callback_signs_the_member_into_the_web_app(): void
    {
        $user = $this->makeUser();
        $this->fakeSso($user);

        $this->withSession($this->ssoSession())
            ->get('/auth/login/avarewase/callback?code=abc&state=s')
            ->assertRedirect(route('webapp'));

        $this->assertAuthenticatedAs($user->fresh(), 'member');
        $this->assertGuest('web');
    }

    public function test_cancelled_sso_login_returns_to_the_web_app(): void
    {
        $this->withSession($this->ssoSession())
            ->get('/auth/login/avarewase/callback?error=access_denied&state=s')
            ->assertRedirect(route('webapp'))
            ->assertSessionHasErrors('membership_code');
    }

    private function ssoSession(): array
    {
        return ['avarewase_sso' => ['state' => 's', 'code_verifier' => 'v', 'audience' => 'member', 'return' => 'app']];
    }

    /** The SSO server and the provisioning, replaced with a known member. */
    private function fakeSso(User $user): void
    {
        $this->mock(AvarewaseClient::class, function ($mock) {
            $mock->shouldReceive('exchangeCodeForTokens')->andReturn(new AvarewaseTokens('sso-token', null, 'Bearer', 3600));
            $mock->shouldReceive('userInfo')->andReturn(Mockery::mock(AvarewaseUserInfo::class));
        });
        $this->mock(RashiAvarewaseUserProvisioner::class, fn ($mock) => $mock->shouldReceive('resolve')->andReturn($user));
        Event::fake([AvarewaseUserAuthenticated::class]);
    }

    public function test_signing_out_keeps_the_phone_signed_in(): void
    {
        $user = $this->makeUser();
        $user->createToken('phone');

        $this->actingAs($user, 'member')->get('/app');
        $this->postJson('/me/app/token')->assertOk();
        $this->postJson('/me/app/logout')->assertOk();

        $this->assertSame(['phone'], $user->tokens()->pluck('name')->all());
    }
}
