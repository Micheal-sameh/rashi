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
        <x-responsive-table>
            <x-slot:head>
                <th>{{ __('messages.user_name') }}</th>
                <th>{{ __('messages.type') }}</th>
                <th>{{ __('messages.points') }}</th>
                <th>{{ __('messages.reason') }}</th>
                <th>{{ __('messages.creator') }}</th>
                <th>{{ __('messages.approved_by') }}</th>
                <th>{{ __('messages.created_at') }}</th>
                <th>{{ __('messages.actions') }}</th>
            </x-slot:head>

            @forelse($bonusPenalties as $bonusPenalty)
                <tr>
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
                    <td>
                        <a href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}"
                            class="btn btn-info btn-sm">
                            <i class="fa fa-eye me-1"></i>{{ __('messages.view') }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">
                        {{ __('messages.no_bonus_penalties_found') }}</td>
                </tr>
            @endforelse
        </x-responsive-table>

        <!-- Mobile Card View -->
        <div class="d-md-none">
            @forelse($bonusPenalties as $bonusPenalty)
                <div class="card rounded-4 shadow-soft mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            @include('bonus-penalties._user_link')
                            @include('bonus-penalties._type_badge')
                        </div>
                        @include('bonus-penalties._mobile_details', ['creatorLabel' => 'messages.creator'])

                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted"><bdi dir="ltr">{{ $bonusPenalty->created_at->format('Y-m-d H:i') }}</bdi></small>
                            <a href="{{ route('bonus-penalties.show', $bonusPenalty->id) }}" class="btn btn-info btn-sm">
                                <i class="fa fa-eye me-1"></i>{{ __('messages.view') }}
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                    <p>{{ __('messages.no_bonus_penalties_found') }}</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center pt-2">
            @include('partials.pagination', ['paginator' => $bonusPenalties])
        </div>

    </div>

    <!-- Info Modal -->
    <div class="modal fade" id="infoModal" tabindex="-1" aria-labelledby="infoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content rounded-4 shadow-sm">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="infoModalLabel">{{ __('messages.details') }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="{{ __('messages.close') }}"></button>
                </div>
                <div class="modal-body" id="modalContent"></div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Handle modal info display
                document.querySelectorAll('.user-detail').forEach(el => {
                    el.addEventListener('click', function() {
                        const container = document.getElementById('modalContent');
                        if (!container) return;

                        container.replaceChildren();

                        const img = document.createElement('img');
                        img.src = this.dataset.image || @json(asset('images/default.png'));
                        img.alt = this.dataset.name || '';
                        img.className = 'img-fluid mb-2';
                        img.style.maxHeight = '200px';
                        container.appendChild(img);
                        container.appendChild(document.createElement('br'));

                        [
                            [@json(__('messages.name')), this.dataset.name],
                            [@json(__('messages.membership_code')), this.dataset.membership_code],
                            [@json(__('messages.phone')), this.dataset.phone],
                        ].forEach(([label, value]) => {
                            const strong = document.createElement('strong');
                            strong.textContent = label + ':';
                            container.appendChild(strong);
                            container.appendChild(document.createTextNode(' ' + (value ?? '')));
                            container.appendChild(document.createElement('br'));
                        });

                        bootstrap.Modal.getOrCreateInstance(document.getElementById('infoModal')).show();
                    });
                });
            });
        </script>
    @endpush
@endsection
