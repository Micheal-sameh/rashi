@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">

                <x-page-header icon="fa-layer-group" :title="__('messages.create_groups')" />

                <!-- Form Card -->
                <x-card plain class="border-0">
                    @include('groups._form', [
                        'action' => route('groups.store'),
                        'submitLabel' => __('messages.create'),
                    ])
                </x-card>

            </div>
        </div>
    </div>
@endsection

@section('styles')
    @include('groups._form_styles')
@endsection
