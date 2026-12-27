@extends('errors.layout')

@section('title', __('messages.error_429_heading'))

@section('content')
    @include('errors._message', [
        'code' => 429,
        'icon' => 'hourglass_top',
        'heading' => __('messages.error_429_heading'),
        'description' => __('messages.error_429_description'),
    ])
@endsection
