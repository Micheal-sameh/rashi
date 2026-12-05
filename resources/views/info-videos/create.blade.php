@extends('layouts.sideBar')

@section('content')
    @include('info-videos._form', [
        'title' => __('messages.create_info_video'),
        'subtitle' => __('messages.add_new_info_video'),
        'action' => route('info-videos.store'),
        'submitLabel' => __('messages.create'),
    ])
@endsection
