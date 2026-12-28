@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-project-diagram" :title="__('messages.groups_competitions')" />

        <x-card plain class="border-0 mb-4">
            <form method="GET" action="{{ route('groups.competitions') }}" class="row g-3 align-items-end">
                <x-form-field :col="$services->isNotEmpty() ? 'col-md-4' : 'col-md-8'" for="group_id" :label="__('messages.select_group_for_flowchart')">
                    <x-select id="group_id" name="group_id">
                        <option value="">{{ __('messages.choose_a_group') }}</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" @selected(optional($selectedGroup)->id === $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </x-select>
                </x-form-field>
                @if ($services->isNotEmpty())
                    <x-form-field col="col-md-4" for="service_id" :label="__('messages.service')">
                        <x-select id="service_id" name="service_id">
                            <option value="">{{ __('messages.choose_a_service') }}</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" @selected($selectedService?->id === $service->id)>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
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
        </x-card>

        @if($selectionName)
            @php
                $finishedCount = $competitions->where('status', App\Enums\CompetitionStatus::FINISHED)->count();
                $activeCount = $competitions->where('status', App\Enums\CompetitionStatus::ACTIVE)->count();
                $cancelledCount = $competitions->where('status', App\Enums\CompetitionStatus::CANCELLED)->count();
                $futureCount = $competitions->where('status', App\Enums\CompetitionStatus::PENDING)->count();
            @endphp
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <x-stat-card icon="fas fa-check-circle" tone="success" :label="__('messages.flow_finished')">{{ $finishedCount }}</x-stat-card>
                </div>
                <div class="col-md-3 col-6">
                    <x-stat-card icon="fas fa-play-circle" tone="warning" :label="__('messages.flow_active')">{{ $activeCount }}</x-stat-card>
                </div>
                <div class="col-md-3 col-6">
                    <x-stat-card icon="fas fa-times-circle" tone="error" :label="__('messages.flow_cancelled')">{{ $cancelledCount }}</x-stat-card>
                </div>
                <div class="col-md-3 col-6">
                    <x-stat-card icon="fas fa-clock" :label="__('messages.flow_future')">{{ $futureCount }}</x-stat-card>
                </div>
            </div>

            <x-card plain class="border-0 mb-4" :body="false">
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
                        <x-notice class="mb-0">{{ __('messages.no_competitions') }}</x-notice>
                    @else
                        <div class="mermaid group-flowchart" data-competitions='@json($competitionsForChart)'></div>
                    @endif
                </div>
            </x-card>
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
    <x-page-script name="groups-competitions" :data="[
        'competitionStatusPending' => App\Enums\CompetitionStatus::PENDING,
        'competitionStatusActive' => App\Enums\CompetitionStatus::ACTIVE,
        'competitionStatusFinished' => App\Enums\CompetitionStatus::FINISHED,
        'competitionStatusCancelled' => App\Enums\CompetitionStatus::CANCELLED,
    ]" />
@endpush
