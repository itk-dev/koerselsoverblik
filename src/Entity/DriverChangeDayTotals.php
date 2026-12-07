<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DriverChangeDayTotalsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The trips of the regular citizens on one route and day, and of them the trips of the citizens
 * with a fixed driver and the driver changes. They are derived from the stop rows, and
 * `DriverChangeDayTotalsBuilder` builds the full months of each import again, because the rule
 * uses the trips of the whole month. The table has all routes, also the routes of an ignored
 * sub-agreement, because the queries apply the filters. It has no person id and no driver id. See
 * "Data model" in docs/architecture.md.
 */
#[ORM\Entity(repositoryClass: DriverChangeDayTotalsRepository::class)]
#[ORM\UniqueConstraint(columns: ['route_id', 'service_date'])]
#[ORM\Index(columns: ['service_date'])]
class DriverChangeDayTotals
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param int $regularTrips     the trips of the citizens with at least the minimum of trips in the direction and month
     * @param int $fixedDriverTrips the trips of the regular citizens who have a fixed driver in the direction and month
     * @param int $driverChanges    the trips of the citizens with a fixed driver that another person drove
     * @param int $minTrips         the value of APP_FIXED_DRIVER_MIN_TRIPS when the counters were built
     * @param int $minPercent       the value of APP_FIXED_DRIVER_MIN_PERCENT when the counters were built
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Route $route,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $serviceDate,
        #[ORM\Column]
        private int $regularTrips,
        #[ORM\Column]
        private int $fixedDriverTrips,
        #[ORM\Column]
        private int $driverChanges,
        #[ORM\Column]
        private int $minTrips,
        #[ORM\Column]
        private int $minPercent,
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

    public function getRegularTrips(): int
    {
        return $this->regularTrips;
    }

    public function getFixedDriverTrips(): int
    {
        return $this->fixedDriverTrips;
    }

    public function getDriverChanges(): int
    {
        return $this->driverChanges;
    }

    public function getMinTrips(): int
    {
        return $this->minTrips;
    }

    public function getMinPercent(): int
    {
        return $this->minPercent;
    }
}
