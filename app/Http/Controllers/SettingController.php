<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAllTokensRequest;
use App\Http\Requests\UpdateContentPageRequest;
use App\Http\Requests\UpdateSettingRequest;
use App\Services\SettingService;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settingService) {}

    public function index()
    {
        $settings = $this->settingService->index();

        return view('settings.index', compact('settings'));
    }

    public function update(UpdateSettingRequest $request)
    {
        $this->settingService->update($request->settings, $request?->allFiles()['settings'] ?? null);
        Cache::forget('app_logo_url');

        return redirect()->back()->with('success', __('messages.flash_settings_updated'));
    }

    public function deleteAllTokens(DeleteAllTokensRequest $request)
    {
        // Check if the provided password matches the authenticated user's password
        if (! Hash::check($request->password, auth()->user()->password)) {
            return redirect()->back()->withErrors(['password' => __('auth.password')]);
        }

        $this->settingService->deleteAllTokens($request->session()->getId());

        return redirect()->back()->with('success', __('messages.flash_tokens_deleted'));
    }

    public function aboutUs()
    {
        $route = request()->segment(2);
        $aboutUs = $this->settingService->contentPage($route);

        return view('about_us.show', compact('aboutUs', 'route'));
    }

    public function editAboutUs()
    {
        $route = request()->segment(2);
        $aboutUs = $this->settingService->contentPage($route);

        return view('about_us.edit', compact('aboutUs', 'route'));
    }

    public function updateAboutUs(UpdateContentPageRequest $request)
    {
        $route = request()->segment(2);

        $aboutUsSetting = $this->settingService->contentPage($route);
        $aboutUsSetting->update([
            'value' => HtmlSanitizer::clean($request->value),
        ]);

        return redirect()->route('about_us.show')->with('success', __('messages.about_us_updated_successfully'));
    }

    public function terms()
    {
        $route = request()->segment(2);
        $aboutUs = $this->settingService->contentPage($route);

        return view('about_us.show', compact('aboutUs', 'route'));
    }

    public function editTerms()
    {
        $route = request()->segment(2);
        $aboutUs = $this->settingService->contentPage($route);

        return view('about_us.edit', compact('aboutUs', 'route'));
    }

    public function updateTerms(UpdateContentPageRequest $request)
    {
        $route = request()->segment(2);

        $termsSetting = $this->settingService->contentPage($route);
        $termsSetting->update([
            'value' => HtmlSanitizer::clean($request->value),
        ]);

        return redirect()->route("$route.show")->with('success', __('messages.flash_terms_updated'));
    }
}
