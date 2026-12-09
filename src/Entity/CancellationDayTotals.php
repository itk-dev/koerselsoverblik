<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CancellationDayTotalsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The cancelled trips of one route, day, channel and category. They are derived from the stop
 * rows, and `CancellationDayTotalsBuilder` builds them again for each import. The table has all
 * routes, also the routes of an ignored sub-agreement, because the queries apply the filters. It
 * has no person ids. See "Data model" in docs/architecture.md.
 */
#[ORM\Entity(repositoryClass: CancellationDayTotalsRepository::class)]
#[ORM\Index(columns: ['service_date'])]
class CancellationDayTotals
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param ?string $channel              the channel that gave the cancellation, as in the extract, or null if the stop has none
     * @param ?string $category             the reason of the cancellation, as in the extract, or null if the stop has none
     * @param int     $cancelledTrips       the cancelled pickups
     * @param int     $cancelledInTimeTrips the cancelled pickups with a notice of more than the limit
     * @param int     $cancelledLateTrips   the cancelled pickups with a notice of the limit or less
     * @param int     $noticeMinutes        the value of APP_CANCELLATION_NOTICE_MINUTES when the counters were built
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Route $route,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $serviceDate,
        // The binary collation makes SQL group the values by the bytes, as PHP compares them.
        #[ORM\Column(length: 255, nullable: true, options: ['collation' => 'utf8mb4_bin'])]
        private ?string $channel,
        #[ORM\Column(length: 255, nullable: true, options: ['collation' => 'utf8mb4_bin'])]
        private ?string $category,
        #[ORM\Column]
        private int $cancelledTrips,
        #[ORM\Column]
        private int $cancelledInTimeTrips,
        #[ORM\Column]
        private int $cancelledLateTrips,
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

    public function getChannel(): ?string
    {
        return $this->channel;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function getCancelledTrips(): int
    {
        return $this->cancelledTrips;
    }

    public function getCancelledInTimeTrips(): int
    {
        return $this->cancelledInTimeTrips;
    }

    public function getCancelledLateTrips(): int
    {
        return $this->cancelledLateTrips;
    }

    public function getNoticeMinutes(): int
    {
        return $this->noticeMinutes;
    }
}
