<?php

declare(strict_types=1);

namespace App\Chart;

/**
 * The positions of a stacked column chart, as in `columnChart({stacked: true})` of the
 * prototype. The template only draws them.
 */
final readonly class ColumnChartGeometry
{
    /**
     * The part of the space of a label that the column fills.
     */
    private const float COLUMN_SHARE = 0.62;

    /**
     * @param list<GridLineDto>   $gridLines
     * @param list<AxisLabelDto>  $xLabels
     * @param list<BarDto>        $bars
     * @param int                 $width     the width of the viewBox
     * @param int                 $right     the right edge of the plot area
     * @param list<NoDataMarkDto> $noData    the marks of the labels with no data
     */
    private function __construct(
        public array $gridLines,
        public array $xLabels,
        public array $bars,
        public int $width,
        public int $right,
        public array $noData,
    ) {
    }

    /**
     * Stacks the series in their order, the first at the bottom. A value of 0 has no bar. A label
     * where no series has a value has no data, and gets a mark. A label where only some series
     * have no value gets no mark: the missing values count as 0, as in the stack.
     *
     * @param list<string>         $labels the labels of the horizontal axis
     * @param list<ChartSeriesDto> $series
     * @param int                  $width  the width of the viewBox, see Scale
     */
    public static function build(array $labels, array $series, int $width = Scale::WIDTH): self
    {
        $totals = [];
        foreach ($labels as $index => $label) {
            $totals[] = array_sum(array_map(static fn (ChartSeriesDto $item): float => $item->values[$index] ?? 0.0, $series));
        }
        $top = Scale::niceMax(max([1.0, ...$totals]) * Scale::HEADROOM);
        $slot = Scale::plotWidth($width) / max(1, \count($labels));
        $columnWidth = $slot * self::COLUMN_SHARE;

        $xLabels = [];
        $bars = [];
        $noData = [];
        foreach ($labels as $index => $label) {
            $left = Scale::LEFT + $slot * $index;
            $xLabels[] = new AxisLabelDto($label, $left + $slot / 2);
            if ([] !== $series && array_all($series, static fn (ChartSeriesDto $item): bool => null === ($item->values[$index] ?? null))) {
                $noData[] = new NoDataMarkDto($left + ($slot - $columnWidth) / 2, Scale::TOP, $columnWidth, Scale::BOTTOM - Scale::TOP, $label);
            }
            $stacked = 0.0;
            foreach ($series as $item) {
                $value = $item->values[$index] ?? 0.0;
                if ($value <= 0) {
                    continue;
                }
                $height = Scale::BOTTOM - Scale::y($value, $top);
                $stacked += $height;
                $bars[] = new BarDto($left + ($slot - $columnWidth) / 2, Scale::BOTTOM - $stacked, $columnWidth, $height, $item->cssClass, $item->name, $label, $value, $item->counts[$index] ?? null);
            }
        }

        return new self(Scale::gridLines($top), $xLabels, $bars, $width, Scale::right($width), $noData);
    }
}
