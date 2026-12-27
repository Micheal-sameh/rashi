{{--
    Shared Mermaid "staged flowchart" builder.

    Items that share a stage key (e.g. the same date) form one stage; each stage links to
    every item of the next stage, stages wrap into rows of `stagesPerRow`, and rows are
    joined through an invisible turn node.

    Usage: include once inside @push('scripts'), then call
        window.StagedFlowchart.build({ items, stageKey, nodeId, title, subtitle,
                                       cssClass, classDefs, rowPrefix, turnPrefix })
    to get the Mermaid source, and render it with mermaid.run().
--}}
<script src="https://cdn.jsdelivr.net/npm/mermaid@11.17.2/dist/mermaid.min.js" integrity="sha384-EOXBFmc3gx5mb+vn0vPvvGqACToJD24hhacX5Yx+8NUUQrHIle/Qi5Bg9o3zKwW2" crossorigin="anonymous"></script>
<script>
    window.StagedFlowchart = (function() {
        const safeLabel = (value) => String(value ?? '')
            .replace(/[\[\]{}()<>|#`]/g, ' ')
            .replace(/"/g, "'")
            .replace(/\n|\r/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();

        const wrapText = (value, maxCharsPerLine = 26, maxLines = 4) => {
            const clean = safeLabel(value);
            if (!clean) return '';

            const words = clean.split(' ');
            const lines = [];
            let currentLine = '';

            words.forEach((word) => {
                const candidate = currentLine ? `${currentLine} ${word}` : word;
                if (candidate.length <= maxCharsPerLine) {
                    currentLine = candidate;
                } else {
                    if (currentLine) {
                        lines.push(currentLine);
                    }
                    currentLine = word;
                }
            });

            if (currentLine) {
                lines.push(currentLine);
            }

            if (lines.length > maxLines) {
                const visible = lines.slice(0, maxLines);
                visible[maxLines - 1] = `${visible[maxLines - 1]}...`;
                return visible.join('<br/>');
            }

            return lines.join('<br/>');
        };

        const build = ({
            items,
            stageKey,
            nodeId,
            title,
            subtitle,
            cssClass,
            classDefs,
            rowPrefix,
            turnPrefix,
            stagesPerRow = 4,
        }) => {
            const byStage = items.reduce((acc, item) => {
                const key = stageKey(item);
                if (!acc[key]) {
                    acc[key] = [];
                }
                acc[key].push(item);
                return acc;
            }, {});

            const stages = Object.keys(byStage).map((key) => byStage[key]);
            const chunkedRows = [];
            for (let i = 0; i < stages.length; i += stagesPerRow) {
                chunkedRows.push(stages.slice(i, i + stagesPerRow));
            }

            const lines = [
                'flowchart TB',
                ...classDefs,
                'classDef rowlink fill:transparent,stroke:transparent,color:transparent;',
            ];

            const rowBridgePoints = [];

            chunkedRows.forEach((rowStages, rowIndex) => {
                lines.push(`subgraph ${rowPrefix}${rowIndex}[" "]`);
                lines.push('direction LR');

                const rowStageNodeGroups = rowStages.map((stage) => stage.map((item) => {
                    const node = nodeId(item);
                    const label = `${wrapText(title(item), 24, 3)}<br/>${safeLabel(subtitle(item))}`;

                    lines.push(`${node}["${label}"]`);
                    lines.push(`class ${node} ${cssClass(item)}`);

                    return node;
                }));

                for (let i = 1; i < rowStageNodeGroups.length; i++) {
                    rowStageNodeGroups[i - 1].forEach((fromNode) => {
                        rowStageNodeGroups[i].forEach((toNode) => {
                            lines.push(`${fromNode} --> ${toNode}`);
                        });
                    });
                }

                lines.push('end');

                if (rowStageNodeGroups.length) {
                    rowBridgePoints.push({
                        rowEnd: rowStageNodeGroups[rowStageNodeGroups.length - 1][0],
                        rowStart: rowStageNodeGroups[0][0],
                    });
                }
            });

            for (let i = 1; i < rowBridgePoints.length; i++) {
                const turnNode = `${turnPrefix}${i}`;
                lines.push(`${turnNode}(( ))`);
                lines.push(`class ${turnNode} rowlink`);
                lines.push(`${rowBridgePoints[i - 1].rowEnd} --> ${turnNode} --> ${rowBridgePoints[i].rowStart}`);
            }

            return lines.join('\n');
        };

        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'loose',
            theme: 'base',
            themeVariables: {
                primaryColor: '#e3f1e4', primaryBorderColor: '#2e7d32', primaryTextColor: '#1a1c1a',
                lineColor: '#6b756b', clusterBkg: '#f4f7f4', clusterBorder: '#c3ccc3',
            },
        });

        return { safeLabel, wrapText, build };
    })();
</script>
