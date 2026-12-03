<?php

namespace App\Http\Controllers;

use App\Enums\AppearanceStatus;
use App\Http\Requests\InfoVideoStoreRequest;
use App\Http\Requests\InfoVideoUpdateRequest;
use App\Http\Requests\UpdateInfoVideoRanksRequest;
use App\Models\InfoVideo;

class InfoVideoController extends Controller
{
    public function index()
    {
        $infoVideos = InfoVideo::orderBy('rank', 'asc')->get();

        return view('info-videos.index', compact('infoVideos'));
    }

    public function create()
    {
        $appearanceStatuses = AppearanceStatus::all();

        return view('info-videos.create', compact('appearanceStatuses'));
    }

    public function store(InfoVideoStoreRequest $request)
    {
        $infoVideo = InfoVideo::create([
            'name' => $request->name,
            'link' => $request->link,
            'appear' => $request->appear,
        ]);

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_created'));
    }

    public function edit($id)
    {
        $infoVideo = InfoVideo::findOrFail($id);
        $appearanceStatuses = AppearanceStatus::all();

        return view('info-videos.edit', compact('infoVideo', 'appearanceStatuses'));
    }

    public function update(InfoVideoUpdateRequest $request, $id)
    {
        $infoVideo = InfoVideo::findOrFail($id);
        $infoVideo->update([
            'name' => $request->name,
            'link' => $request->link,
            'appear' => $request->appear,
        ]);

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_updated'));
    }

    public function destroy($id)
    {
        $infoVideo = InfoVideo::findOrFail($id);
        $infoVideo->delete();

        return redirect()->route('info-videos.index')->with('success', __('messages.flash_video_deleted'));
    }

    public function updateRank(UpdateInfoVideoRanksRequest $request)
    {
        foreach ($request->ranks as $id => $rank) {
            InfoVideo::where('id', $id)->update(['rank' => $rank]);
        }

        return response()->json(['success' => true]);
    }
}
