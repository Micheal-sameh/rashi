{{-- Same card as the members' login page (member/login), so both entrances look alike. --}}
@extends('member.layout')

@section('lang', app()->getLocale())
@section('dir', app()->isLocale('ar') ? 'rtl' : 'ltr')

{{-- The members' web app manifest would install this page as the member card app. --}}
@section('manifest')
@endsection

@section('content')
    <nav>
        @foreach (['ar' => 'العربية', 'en' => 'English'] as $code => $label)
            @unless (app()->isLocale($code))
                <a class="link" href="{{ route('lang.switch', $code) }}">{{ $label }}</a>
            @endunless
        @endforeach
    </nav>

    <main class="card">
        <img src="{{ asset('wallet/hero.png') }}" alt="{{ config('wallet.organization_name') }}">
        <h1>{{ config('wallet.organization_name') }}</h1>

        @foreach (['status', 'success', 'error'] as $flash)
            @if (session($flash))
                <p role="status">{{ session($flash) }}</p>
            @endif
        @endforeach
        @foreach ($errors->all() as $error)
            <p role="alert">{{ $error }}</p>
        @endforeach

        <a class="button" href="{{ route('avarewase.login') }}">{{ __('messages.sign_in') }}</a>

        @unless (app()->isProduction())
            <form method="POST" action="{{ route('login') }}" style="margin-top: 24px; padding-top: 16px; border-top: 1px dashed #ccc">
                @csrf
                <small>{{ strtoupper(app()->environment()) }} {{ __('messages.dev_only_suffix') }}</small>
                @foreach (['membership_code' => 'text', 'password' => 'password'] as $field => $type)
                    <input type="{{ $type }}" name="{{ $field }}" required
                        value="{{ $type === 'text' ? old($field) : '' }}"
                        placeholder="{{ __('messages.'.$field) }}" aria-label="{{ __('messages.'.$field) }}"
                        style="display: block; width: 100%; box-sizing: border-box; margin-top: 8px; padding: 12px; border: 1px solid #ccc; border-radius: 10px; font: inherit">
                @endforeach
                <label style="display: block; margin-top: 8px">
                    <input type="checkbox" name="remember" value="1"> {{ __('messages.remember_me') }}
                </label>
                <button type="submit" class="button">{{ __('messages.sign_in') }}</button>
            </form>
        @endunless
    </main>
@endsection
