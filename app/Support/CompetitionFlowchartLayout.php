<?php

namespace App\Support;

use App\Enums\CompetitionStatus;

/**
 * Positions competitions as a snaking flowchart (one column per start date) for the PDF export.
 */
class CompetitionFlowchartLayout
{
    public function build($competitions): array
    {
        $stages = $competitions->groupBy(fn ($competition) => optional($competition->start_at)->format('Y-m-d'))->values();

        $layout = [
            'nodeWidth' => 270,
            'nodeHeight' => 88,
            'gapX' => 110,
            'gapY' => 20,
            'rowGap' => 90,
            'paddingX' => 30,
            'paddingY' => 50,
            'maxStagesPerRow' => 4,
        ];

        $dimensions = $this->calculateChartDimensions($stages, $layout);
        [$nodes, $stageAnchors] = $this->buildChartNodes($stages, $layout, $dimensions);
        $edges = $this->buildChartEdges($nodes, $stageAnchors, $layout);

        return [
            'stagesCount' => $dimensions['stagesCount'],
            'rowsCount' => $dimensions['rowsCount'],
            'maxStagesPerRow' => $layout['maxStagesPerRow'],
            'nodeWidth' => $layout['nodeWidth'],
            'nodeHeight' => $layout['nodeHeight'],
            'paddingX' => $layout['paddingX'],
            'gapX' => $layout['gapX'],
            'chartWidth' => $dimensions['chartWidth'],
            'chartHeight' => $dimensions['chartHeight'],
            'nodes' => $nodes,
            'edges' => $edges,
        ];
    }

    private function calculateChartDimensions($stages, array $layout): array
    {
        ['nodeWidth' => $nodeWidth, 'nodeHeight' => $nodeHeight, 'gapX' => $gapX, 'gapY' => $gapY,
            'rowGap' => $rowGap, 'paddingX' => $paddingX, 'paddingY' => $paddingY,
            'maxStagesPerRow' => $maxStagesPerRow] = $layout;

        $stagesCount = count($stages);
        $rowsCount = max((int) ceil($stagesCount / $maxStagesPerRow), 1);

        $stageHeights = $stages->map(fn ($stage) => (count($stage) * $nodeHeight) + (max(count($stage) - 1, 0) * $gapY));
        $maxStageHeight = max((int) ($stageHeights->max() ?? $nodeHeight), $nodeHeight);

        $longestRowStages = min($maxStagesPerRow, $stagesCount ?: 1);
        $chartWidth = max((int) (($longestRowStages * $nodeWidth) + (max($longestRowStages - 1, 0) * $gapX) + ($paddingX * 2)), 1000);
        $chartHeight = max((int) (($rowsCount * $maxStageHeight) + (max($rowsCount - 1, 0) * $rowGap) + ($paddingY * 2)), 340);

        return compact('stagesCount', 'rowsCount', 'stageHeights', 'maxStageHeight', 'chartWidth', 'chartHeight');
    }

    private function buildChartNodes($stages, array $layout, array $dimensions): array
    {
        ['nodeWidth' => $nodeWidth, 'nodeHeight' => $nodeHeight, 'gapX' => $gapX, 'gapY' => $gapY,
            'rowGap' => $rowGap, 'paddingX' => $paddingX, 'paddingY' => $paddingY,
            'maxStagesPerRow' => $maxStagesPerRow] = $layout;
        $maxStageHeight = $dimensions['maxStageHeight'];

        $nodes = [];
        $stageAnchors = [];

        foreach ($stages as $stageIndex => $stage) {
            $rowIndex = (int) floor($stageIndex / $maxStagesPerRow);
            $offsetInRow = $stageIndex % $maxStagesPerRow;
            $isReverseRow = $rowIndex % 2 === 1;
            $colIndex = $isReverseRow ? ($maxStagesPerRow - 1 - $offsetInRow) : $offsetInRow;

            $stageHeight = $dimensions['stageHeights'][$stageIndex];
            $rowTop = $paddingY + ($rowIndex * ($maxStageHeight + $rowGap));
            $startY = (int) ($rowTop + (($maxStageHeight - $stageHeight) / 2));
            $x = (int) ($paddingX + ($colIndex * ($nodeWidth + $gapX)));

            $stageAnchors[$stageIndex] = [
                'row' => $rowIndex,
                'col' => $colIndex,
                'isReverse' => $isReverseRow,
            ];

            foreach ($stage->values() as $nodeIndex => $competition) {
                $y = (int) ($startY + ($nodeIndex * ($nodeHeight + $gapY)));
                $nodes[$stageIndex][] = $this->buildChartNode($competition, $x, $y);
            }
        }

        return [$nodes, $stageAnchors];
    }

    private function buildChartNode($competition, int $x, int $y): array
    {
        $styles = $this->statusStyle($competition->status);
        [$lineOne, $lineTwo] = $this->splitNameLines($competition->name);

        return [
            'id' => $competition->id,
            'x' => $x,
            'y' => $y,
            'fill' => $styles['fill'],
            'stroke' => $styles['stroke'],
            'hdr' => $styles['hdr'],
            'txt' => $styles['txt'],
            'statusLabel' => $styles['label'],
            'lineOne' => $lineOne,
            'lineTwo' => $lineTwo,
            'dateText' => optional($competition->start_at)->format('Y-m-d').' → '.optional($competition->end_at)->format('Y-m-d'),
        ];
    }

    private function buildChartEdges(array $nodes, array $stageAnchors, array $layout): array
    {
        $edges = [];

        for ($stageIndex = 1; $stageIndex < count($nodes); $stageIndex++) {
            $sameRow = $stageAnchors[$stageIndex - 1]['row'] === $stageAnchors[$stageIndex]['row'];

            foreach (($nodes[$stageIndex - 1] ?? []) as $from) {
                foreach (($nodes[$stageIndex] ?? []) as $to) {
                    $edges[] = ['d' => $sameRow
                        ? $this->sameRowEdgePath($from, $to, $layout)
                        : $this->crossRowEdgePath($from, $to, $layout)];
                }
            }
        }

        return $edges;
    }

    private function sameRowEdgePath(array $from, array $to, array $layout): string
    {
        $curveOffset = 42;

        $fromToRight = $to['x'] >= $from['x'];
        $fromX = $fromToRight ? ($from['x'] + $layout['nodeWidth']) : $from['x'];
        $toX = $fromToRight ? $to['x'] : ($to['x'] + $layout['nodeWidth']);
        $fromY = $from['y'] + ($layout['nodeHeight'] / 2);
        $toY = $to['y'] + ($layout['nodeHeight'] / 2);

        return sprintf(
            'M%s,%s C%s,%s %s,%s %s,%s',
            $fromX,
            $fromY,
            $fromToRight ? $fromX + $curveOffset : $fromX - $curveOffset,
            $fromY,
            $fromToRight ? $toX - $curveOffset : $toX + $curveOffset,
            $toY,
            $toX,
            $toY
        );
    }

    private function crossRowEdgePath(array $from, array $to, array $layout): string
    {
        $fromX = $from['x'] + ($layout['nodeWidth'] / 2);
        $fromY = $from['y'] + $layout['nodeHeight'];
        $toX = $to['x'] + ($layout['nodeWidth'] / 2);
        $toY = $to['y'];

        return sprintf(
            'M%s,%s C%s,%s %s,%s %s,%s',
            $fromX,
            $fromY,
            $fromX,
            $fromY + 28,
            $toX,
            $toY - 28,
            $toX,
            $toY
        );
    }

    private function statusStyle(int $status): array
    {
        return match ($status) {
            CompetitionStatus::FINISHED => ['fill' => '#f0fdf4', 'stroke' => '#22c55e', 'hdr' => '#dcfce7', 'txt' => '#15803d', 'label' => __('messages.flow_finished')],
            CompetitionStatus::ACTIVE => ['fill' => '#fefce8', 'stroke' => '#eab308', 'hdr' => '#fef9c3', 'txt' => '#a16207', 'label' => __('messages.flow_active')],
            CompetitionStatus::CANCELLED => ['fill' => '#fff1f2', 'stroke' => '#f43f5e', 'hdr' => '#ffe4e6', 'txt' => '#be123c', 'label' => __('messages.flow_cancelled')],
            default => ['fill' => '#eff6ff', 'stroke' => '#3b82f6', 'hdr' => '#dbeafe', 'txt' => '#1d4ed8', 'label' => __('messages.flow_future')],
        };
    }

    private function splitNameLines(string $name): array
    {
        $safeName = trim($name);
        if (mb_strlen($safeName) > 56) {
            $safeName = mb_substr($safeName, 0, 56).'…';
        }

        $words = preg_split('/\s+/', $safeName);
        $lineOne = '';
        $lineTwo = '';

        foreach ($words as $word) {
            if (mb_strlen(trim($lineOne.' '.$word)) <= 28) {
                $lineOne = trim($lineOne.' '.$word);
            } elseif (mb_strlen(trim($lineTwo.' '.$word)) <= 28) {
                $lineTwo = trim($lineTwo.' '.$word);
            }
        }

        if ($lineOne === '') {
            $lineOne = mb_substr($safeName, 0, 28);
        }

        if ($lineTwo === '' && mb_strlen($safeName) > 28) {
            $lineTwo = mb_substr($safeName, 28, 28);
        }

        return [$lineOne, $lineTwo];
    }
}
