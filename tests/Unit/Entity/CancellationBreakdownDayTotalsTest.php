<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\CancellationBreakdownDayTotals;
use App\Entity\Route;
use App\Entity\SubAgreement;
use App\Import\Mapping\StopType;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use PHPUnit\Framework\TestCase;

final class CancellationBreakdownDayTotalsTest extends TestCase
{
    public function testRowHasItsRouteDateLocationBandsAndCount(): void
    {
        $route = new Route('AB-CD-01', new SubAgreement()->setReference('AB-CD'));
        $serviceDate = new \DateTimeImmutable('2026-01-05');

        $row = new CancellationBreakdownDayTotals($route, $serviceDate, 'Skole 1', StopType::DropOff, CancellationTimeBand::Morning, CancellationNoticeBand::Late, 3, 60);

        self::assertNull($row->getId());
        self::assertSame($route, $row->getRoute());
        self::assertSame($serviceDate, $row->getServiceDate());
        self::assertSame('Skole 1', $row->getLocationName());
        self::assertSame(StopType::DropOff, $row->getStopType());
        self::assertSame(CancellationTimeBand::Morning, $row->getTimeBand());
        self::assertSame(CancellationNoticeBand::Late, $row->getNoticeBand());
        self::assertSame(3, $row->getCancelledStops());
        self::assertSame(60, $row->getNoticeMinutes());
    }

    public function testLocationIsEmptyForAStopAtAHome(): void
    {
        $row = new CancellationBreakdownDayTotals(new Route('AB-CD-01', new SubAgreement()->setReference('AB-CD')), new \DateTimeImmutable('2026-01-05'), null, StopType::Pickup, CancellationTimeBand::Other, CancellationNoticeBand::Unknown, 1, 60);

        self::assertNull($row->getLocationName());
    }
}
