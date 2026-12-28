document.addEventListener('DOMContentLoaded', function() {
    const STATUS = {
        pending: pageData.competitionStatusPending,
        active: pageData.competitionStatusActive,
        finished: pageData.competitionStatusFinished,
        cancelled: pageData.competitionStatusCancelled,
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
