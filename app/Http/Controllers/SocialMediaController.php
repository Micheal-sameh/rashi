<?php

namespace App\Http\Controllers;

use App\Http\Requests\SocialMediaUpdateRequest;
use App\Services\SocialMediaService;

class SocialMediaController extends Controller
{
    public function __construct(protected SocialMediaService $socialMediaService) {}

    public function index()
    {
        $socialMedia = $this->socialMediaService->index();

        return view('social-media.index', compact('socialMedia'));
    }

    public function edit($id)
    {
        $socialMedia = $this->socialMediaService->show($id);

        return view('social-media.edit', compact('socialMedia'));
    }

    public function update(SocialMediaUpdateRequest $request, $id)
    {
        $this->socialMediaService->updateLink($id, $request->link);

        return redirect()->route('social-media.index')->with('success', __('messages.flash_social_updated'));
    }
}
