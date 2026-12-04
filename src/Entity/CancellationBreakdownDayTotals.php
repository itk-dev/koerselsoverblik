<?php

declare(strict_types=1);

namespace App\Entity;

use App\Import\Mapping\StopType;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The cancelled stops of one route, day, location, stop type, time band and notice band, for the
 * panel "Hvor og hvornår kommer aflysningerne?". They are derived from the stop rows, and
 * `CancellationBreakdownDayTotalsBuilder` builds them again for each import. The table has all
 * routes, also the routes of an ignored sub-agreement, because the queries apply the filters. It
 * has no person ids. See "Data model" in docs/architecture.md.
 */
#[ORM\Entity(repositoryClass: CancellationBreakdownDayTotalsRepository::class)]
#[ORM\Index(columns: ['service_date'])]
class CancellationBreakdownDayTotals
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param ?string                $locationName   the institution of the stops, or null for a stop at a home. Never shown with a person id
     * @param CancellationTimeBand   $timeBand       the band of the planned time of the stops
     * @param CancellationNoticeBand $noticeBand     the band of the notice of the stops
     * @param int                    $cancelledStops the cancelled stops
     * @param int                    $noticeMinutes  the value of APP_CANCELLATION_NOTICE_MINUTES when the counters were built
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Route $route,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $serviceDate,
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $locationName,
        #[ORM\Column(length: 16, enumType: StopType::class)]
        private StopType $stopType,
        #[ORM\Column(length: 32, enumType: CancellationTimeBand::class)]
        private CancellationTimeBand $timeBand,
        #[ORM\Column(length: 32, enumType: CancellationNoticeBand::class)]
        private CancellationNoticeBand $noticeBand,
        #[ORM\Column]
        private int $cancelledStops,
        #[ORM\Column]
        private int $noticeMinutes,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRoute(): Route
    {
        return $this->route;
    }

    public function getServiceDate(): \DateTimeImmutable
    {
        return $this->serviceDate;
    }

    public function getLocationName(): ?string
    {
        return $this->locationName;
    }

    public function getStopType(): StopType
    {
        return $this->stopType;
    }

    public function getTimeBand(): CancellationTimeBand
    {
        return $this->timeBand;
    }

    public function getNoticeBand(): CancellationNoticeBand
    {
        return $this->noticeBand;
    }

    public function getCancelledStops(): int
    {
        return $this->cancelledStops;
    }

    public function getNoticeMinutes(): int
    {
        return $this->noticeMinutes;
    }
}
