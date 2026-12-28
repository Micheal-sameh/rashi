@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-qrcode" :title="__('messages.redeem_reward')">
            @if ($member && auth()->user()->hasRole('admin'))
                <x-slot:actions>
                    <a href="{{ route('bonus-penalties.create', ['card' => $card, 'manual' => 1]) }}" class="btn btn-secondary">
                        <i class="fas fa-balance-scale me-2" aria-hidden="true"></i>{{ __('messages.redeem_bonus_link') }}
                    </a>
                </x-slot>
            @endif
        </x-page-header>

        {{-- A scanned card gives its code as text. A handheld scanner types it here and presses Enter. --}}
        <form method="GET" action="{{ route('redeem.show') }}" class="input-group mb-4">
            <input type="text" name="card" class="form-control" required autocomplete="off" dir="ltr"
                placeholder="{{ __('messages.redeem_code_label') }}" aria-label="{{ __('messages.redeem_code_label') }}"
                @if (! $member) autofocus @endif>
            <button type="submit" class="btn btn-primary">{{ __('messages.redeem_find') }}</button>
        </form>

        @if (! $member)
            <div class="card rounded-4 shadow-soft">
                <div class="card-body text-center py-5">
                    <i class="fas fa-qrcode fa-3x text-muted mb-3" aria-hidden="true"></i>
                    @if ($card !== '')
                        <p class="text-danger fw-semibold" role="alert">{{ __('messages.redeem_unknown_card') }}</p>
                    @endif
                    <p class="mb-0">{{ __('messages.redeem_scan_hint') }}</p>
                </div>
            </div>
        @else
            <div class="card rounded-4 shadow-soft mb-4">
                <div class="card-body d-flex align-items-center gap-3 flex-wrap">
                    @if ($member->hasMedia('profile_images'))
                        <img src="{{ $member->getFirstMediaUrl('profile_images') }}" alt="" width="64" height="64"
                            class="rounded-circle" style="object-fit: cover;">
                    @endif
                    <div class="flex-grow-1">
                        <h2 class="h5 fw-bold mb-1">{{ $member->name }}</h2>
                        <span class="text-muted">{{ $member->membership_code }}</span>
                    </div>
                    <div class="text-end">
                        <div class="rs-label-md">{{ __('messages.redeem_balance') }}</div>
                        <div class="fs-3 fw-bold">{{ number_format($member->points) }}</div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                @forelse ($rewards as $reward)
                    @php($affordable = $member->points >= $reward->points)
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <div class="card rounded-4 shadow-soft h-100">
                            @if ($reward->hasMedia('rewards_images'))
                                <img src="{{ $reward->getFirstMediaUrl('rewards_images') }}" alt="" class="card-img-top"
                                    height="160" style="object-fit: cover;" loading="lazy">
                            @endif
                            <div class="card-body d-flex flex-column">
                                <h3 class="h6 fw-bold">{{ $reward->name }}</h3>
                                <p class="mb-1 fw-semibold">{{ number_format($reward->points) }} {{ __('messages.points') }}</p>
                                <p class="text-muted small">{{ __('messages.redeem_left', ['count' => $reward->quantity]) }}</p>

                                <form method="POST" action="{{ route('redeem.store') }}" class="mt-auto">
                                    @csrf
                                    <input type="hidden" name="card" value="{{ $card }}">
                                    <input type="hidden" name="reward_id" value="{{ $reward->id }}">
                                    <input type="hidden" name="request_id" value="{{ Str::uuid() }}">
                                    @if ($affordable)
                                        <button type="submit" class="btn btn-primary w-100"
                                            data-confirm="{{ __('messages.redeem_confirm', ['reward' => $reward->name, 'name' => $member->name, 'points' => number_format($reward->points)]) }}"
                                            data-confirm-title="{{ __('messages.redeem_reward') }}"
                                            data-confirm-label="{{ __('messages.redeem_action') }}"
                                            data-confirm-style="btn-primary">{{ __('messages.redeem_action') }}</button>
                                    @else
                                        <button type="button" class="btn btn-secondary w-100" disabled>{{ __('messages.points_not_enough') }}</button>
                                    @endif
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-center text-muted py-4">{{ __('messages.redeem_none') }}</p>
                    </div>
                @endforelse
            </div>
        @endif
    </div>
@endsection
