<?php

namespace App\Http\Controllers;

use App\Enums\AppearanceStatus;
use App\Http\Requests\InfoVideoStoreRequest;
use App\Http\Requests\InfoVideoUpdateRequest;
use App\Http\Requests\UpdateInfoVideoRanksRequest;
use App\Services\InfoVideoService;

class InfoVideoController extends Controller
{
    public function __construct(protected InfoVideoService $infoVideoService) {}

    public function index()
    {
        $infoVideos = $this->infoVideoService->index();

        return view('info-videos.index', compact('infoVideos'));
    }

    public function create()
    {
        $appearanceStatuses = AppearanceStatus::options();

        return view('info-videos.create', compact('appearanceStatuses'));
    }

    public function store(InfoVideoStoreRequest $request)
    {
        $this->infoVideoService->store($request->only('name', 'link', 'appear'));

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_created'));
    }

    public function edit($id)
    {
        $infoVideo = $this->infoVideoService->show($id);
        $appearanceStatuses = AppearanceStatus::options();

        return view('info-videos.edit', compact('infoVideo', 'appearanceStatuses'));
    }

    public function update(InfoVideoUpdateRequest $request, $id)
    {
        $this->infoVideoService->update($id, $request->only('name', 'link', 'appear'));

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_updated'));
    }

    public function destroy($id)
    {
        $this->infoVideoService->delete($id);

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_deleted'));
    }

    public function updateRank(UpdateInfoVideoRanksRequest $request)
    {
        $this->infoVideoService->updateRanks($request->ranks);

        return response()->json(['success' => true]);
    }
}
