<?php

declare(strict_types=1);

namespace App\Report;

/**
 * One row of a block of the panel "Hvor og hvornår kommer aflysningerne?": a location or a band,
 * the cancelled stops or trips, and the share of the block.
 */
final readonly class CancellationShareRowDto
{
    /**
     * @param ?string $value    the name of a location, or null for a band
     * @param ?string $labelKey the translation key of a band, or null for a location
     * @param ?float  $share    the share of the block in percent, or null if the block has nothing
     */
    public function __construct(
        public ?string $value,
        public ?string $labelKey,
        public int $cancelled,
        public ?float $share,
    ) {
    }
}
