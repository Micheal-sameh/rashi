@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-clock" :title="__('messages.pending_approvals')" />

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="rs-stat-card tone-warning">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.pending_approvals') }}</span>
                        <div class="rs-stat-icon"><i class="fa fa-clock"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ $bonusPenalties->total() }}</div>
                </div>
            </div>
        </div>

        @include('bonus-penalties._filters', ['action' => route('bonus-penalties.pending')])

        <!-- Desktop Table View -->
        <x-responsive-table>
            <x-slot:head>
                <th>{{ __('messages.user_name') }}</th>
                <th>{{ __('messages.groups') }}</th>
                <th>{{ __('messages.type') }}</th>
                <th>{{ __('messages.points') }}</th>
                <th>{{ __('messages.reason') }}</th>
                <th>{{ __('messages.created_by') }}</th>
                <th>{{ __('messages.created_at') }}</th>
                <th>{{ __('messages.actions') }}</th>
            </x-slot:head>

            @forelse($bonusPenalties as $bonusPenalty)
                <tr data-href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}" tabindex="0">
                    <td>
                        @include('bonus-penalties._user_link')
                    </td>
                    <td>
                        @include('bonus-penalties._groups')
                    </td>
                    <td>
                        @include('bonus-penalties._type_badge')
                    </td>
                    <td>{{ $bonusPenalty->points }}</td>
                    <td>{{ $bonusPenalty->reason }}</td>
                    <td>{{ $bonusPenalty->creator->name ?? '' }}</td>
                    <td><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i') }}</bdi></td>
                    <td>
                        @include('bonus-penalties._decision_forms', ['mobile' => false])
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">
                        {{ __('messages.no_pending_approvals') }}</td>
                </tr>
            @endforelse
        </x-responsive-table>

        <!-- Mobile Card View -->
        <div class="d-md-none">
            @forelse($bonusPenalties as $bonusPenalty)
                <div class="card rounded-4 shadow-soft mb-3" data-href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}" tabindex="0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            @include('bonus-penalties._user_link')
                            @include('bonus-penalties._type_badge')
                        </div>

                        <div class="mb-2">
                            <small class="text-muted">{{ __('messages.groups') }}</small>
                            <div>
                                @include('bonus-penalties._groups')
                            </div>
                        </div>
                        @include('bonus-penalties._mobile_details', ['creatorLabel' => 'messages.created_by'])

                        <div class="mb-3">
                            <small class="text-muted"><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i') }}</bdi></small>
                        </div>

                        <div class="d-flex gap-2">
                            @include('bonus-penalties._decision_forms', ['mobile' => true])
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                    <p>{{ __('messages.no_pending_approvals') }}</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center pt-2">
            @include('partials.pagination', ['paginator' => $bonusPenalties])
        </div>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('.decision-form').forEach(form => {
                form.addEventListener('submit', function() {
                    this.querySelectorAll('button[type="submit"]').forEach(btn => btn.disabled = true);
                });
            });
        </script>
    @endpush
@endsection
