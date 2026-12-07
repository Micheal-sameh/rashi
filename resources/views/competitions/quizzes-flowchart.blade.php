@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-project-diagram" :title="__('messages.quiz_flowchart_report')" :subtitle="$competition->name">
            <x-slot:actions>
                <a href="{{ route('competitions.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>{{ __('messages.back') }}
                </a>
            </x-slot>
        </x-page-header>

        <div class="card rounded-4 shadow-soft mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 rs-body-lg mb-0">
                    <span><i class="fas fa-circle text-success me-1"></i>{{ __('messages.flow_finished') }}</span>
                    <span><i class="fas fa-circle text-warning me-1"></i>{{ __('messages.flow_active') }}</span>
                    <span><i class="fas fa-circle text-primary me-1"></i>{{ __('messages.flow_future') }}</span>
                </div>
            </div>
        </div>

        <div class="card rounded-4 shadow-soft">
            <div class="card-body">
                @if($quizTimeline->isEmpty())
                    <div class="alert alert-info mb-0">{{ __('messages.no_quizzes') }}</div>
                @else
                    <div class="mermaid" id="competitionQuizFlowchart"></div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('partials.staged-flowchart-script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const entries = @json($quizTimeline);
            if (!entries.length) {
                return;
            }

            const statusClass = {
                finished: 'finished',
                active: 'active',
                pending: 'future',
            };

            const chart = document.getElementById('competitionQuizFlowchart');
            chart.textContent = window.StagedFlowchart.build({
                items: entries,
                stageKey: (quiz) => quiz.date,
                nodeId: (quiz) => `Q${quiz.id}`,
                title: (quiz) => quiz.name,
                subtitle: (quiz) => quiz.date,
                cssClass: (quiz) => statusClass[quiz.status] || 'future',
                classDefs: [
                    'classDef finished fill:#dcfce7,stroke:#16a34a,stroke-width:2px,color:#111;',
                    'classDef active fill:#fef9c3,stroke:#ca8a04,stroke-width:2px,color:#111;',
                    'classDef future fill:#ece8fd,stroke:#5a3df0,stroke-width:2px,color:#111;',
                ],
                rowPrefix: 'QROW_',
                turnPrefix: 'QTURN_',
            });
            mermaid.run({ nodes: [chart] });
        });
    </script>
@endpush
