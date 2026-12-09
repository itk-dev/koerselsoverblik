<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\CancellationDayTotals;
use App\Entity\Route;
use App\Entity\SubAgreement;
use PHPUnit\Framework\TestCase;

final class CancellationDayTotalsTest extends TestCase
{
    public function testRowHasItsRouteDateChannelCategoryAndCounts(): void
    {
        $route = new Route('AB-CD-01', new SubAgreement()->setReference('AB-CD'));
        $serviceDate = new \DateTimeImmutable('2026-01-05');

        $row = new CancellationDayTotals($route, $serviceDate, 'Driver app', 'NoShow', 6, 3, 2, 60);

        self::assertNull($row->getId());
        self::assertSame($route, $row->getRoute());
        self::assertSame($serviceDate, $row->getServiceDate());
        self::assertSame('Driver app', $row->getChannel());
        self::assertSame('NoShow', $row->getCategory());
        self::assertSame(6, $row->getCancelledTrips());
        self::assertSame(3, $row->getCancelledInTimeTrips());
        self::assertSame(2, $row->getCancelledLateTrips());
        self::assertSame(60, $row->getNoticeMinutes());
    }

    public function testChannelAndCategoryCanBeEmpty(): void
    {
        $row = new CancellationDayTotals(new Route('AB-CD-01', new SubAgreement()->setReference('AB-CD')), new \DateTimeImmutable('2026-01-05'), null, null, 1, 0, 0, 60);

        self::assertNull($row->getChannel());
        self::assertNull($row->getCategory());
    }
}
