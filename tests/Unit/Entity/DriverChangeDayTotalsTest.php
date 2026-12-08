<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\DriverChangeDayTotals;
use App\Entity\Route;
use App\Entity\SubAgreement;
use PHPUnit\Framework\TestCase;

final class DriverChangeDayTotalsTest extends TestCase
{
    public function testRowHasItsRouteDateCountsAndSettings(): void
    {
        $route = new Route('AB-CD-01', new SubAgreement()->setReference('AB-CD'));
        $serviceDate = new \DateTimeImmutable('2026-01-05');

        $row = new DriverChangeDayTotals($route, $serviceDate, 7, 5, 2, 8, 60);

        self::assertNull($row->getId());
        self::assertSame($route, $row->getRoute());
        self::assertSame($serviceDate, $row->getServiceDate());
        self::assertSame(7, $row->getRegularTrips());
        self::assertSame(5, $row->getFixedDriverTrips());
        self::assertSame(2, $row->getDriverChanges());
        self::assertSame(8, $row->getMinTrips());
        self::assertSame(60, $row->getMinPercent());
    }
}
