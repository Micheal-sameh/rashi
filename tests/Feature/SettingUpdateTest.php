<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SettingUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_values_with_constant_lookup_queries(): void
    {
        $settings = collect(range(1, 5))->map(
            fn ($i) => Setting::create(['name' => "s$i", 'type' => 'string', 'value' => 'old'])
        );

        $payload = $settings->mapWithKeys(fn ($s) => [$s->id => ['value' => "new{$s->id}"]])->all();

        DB::enableQueryLog();
        app(SettingService::class)->update($payload, null);
        $selects = collect(DB::getQueryLog())->filter(fn ($q) => str_starts_with($q['query'], 'select'));
        DB::disableQueryLog();

        // one for the settings, one for the eager-loaded media, regardless of row count
        $this->assertCount(2, $selects);
        foreach ($settings as $s) {
            $this->assertSame("new{$s->id}", $s->fresh()->value);
        }
    }

    public function test_missing_value_is_stored_as_null(): void
    {
        $setting = Setting::create(['name' => 'a', 'type' => 'string', 'value' => 'old']);

        app(SettingService::class)->update([$setting->id => []], null);

        $this->assertNull($setting->fresh()->value);
    }

    public function test_file_setting_replaces_existing_media(): void
    {
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);

        $logo = Setting::create(['name' => 'logo', 'type' => 'file', 'value' => null]);
        $service = app(SettingService::class);

        foreach (['one.jpg', 'two.jpg'] as $name) {
            $service->update(
                [$logo->id => ['value' => null]],
                [$logo->id => ['value' => UploadedFile::fake()->image($name)]]
            );
        }

        $media = $logo->fresh()->getMedia('app_logo');
        $this->assertCount(1, $media);
        $this->assertSame('two', $media->first()->name);
    }

    public function test_unknown_setting_id_returns_404(): void
    {
        try {
            app(SettingService::class)->update([999999 => ['value' => 'x']], null);
            $this->fail('Expected a 404');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }
}
