<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\Setting;
use App\Repositories\SettingRepository;
use Laravel\Sanctum\PersonalAccessToken;

class SettingService
{
    public function __construct(protected SettingRepository $settingRepository) {}

    public function index()
    {
        $settings = $this->settingRepository->index();

        return $settings;
    }

    public function update($settings, $files)
    {
        return $this->settingRepository->update($settings, $files);
    }

    /**
     * Revoke every API token and refresh token (logs all mobile users out).
     */
    public function deleteAllTokens(): void
    {
        PersonalAccessToken::query()->delete();
        RefreshToken::query()->delete();
    }

    public function getSettingByName($name)
    {
        return $this->settingRepository->getSettingByName($name);
    }

    /**
     * The about_us / terms setting, created empty if it was never seeded.
     */
    public function contentPage(string $name): Setting
    {
        return Setting::firstOrCreate(['name' => $name], ['value' => null, 'type' => 'text']);
    }
}
