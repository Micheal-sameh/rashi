<?php

namespace App\Http\Controllers\Api;

use App\Services\SettingService;

class SettingController extends BaseController
{
    public function __construct(protected SettingService $settingService) {}

    public function getVersions()
    {
        return $this->apiResponse([
            'ios_version' => $this->settingService->getSettingByName('ios_version')?->value ?? '1.0.0',
            'android_version' => $this->settingService->getSettingByName('android_version')?->value ?? '1.0.0',
        ]);
    }

    public function aboutUs()
    {
        return $this->apiResponse($this->settingService->getSettingByName('about_us')?->value ?? '');
    }

    public function terms()
    {
        return $this->apiResponse($this->settingService->getSettingByName('terms')?->value ?? '');
    }
}
