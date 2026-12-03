<?php

namespace Tests\Feature;

use App\Models\InfoVideo;
use App\Models\RefreshToken;
use App\Models\SocialMedia;
use App\Models\User;
use App\Services\AdminAuthService;
use App\Services\InfoVideoService;
use App\Services\SettingService;
use App\Services\SocialMediaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExtractedServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_info_video_crud_and_ranking(): void
    {
        $service = app(InfoVideoService::class);

        $a = $service->store(['name' => 'A', 'link' => 'https://a.test', 'appear' => 1, 'ignored' => 'x']);
        $b = $service->store(['name' => 'B', 'link' => 'https://b.test', 'appear' => 1]);

        $service->updateRanks([$a->id => 2, $b->id => 1]);
        $this->assertSame(['B', 'A'], $service->index()->pluck('name')->all());

        $service->update($a->id, ['name' => 'A2', 'link' => 'https://a2.test', 'appear' => 2]);
        $this->assertSame('A2', $service->show($a->id)->name);

        $service->delete($a->id);
        $this->assertNull(InfoVideo::find($a->id));

        $this->expectException(ModelNotFoundException::class);
        $service->show($a->id);
    }

    public function test_social_media_link_update(): void
    {
        $social = SocialMedia::create(['name' => 'fb', 'link' => 'https://old.test', 'icon' => 'x']);

        app(SocialMediaService::class)->updateLink($social->id, 'https://new.test');

        $this->assertSame('https://new.test', $social->fresh()->link);
        $this->assertCount(1, app(SocialMediaService::class)->index());
    }

    public function test_delete_all_tokens_revokes_api_and_refresh_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('device');
        RefreshToken::query()->create([
            'user_id' => $user->id,
            'token' => hash('sha256', 'plain'),
            'expires_at' => now()->addDay(),
        ]);

        app(SettingService::class)->deleteAllTokens();

        $this->assertSame(0, PersonalAccessToken::count());
        $this->assertSame(0, RefreshToken::count());
    }

    public function test_admin_lookup_only_returns_admins(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create(['membership_code' => 'ADM1']);
        $admin->assignRole('admin');
        User::factory()->create(['membership_code' => 'USR1']);

        $service = app(AdminAuthService::class);

        $this->assertSame($admin->id, $service->findAdminByMembershipCode('ADM1')?->id);
        $this->assertNull($service->findAdminByMembershipCode('USR1'));
        $this->assertNull($service->findAdminByMembershipCode('NOPE'));
    }
}
