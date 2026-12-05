@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">

                <x-page-header icon="fa-edit" :title="__('messages.edit') . ' ' . $group->name" />

                <!-- Form Card -->
                <div class="card border-0">
                    <div class="card-body">
                        @include('groups._form', [
                            'action' => route('groups.update', $group->id),
                            'submitLabel' => __('messages.update'),
                            'group' => $group,
                        ])
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@section('styles')
    @include('groups._form_styles')
@endsection
