<?php

namespace App\Services;

use App\Models\FcmToken;
use App\Models\RefreshToken;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\DB;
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
     * Revoke every API and refresh token, and end every web and member session
     * except the one given (the admin doing this).
     */
    public function deleteAllTokens(?string $keepSessionId = null): void
    {
        PersonalAccessToken::query()->delete();
        RefreshToken::query()->delete();
        FcmToken::query()->delete();

        // "Remember me" cookies would otherwise sign people straight back in.
        User::query()->toBase()->whereNotNull('remember_token')->update(['remember_token' => null]);

        // Only database sessions can be ended from here. Member sessions may have
        // no user_id, so every row goes.
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->when($keepSessionId, fn ($query) => $query->where('id', '!=', $keepSessionId))
                ->delete();
        }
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
