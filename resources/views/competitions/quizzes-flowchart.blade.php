@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-project-diagram" :title="__('messages.quiz_flowchart_report')" :subtitle="$competition->name">
            <x-slot:actions>
                <x-back-button :href="route('competitions.index')" />
            </x-slot>
        </x-page-header>

        <x-card class="mb-3">
            <div class="d-flex flex-wrap gap-3 rs-body-lg mb-0">
                <span><i class="fas fa-circle text-success me-1"></i>{{ __('messages.flow_finished') }}</span>
                <span><i class="fas fa-circle text-warning me-1"></i>{{ __('messages.flow_active') }}</span>
                <span><i class="fas fa-circle text-primary me-1"></i>{{ __('messages.flow_future') }}</span>
            </div>
        </x-card>

        <x-card>
            @if($quizTimeline->isEmpty())
                <x-notice class="mb-0">{{ __('messages.no_quizzes') }}</x-notice>
            @else
                <div class="mermaid" id="competitionQuizFlowchart"></div>
            @endif
        </x-card>
    </div>
@endsection

@push('scripts')
    @include('partials.staged-flowchart-script')
    <x-page-script name="competitions-quizzes-flowchart" :data="[
        'quizTimeline' => $quizTimeline,
    ]" />
@endpush
