@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-balance-scale" :title="__('messages.bonus_penalties')">
            <x-slot:actions>
                <a href="{{ route('bonus-penalties.create') }}" class="btn btn-primary shadow-sm">
                    <i class="fa fa-plus me-1"></i>{{ __('messages.add_bonus_penalty') }}
                </a>
            </x-slot>
        </x-page-header>

        @include('bonus-penalties._filters', ['action' => route('bonus-penalties.index'), 'showUserFilter' => true])

        <!-- Desktop Table View -->
        <x-responsive-table class="d-none d-md-block rounded-4 shadow-soft">
            <x-slot:head>
                <th>{{ __('messages.user_name') }}</th>
                <th>{{ __('messages.type') }}</th>
                <th>{{ __('messages.points') }}</th>
                <th>{{ __('messages.reason') }}</th>
                <th>{{ __('messages.creator') }}</th>
                <th>{{ __('messages.approved_by') }}</th>
                <th>{{ __('messages.created_at') }}</th>
            </x-slot:head>

            @forelse($bonusPenalties as $bonusPenalty)
                <tr data-href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}" tabindex="0">
                    <td>
                        @include('bonus-penalties._user_link')
                    </td>
                    <td>
                        @include('bonus-penalties._type_badge')
                    </td>
                    <td>{{ $bonusPenalty->points }}</td>
                    <td>{{ $bonusPenalty->reason }}</td>
                    <td>{{ $bonusPenalty->creator->name ?? '' }}</td>
                    <td>{{ $bonusPenalty->approver->name ?? '-' }}</td>
                    <td><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i') }}</bdi></td>
                </tr>
            @empty
                <x-empty-row colspan="7">{{ __('messages.no_bonus_penalties_found') }}</x-empty-row>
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
                    @include('bonus-penalties._mobile_details', ['creatorLabel' => 'messages.creator'])

                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted"><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i') }}</bdi></small>
                    </div>
                </x-card>
            @empty
                <x-empty-state icon="fa-inbox" class="py-4">{{ __('messages.no_bonus_penalties_found') }}</x-empty-state>
            @endforelse
        </div>

        <!-- Pagination -->
        <x-pagination :paginator="$bonusPenalties" class="pt-2" />

    </div>

    <x-details-popup />

@endsection
