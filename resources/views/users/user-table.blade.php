{{-- Also returned on its own for AJAX filtering: keep styles and scripts in users/index. --}}
@php
    $sortBy = request('sort_by');
    $direction = request('direction', 'asc') === 'asc' ? 'asc' : 'desc';
    $notAvailable = __('messages.not_available');
@endphp

<div class="d-none d-lg-block">
    <div class="table-responsive w-100">
        <table class="table table-hover align-middle mb-0 w-100">
            <thead>
                <tr>
                    @foreach (['name', 'email', 'membership_code', 'phone'] as $column)
                        <th scope="col" class="rs-label-md">{{ __('messages.'.$column) }}</th>
                    @endforeach
                    @foreach (['score', 'points'] as $column)
                        <th scope="col" class="rs-label-md text-end"
                            @if ($sortBy === $column) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <button type="button" class="user-sort" data-sort="{{ $column }}">
                                {{ __('messages.'.$column) }}
                                <i class="fa {{ $sortBy === $column ? 'fa-sort-'.$direction : 'fa-sort text-muted' }}" aria-hidden="true"></i>
                            </button>
                        </th>
                    @endforeach
                    <th scope="col" class="rs-label-md">{{ __('messages.image') }}</th>
                    <th scope="col" class="rs-label-md">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="fw-semibold">{{ $user->name ?? $notAvailable }}</td>
                        <td>{{ $user->email ?? $notAvailable }}</td>
                        <td>
                            @if ($user->membership_code)
                                <span class="badge user-code">{{ $user->membership_code }}</span>
                            @else
                                {{ $notAvailable }}
                            @endif
                        </td>
                        <td>{{ $user->phone ?? $notAvailable }}</td>
                        <td class="text-end fw-semibold">{{ $user->score ?? 0 }}</td>
                        <td class="text-end fw-semibold">{{ $user->points ?? 0 }}</td>
                        <td>
                            @if ($user->hasMedia('profile_images'))
                                @include('users.partials.avatar', ['size' => 44])
                            @else
                                <span class="text-muted">{{ $notAvailable }}</span>
                            @endif
                        </td>
                        <td>@include('users.partials.view-link')</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">{{ __('messages.no_users') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="d-lg-none">
    <div class="row g-3">
        @forelse ($users as $user)
            <div class="col-12">
                <div class="card rounded-4 shadow-soft h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="me-3">
                            @if ($user->hasMedia('profile_images'))
                                @include('users.partials.avatar', ['size' => 60])
                            @else
                                <div class="user-avatar-empty rounded-circle d-flex align-items-center justify-content-center">
                                    <span class="text-muted small">{{ $notAvailable }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="flex-grow-1 min-w-0 text-break">
                            <h2 class="h6 card-title fw-bold mb-1">{{ $user->name ?? $notAvailable }}</h2>
                            <p class="card-text mb-1"><small class="text-muted">{{ $user->email ?? $notAvailable }}</small></p>
                            <p class="card-text mb-1"><small class="text-muted">{{ $user->phone ?? $notAvailable }}</small></p>
                            @if ($user->membership_code)
                                <span class="badge user-code mb-2">{{ $user->membership_code }}</span>
                            @endif
                            <div class="d-flex justify-content-between">
                                <small class="text-muted">{{ __('messages.score') }}: {{ $user->score ?? 0 }}</small>
                                <small class="text-muted">{{ __('messages.points') }}: {{ $user->points ?? 0 }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-0 p-2 d-flex justify-content-end">
                        @include('users.partials.view-link')
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="text-center text-muted py-4">{{ __('messages.no_users') }}</div>
            </div>
        @endforelse
    </div>
</div>

<div class="d-flex justify-content-center pt-2">
    @include('partials.pagination', ['paginator' => $users])
</div>
