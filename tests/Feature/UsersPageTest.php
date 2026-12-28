<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * The admin users list and the table partial its filters fetch.
 */
class UsersPageTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->makeAdmin();
    }

    public function test_page_renders_the_hooks_its_script_uses(): void
    {
        $this->actingAs($this->admin)->get('/admin/users?name=Jo&sort_by=score&direction=desc')
            ->assertOk()
            ->assertSee(['id="userFilters"', 'id="userTableWrapper"', 'id="imageViewer"', 'js/users-index.js', 'css/users.css'], false)
            ->assertSee('users/export?name=Jo&amp;sort_by=score&amp;direction=desc', false)
            ->assertSee('aria-sort="descending"', false)
            ->assertSee('data-sort="points"', false)
            // Empty parameters break the controller, so only the script may send the filters.
            ->assertSee('onsubmit="return false"', false);
    }

    public function test_filter_request_returns_only_the_table(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->makeUser();
        }

        $html = $this->actingAs($this->admin)->get('/admin/users?is_filter=1&sort_by=points')
            ->assertOk()
            ->assertSee('aria-sort="ascending"', false)
            ->getContent();

        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringContainsString('page=2', $html);
        $this->assertStringNotContainsString('is_filter', $html);
    }

    public function test_a_profile_picture_renders_as_a_preview_button(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('media-library.disk_name'));
        $user = $this->makeUser(['name' => 'Pictured']);
        $user->addMedia(\Illuminate\Http\UploadedFile::fake()->image('me.png'))->toMediaCollection('profile_images');

        $this->actingAs($this->admin)->get('/admin/users?is_filter=1')
            ->assertOk()
            ->assertSee('data-preview-title="Pictured"', false)
            ->assertSee('data-preview="'.$user->getFirstMediaUrl('profile_images').'"', false);
    }
}
