<?php

declare(strict_types=1);

namespace App\Entity;

use App\Import\Extract\StopRowDto;
use App\Import\Mapping\StopStatus;
use App\Import\Mapping\StopType;
use App\Repository\StopRowRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One stop from an extract, with the copy of its row (ADR 006). An import replaces all stop rows
 * of its date range. The person id is kept as it is in the extract (ADR 004).
 */
#[ORM\Entity(repositoryClass: StopRowRepository::class)]
#[ORM\UniqueConstraint(columns: ['mapping_name', 'row_key'])]
// A figure query for a few routes reads only the dates of its range.
#[ORM\Index(columns: ['route_id', 'service_date'])]
// The query of the citizens reads only this index, not the rows. The index starts with the date,
// so it also serves the queries of a date range. Thus there is no index on the date alone.
#[ORM\Index(columns: ['service_date', 'stop_type', 'stop_status', 'route_id', 'person_id'])]
class StopRow
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * The number of the row in the sheet of the file. A new read of the copy keeps it, so that a
     * rejected row from the copy has the number of the file. Null for a row that was imported
     * before the number was stored.
     */
    // "row_number" is a reserved word in MariaDB, and Doctrine does not quote it.
    #[ORM\Column(name: 'sheet_row_number', nullable: true)]
    private ?int $rowNumber;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $rowKey;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $serviceDate;

    #[ORM\Column]
    private int $run;

    #[ORM\Column(length: 16, enumType: StopType::class)]
    private StopType $stopType;

    #[ORM\Column(length: 16, enumType: StopStatus::class)]
    private StopStatus $stopStatus;

    #[ORM\Column(nullable: true)]
    private ?int $passengersAfter;

    #[ORM\Column(nullable: true)]
    private ?float $nextDistanceKm;

    #[ORM\Column(nullable: true)]
    private ?float $nextDurationMin;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $plannedTime;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $actualTime;

    /**
     * The actual time minus the planned time. The import calculates it in PHP, because SQL gives
     * the wall-clock difference of two local times (ADR 005).
     */
    #[ORM\Column(nullable: true)]
    private ?int $delaySeconds;

    #[ORM\Column(nullable: true)]
    private ?bool $plannedSolo;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $locationName;

    /**
     * The planned time minus the time of the cancellation, or null if the stop has no time of the
     * cancellation. The import calculates it in PHP, as the delay (ADR 005). The figures read it
     * only for a cancelled stop.
     */
    #[ORM\Column(nullable: true)]
    private ?int $cancellationNoticeSeconds;

    /**
     * The channel that gave the cancellation, as in the extract. The figures read it only for a
     * cancelled stop. The binary collation makes SQL group the values as PHP compares them: by the
     * bytes, so "Driver app" and "driver app" are two values.
     */
    #[ORM\Column(length: 255, nullable: true, options: ['collation' => 'utf8mb4_bin'])]
    private ?string $cancellationChannel;

    /**
     * The reason of the cancellation, as in the extract. The list of reasons is not fixed. The
     * collation is binary, as for the channel.
     */
    #[ORM\Column(length: 255, nullable: true, options: ['collation' => 'utf8mb4_bin'])]
    private ?string $cancellationCategory;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $personId;

    /**
     * The driver of the route on the day, from the planning system. It is personal data about the
     * driver (ADR 006). Never show it, or write it to a log or to the output of a command.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $driverId;

    /**
     * The type of the driver, as in the extract: "Person", or "Profile" for a driver profile that
     * many routes share.
     */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $driverType;

    /**
     * The owning side gives a lazy object, so Doctrine does not read the copy with the row. The
     * detach of the row also detaches the copy.
     */
    #[ORM\OneToOne(cascade: ['persist', 'detach'])]
    #[ORM\JoinColumn(nullable: false)]
    private SourceRow $sourceRow;

    public function __construct(
        StopRowDto $row,
        #[ORM\Column(length: 64)]
        private string $mappingName,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Route $route,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private ImportBatch $importBatch,
    ) {
        $this->rowNumber = $row->rowNumber;
        $this->rowKey = $row->rowKey;
        $this->serviceDate = $row->serviceDate;
        $this->run = $row->run;
        $this->stopType = $row->stopType;
        $this->stopStatus = $row->stopStatus;
        $this->passengersAfter = $row->passengersAfter;
        $this->nextDistanceKm = $row->nextDistanceKm;
        $this->nextDurationMin = $row->nextDurationMin;
        $this->plannedTime = $row->plannedTime;
        $this->actualTime = $row->actualTime;
        $this->delaySeconds = $row->delaySeconds;
        $this->plannedSolo = $row->plannedSolo;
        $this->locationName = $row->locationName;
        $this->cancellationNoticeSeconds = $row->cancellationNoticeSeconds;
        $this->cancellationChannel = $row->cancellationChannel;
        $this->cancellationCategory = $row->cancellationCategory;
        $this->personId = $row->personId;
        $this->driverId = $row->driverId;
        $this->driverType = $row->driverType;
        $this->sourceRow = new SourceRow($row->sourceValues);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMappingName(): string
    {
        return $this->mappingName;
    }

    public function getRowNumber(): ?int
    {
        return $this->rowNumber;
    }

    public function getRowKey(): ?string
    {
        return $this->rowKey;
    }

    public function getRoute(): Route
    {
        return $this->route;
    }

    public function getServiceDate(): \DateTimeImmutable
    {
        return $this->serviceDate;
    }

    public function getRun(): int
    {
        return $this->run;
    }

    public function getStopType(): StopType
    {
        return $this->stopType;
    }

    public function getStopStatus(): StopStatus
    {
        return $this->stopStatus;
    }

    public function getPassengersAfter(): ?int
    {
        return $this->passengersAfter;
    }

    public function getNextDistanceKm(): ?float
    {
        return $this->nextDistanceKm;
    }

    public function getNextDurationMin(): ?float
    {
        return $this->nextDurationMin;
    }

    public function getPlannedTime(): \DateTimeImmutable
    {
        return $this->plannedTime;
    }

    public function getActualTime(): ?\DateTimeImmutable
    {
        return $this->actualTime;
    }

    public function getDelaySeconds(): ?int
    {
        return $this->delaySeconds;
    }

    public function getPlannedSolo(): ?bool
    {
        return $this->plannedSolo;
    }

    public function getLocationName(): ?string
    {
        return $this->locationName;
    }

    public function getCancellationNoticeSeconds(): ?int
    {
        return $this->cancellationNoticeSeconds;
    }

    public function getCancellationChannel(): ?string
    {
        return $this->cancellationChannel;
    }

    public function getCancellationCategory(): ?string
    {
        return $this->cancellationCategory;
    }

    public function getPersonId(): ?string
    {
        return $this->personId;
    }

    public function getDriverId(): ?string
    {
        return $this->driverId;
    }

    public function getDriverType(): ?string
    {
        return $this->driverType;
    }

    public function getSourceRow(): SourceRow
    {
        return $this->sourceRow;
    }

    public function getImportBatch(): ImportBatch
    {
        return $this->importBatch;
    }
}
