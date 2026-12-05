@extends('layouts.sideBar')

@section('content')
    @include('info-videos._form', [
        'title' => __('messages.edit_info_video'),
        'subtitle' => __('messages.update_info_video_details'),
        'action' => route('info-videos.update', $infoVideo->id),
        'submitLabel' => __('messages.update'),
        'infoVideo' => $infoVideo,
    ])
@endsection
