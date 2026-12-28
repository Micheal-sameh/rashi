@extends('layouts.sideBar')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    <x-page-header icon="fa-edit" :title="__('messages.edit') . ' ' . __($route === 'terms' ? 'messages.terms' : 'messages.about_us')">
        <x-slot:actions>
            <x-back-button :href="route($route.'.show')" />
        </x-slot>
    </x-page-header>

    <x-card plain>
        <form action="{{ route("$route.update") }}" method="POST">
            @csrf
            @method('put')

            <label class="form-label rs-label-md">{{ __($route === 'terms' ? 'messages.terms' : 'messages.about_us') }}</label>
            <!-- Pre-fill the textarea with old value or model value -->
            <textarea id="value" name="value">{{ old('value', $aboutUs->value ?? '') }}</textarea>

            <button type="submit" class="btn btn-primary mt-3">
                <i class="fas fa-save me-1"></i> {{ __('messages.save') }}
            </button>
        </form>
    </x-card>

    <script src="https://cdn.tiny.cloud/1/{{ config('services.tinymce.api_key') }}/tinymce/6/tinymce.min.js"></script>
    <x-page-script name="about-us-edit" />
</div>
@endsection
