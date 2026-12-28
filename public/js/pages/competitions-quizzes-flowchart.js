document.addEventListener('DOMContentLoaded', function() {
    const entries = pageData.quizTimeline;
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
            'classDef future fill:#e3f1e4,stroke:#2e7d32,stroke-width:2px,color:#111;',
        ],
        rowPrefix: 'QROW_',
        turnPrefix: 'QTURN_',
    });
    mermaid.run({ nodes: [chart] });
});
