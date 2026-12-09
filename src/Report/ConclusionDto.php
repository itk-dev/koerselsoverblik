<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The conclusion of the overview: the headline, and the measures of the sentence.
 */
final readonly class ConclusionDto
{
    /**
     * @param list<ConclusionReadingDto> $readings the selected measures with a value in both periods, in the order of the enum. The list is empty if there is no comparison
     * @param list<ConclusionMeasure>    $missing  the selected measures with no value in the selected period or in the comparison period, in the order of the enum
     */
    public function __construct(
        public ConclusionTone $tone,
        public array $readings,
        public array $missing = [],
    ) {
    }
}
