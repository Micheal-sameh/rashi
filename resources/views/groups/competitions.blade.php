@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-project-diagram" :title="__('messages.groups_competitions')" />

        <div class="card border-0 mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('groups.competitions') }}" class="row g-3 align-items-end">
                    <div class="{{ $services->isNotEmpty() ? 'col-md-4' : 'col-md-8' }}">
                        <label for="group_id" class="form-label">{{ __('messages.select_group_for_flowchart') }}</label>
                        <select id="group_id" name="group_id" class="form-select">
                            <option value="">{{ __('messages.choose_a_group') }}</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" @selected(optional($selectedGroup)->id === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if ($services->isNotEmpty())
                        <div class="col-md-4">
                            <label for="service_id" class="form-label">{{ __('messages.service') }}</label>
                            <select id="service_id" name="service_id" class="form-select">
                                <option value="">{{ __('messages.choose_a_service') }}</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" @selected($selectedService?->id === $service->id)>
                                        {{ $service->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-project-diagram me-1"></i>{{ __('messages.show_flowchart') }}
                        </button>
                        @if($selectionName)
                            <a href="{{ route('groups.competitions.exportPdf', array_filter(['group_id' => $selectedGroup?->id, 'service_id' => $selectedService?->id])) }}"
                                class="btn btn-danger w-100">
                                <i class="fas fa-file-pdf me-1"></i>{{ __('messages.export_pdf') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if($selectionName)
            @php
                $finishedCount = $competitions->where('status', App\Enums\CompetitionStatus::FINISHED)->count();
                $activeCount = $competitions->where('status', App\Enums\CompetitionStatus::ACTIVE)->count();
                $cancelledCount = $competitions->where('status', App\Enums\CompetitionStatus::CANCELLED)->count();
                $futureCount = $competitions->where('status', App\Enums\CompetitionStatus::PENDING)->count();
            @endphp
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="rs-stat-card tone-success">
                        <div class="rs-stat-top">
                            <span class="rs-label-md">{{ __('messages.flow_finished') }}</span>
                            <div class="rs-stat-icon"><i class="fas fa-check-circle"></i></div>
                        </div>
                        <div class="rs-stat-value">{{ $finishedCount }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="rs-stat-card tone-warning">
                        <div class="rs-stat-top">
                            <span class="rs-label-md">{{ __('messages.flow_active') }}</span>
                            <div class="rs-stat-icon"><i class="fas fa-play-circle"></i></div>
                        </div>
                        <div class="rs-stat-value">{{ $activeCount }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="rs-stat-card tone-error">
                        <div class="rs-stat-top">
                            <span class="rs-label-md">{{ __('messages.flow_cancelled') }}</span>
                            <div class="rs-stat-icon"><i class="fas fa-times-circle"></i></div>
                        </div>
                        <div class="rs-stat-value">{{ $cancelledCount }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="rs-stat-card tone-primary">
                        <div class="rs-stat-top">
                            <span class="rs-label-md">{{ __('messages.flow_future') }}</span>
                            <div class="rs-stat-icon"><i class="fas fa-clock"></i></div>
                        </div>
                        <div class="rs-stat-value">{{ $futureCount }}</div>
                    </div>
                </div>
            </div>

            <div class="card border-0 mb-4">
                <div class="card-header">
                    <h4 class="rs-title-lg mb-0">
                        <i class="fas fa-layer-group me-2"></i>
                        {{ $selectionName }}
                    </h4>
                </div>
                <div class="card-body">
                    @php
                        $competitionsForChart = $competitions->map(function ($competition) {
                            return [
                                'id' => $competition->id,
                                'name' => $competition->name,
                                'start_at' => $competition->start_at?->format('Y-m-d'),
                                'end_at' => $competition->end_at?->format('Y-m-d'),
                                'status' => $competition->status,
                            ];
                        })->values();
                    @endphp

                    @if($competitionsForChart->isEmpty())
                        <div class="alert alert-info mb-0">{{ __('messages.no_competitions') }}</div>
                    @else
                        <div class="mermaid group-flowchart" data-competitions='@json($competitionsForChart)'></div>
                    @endif
                </div>
            </div>
        @endif

        @if(!$selectionName)
            <div class="alert alert-info" role="alert">
                <i class="fas fa-info-circle me-2"></i>{{ __('messages.select_group_to_view_flowchart') }}
            </div>
        @endif

    </div>
@endsection

@push('scripts')
    @include('partials.staged-flowchart-script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const STATUS = {
                pending: {{ App\Enums\CompetitionStatus::PENDING }},
                active: {{ App\Enums\CompetitionStatus::ACTIVE }},
                finished: {{ App\Enums\CompetitionStatus::FINISHED }},
                cancelled: {{ App\Enums\CompetitionStatus::CANCELLED }},
            };

            const statusClass = {
                [STATUS.finished]: 'finished',
                [STATUS.active]: 'active',
                [STATUS.cancelled]: 'cancelled',
            };

            const charts = document.querySelectorAll('.group-flowchart');

            charts.forEach((chartEl, chartIndex) => {
                const competitions = JSON.parse(chartEl.dataset.competitions || '[]');

                if (!competitions.length) {
                    return;
                }

                chartEl.textContent = window.StagedFlowchart.build({
                    items: competitions,
                    stageKey: (competition) => competition.start_at,
                    nodeId: (competition) => `GC${chartIndex}_${competition.id}`,
                    title: (competition) => competition.name,
                    subtitle: (competition) => `${competition.start_at} → ${competition.end_at}`,
                    cssClass: (competition) => statusClass[competition.status] || 'future',
                    classDefs: [
                        'classDef finished fill:#dcfce7,stroke:#16a34a,stroke-width:2px,color:#111;',
                        'classDef active fill:#fef9c3,stroke:#ca8a04,stroke-width:2px,color:#111;',
                        'classDef cancelled fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#111;',
                        'classDef future fill:#dbeafe,stroke:#2563eb,stroke-width:2px,color:#111;',
                    ],
                    rowPrefix: `ROW_${chartIndex}_`,
                    turnPrefix: `TURN_${chartIndex}_`,
                });
            });

            mermaid.run({
                nodes: Array.from(charts),
            });
        });
    </script>
@endpush
