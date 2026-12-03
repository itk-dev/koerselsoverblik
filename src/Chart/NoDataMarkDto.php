<?php

declare(strict_types=1);

namespace App\Chart;

/**
 * The mark of a label with no data in a column chart: a rectangle at the place of its column,
 * over the full plot height. Thus a label with no data does not look as a label with values of 0.
 */
final readonly class NoDataMarkDto
{
    public function __construct(
        public float $x,
        public float $y,
        public float $width,
        public float $height,
        public string $label,
    ) {
    }
}
