@extends('errors.layout')

@section('title', __('messages.error_419_heading'))

@section('content')
    @include('errors._message', [
        'code' => 419,
        'icon' => 'schedule',
        'heading' => __('messages.error_419_heading'),
        'description' => __('messages.error_419_description'),
    ])
@endsection
