@extends('member.layout')

@section('content')
    <main class="card">
        <img src="{{ asset('wallet/hero.png') }}" alt="راشي ورافي">
        <h1>{{ config('wallet.organization_name') }}</h1>
        @error('membership_code')
            <p role="alert">{{ $message }}</p>
        @enderror
        <a class="button" href="{{ route('member.sso') }}">تسجيل الدخول</a>
    </main>
@endsection
