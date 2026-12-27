<?php

namespace Tests\Feature;

use App\Models\InfoVideo;
use App\Models\RefreshToken;
use App\Models\Setting;
use App\Models\SocialMedia;
use App\Services\RefreshTokenService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class UploadAndTokenHardeningTest extends TestCase
{
    use CreatesRoleUsers;
    use RefreshDatabase;

    public function test_profile_picture_with_a_page_extension_is_rejected(): void
    {
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
        $user = $this->makeUser();

        $this->actingAs($user, 'sanctum')
            ->post('/api/users/profile-pic', [
                'image' => UploadedFile::fake()->image('evil.jpg')->mimeType('image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        // Keep a reference: the fake's temp file is deleted with the object.
        $png = UploadedFile::fake()->image('a.png');

        $this->actingAs($user, 'sanctum')
            ->post('/api/users/profile-pic', [
                'image' => UploadedFile::fake()->createWithContent(
                    'evil.html',
                    file_get_contents($png->getPathname())
                )->mimeType('image/png'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_profile_picture_gets_a_random_name_and_replaces_the_old_one(): void
    {
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
        $user = $this->makeUser();

        foreach (['first.jpg', 'second.JPG'] as $name) {
            $this->actingAs($user, 'sanctum')
                ->post('/api/users/profile-pic', ['image' => UploadedFile::fake()->image($name)->mimeType('image/jpeg')], ['Accept' => 'application/json'])
                ->assertOk();
        }

        $media = $user->fresh()->getMedia('profile_images');
        $this->assertCount(1, $media);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40}\.jpg$/', $media->first()->file_name);
    }

    public function test_links_must_be_http_or_https(): void
    {
        $admin = $this->makeAdmin();
        $social = SocialMedia::create(['name' => 'fb', 'link' => 'https://old.test', 'icon' => 'x']);

        $this->actingAs($admin)
            ->put(route('social-media.update', $social->id), ['link' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('link');

        $this->actingAs($admin)
            ->post(route('info-videos.store'), ['name' => 'A', 'link' => 'javascript:alert(1)', 'appear' => 1])
            ->assertSessionHasErrors('link');

        $this->assertSame('https://old.test', $social->fresh()->link);
        $this->assertSame(0, InfoVideo::count());
    }

    public function test_svg_logo_is_rejected(): void
    {
        $logo = Setting::create(['name' => 'logo', 'type' => 'file', 'value' => null]);

        $this->actingAs($this->makeAdmin())
            ->put(route('settings.update'), [
                'settings' => [$logo->id => ['value' => UploadedFile::fake()->createWithContent(
                    'logo.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
                )]],
            ])
            ->assertSessionHasErrors('settings');
    }

    public function test_replaying_a_rotated_refresh_token_ends_that_login_only(): void
    {
        $user = $this->makeUser();
        $service = app(RefreshTokenService::class);
        $stolen = $service->createForUser($user, 'android', 'phone');
        $otherDevice = $service->createForUser($user, 'ios', 'tablet');

        [$rotated] = $service->rotateByPlain($stolen);
        $user->createToken('access');

        $this->postJson('/api/auth/refresh', ['refresh_token' => $stolen])->assertStatus(401);

        $this->assertNull($service->findByPlain($rotated));
        $this->assertNotNull($service->findByPlain($otherDevice));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_delete_all_tokens_ends_sessions_and_remember_cookies(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->makeUser();
        $user->forceFill(['remember_token' => 'remember-me'])->save();

        foreach (['mine' => $user->id, 'web' => $user->id, 'member' => null] as $id => $userId) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
        }

        app(SettingService::class)->deleteAllTokens('mine');

        $this->assertSame(['mine'], DB::table('sessions')->pluck('id')->all());
        $this->assertNull($user->fresh()->remember_token);
        $this->assertSame(0, RefreshToken::count());
    }
}
