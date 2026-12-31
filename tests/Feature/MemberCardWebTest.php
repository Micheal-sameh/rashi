<?php

namespace Tests\Feature;

use App\Models\User;
use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\DataObjects\AvarewaseTokens;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MemberCardWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['wallet.google.issuer_id' => null, 'wallet.apple.pass_type_identifier' => null]);
    }

    public function test_guests_are_sent_to_the_member_login(): void
    {
        $this->get('/me/card')->assertRedirect(route('member.login'));
        $this->get('/me/login')->assertOk()->assertSee(route('member.sso'));
    }

    public function test_sso_login_from_the_member_page_signs_in_a_member_only(): void
    {
        $user = User::factory()->create(['membership_code' => 'E1C1F9NR1']);
        $user->forceFill(['score' => 340, 'points' => 25])->save();

        $this->mock(AvarewaseClient::class, function ($mock) {
            $mock->shouldReceive('exchangeCodeForTokens')->andReturn(new AvarewaseTokens('access', null, 'Bearer', 3600));
            $mock->shouldReceive('userInfo')->andReturn(new AvarewaseUserInfo(
                sub: 'sub-1', name: 'مينا', email: null, emailVerified: false, picture: null, membershipCode: 'E1C1F9NR1',
            ));
        });

        $this->withSession([
            'avarewase_sso.state' => 'state',
            'avarewase_sso.code_verifier' => 'verifier',
            'avarewase_sso.audience' => 'member',
        ])->get('/auth/login/avarewase/callback?code=abc&state=state')
            ->assertRedirect(route('member.card'));

        $this->assertTrue(Auth::guard('member')->check());
        $this->assertFalse(Auth::guard('web')->check());
        $this->get('/me/card')->assertOk()->assertSee('مينا')->assertSee('25 طايو');
    }

    public function test_a_member_session_opens_no_admin_page_even_for_an_admin_account(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        // Put the login in the session the way the real guard does, without
        // actingAs(), which would also switch the default guard.
        $session = [Auth::guard('member')->getName() => $admin->id];

        $this->withSession($session)->get('/admin/users')->assertRedirect(route('login'));
    }

    public function test_the_prompt_knows_whether_the_card_was_added(): void
    {
        $key = openssl_pkey_new($options = $this->opensslOptions());
        openssl_pkey_export($key, $private, null, $options);
        $path = tempnam(sys_get_temp_dir(), 'wallet');
        file_put_contents($path, json_encode(['client_email' => 'w@example.test', 'private_key' => $private]));
        config(['wallet.google.issuer_id' => '123', 'wallet.google.service_account_path' => $path]);
        $added = false;
        Http::fake(function () use (&$added) {
            return Http::response(['access_token' => 'token', 'hasUsers' => $added]);
        });
        $this->actingAs(User::factory()->create(), 'member');

        $html = $this->get('/me/card')->assertOk()->assertSee('id="wallet-prompt"', false)->getContent();
        $this->assertSame(2, preg_match_all('/data-added="0"/', $html));
        $this->assertSame(0, preg_match_all('/data-added="0"\s+hidden/', $html));

        // Once added, the button on the card and the one in the prompt are both hidden.
        $added = true;
        $html = $this->get('/me/card')->assertOk()->assertDontSee('المحفظة غير متاحة حالياً')->getContent();
        $this->assertSame(2, preg_match_all('/data-added="1"\s+hidden/', $html));

        unlink($path);
    }

    private function opensslOptions(): array
    {
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';

        return is_file($config) ? $options + ['config' => $config] : $options;
    }
}
