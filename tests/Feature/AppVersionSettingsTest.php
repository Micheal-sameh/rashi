<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppVersionSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_version_saved_in_the_settings_reaches_the_app(): void
    {
        Setting::where('name', 'android_version')->firstOrFail()->update(['value' => '1.0.16']);

        $this->getJson('/api/v1/versions')
            ->assertOk()
            ->assertJsonPath('data.android_version', '1.0.16')
            ->assertJsonPath('data.ios_version', '1.0.0');
    }
}
