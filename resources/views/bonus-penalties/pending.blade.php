@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-clock" :title="__('messages.pending_approvals')" />

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <x-stat-card icon="fa fa-clock" tone="warning" :label="__('messages.pending_approvals')">{{ $bonusPenalties->total() }}</x-stat-card>
            </div>
        </div>

        @include('bonus-penalties._filters', ['action' => route('bonus-penalties.pending')])

        <!-- Desktop Table View -->
        <x-responsive-table class="d-none d-md-block rounded-4 shadow-soft">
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
                <x-empty-row colspan="8">{{ __('messages.no_pending_approvals') }}</x-empty-row>
            @endforelse
        </x-responsive-table>

        <!-- Mobile Card View -->
        <div class="d-md-none">
            @forelse($bonusPenalties as $bonusPenalty)
                <x-card class="mb-3" data-href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}" tabindex="0">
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
                </x-card>
            @empty
                <x-empty-state icon="fa-inbox" class="py-4">{{ __('messages.no_pending_approvals') }}</x-empty-state>
            @endforelse
        </div>

        <!-- Pagination -->
        <x-pagination :paginator="$bonusPenalties" class="pt-2" />

        <x-details-popup />
    </div>

    @push('scripts')
        <x-page-script name="bonus-penalties-pending" />
    @endpush
@endsection
