<?php

declare(strict_types=1);

namespace App\Tests\Integration\Report;

use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\DriverChangeDayTotalsBuilder;
use App\Report\DateRangeDto;
use App\Report\DriverChangeCalculator;
use App\Report\DriverChangeCountDto;
use App\Report\PeriodFilter;
use App\Report\PeriodRangeFactory;
use App\Report\PeriodSelectionDto;
use App\Tests\BaseScenarioTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the driver changes of the punctuality page: the period, the comparison, the months and
 * the suppliers. The base scenario is on 10 days, from 5 to 14 January 2026. Each day has 5
 * counted trips: P-001 to P-003 on R-01, and P-004 and P-005 on R-02. On 13 and 14 January,
 * another driver drives R-01.
 */
final class DriverChangeCalculatorTest extends KernelTestCase
{
    use BaseScenarioTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;

        foreach (range(5, 14) as $day) {
            $this->importBaseOn(\sprintf('2026-01-%02d', $day));
        }
        $this->entityManager->getConnection()->executeStatement("UPDATE stop_row SET driver_id = 'D-999' WHERE service_date IN ('2026-01-13', '2026-01-14') AND route_id = (SELECT id FROM route WHERE source_key = 'R-01')");
        $builder = self::getContainer()->get(DriverChangeDayTotalsBuilder::class);
        self::assertInstanceOf(DriverChangeDayTotalsBuilder::class, $builder);
        $builder->rebuild(DateRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31')));
    }

    public function testMonthHasTheSumsAndTheHistory(): void
    {
        $changes = $this->calculator()->calculate(self::select('month', '2026-01-20'));

        self::assertEquals(new DriverChangeCountDto(50, 50, 6), $changes->selected);
        self::assertEquals(DriverChangeCountDto::empty(), $changes->comparison);
        self::assertCount(12, $changes->history);
        self::assertEquals(new DriverChangeCountDto(50, 50, 6), $changes->history[11]);
        self::assertSame([8, 60], [$changes->minTrips, $changes->minPercent]);
        self::assertSame(12.0, $changes->changes()->current);
        // December has no regular citizen, so the shares have no change.
        self::assertNull($changes->changes()->change);
        self::assertNull($changes->changes()->history[10]);
    }

    /**
     * A week is compared with the week before. Week 3 (12 to 18 January) has the 2 days with the
     * other driver, and week 2 (5 to 11 January) has none.
     */
    public function testWeekIsComparedWithTheWeekBefore(): void
    {
        $changes = $this->calculator()->calculate(self::select('week', '2026-01-13'));

        self::assertEquals(new DriverChangeCountDto(15, 15, 6), $changes->selected);
        self::assertEquals(new DriverChangeCountDto(35, 35, 0), $changes->comparison);
        self::assertSame(40.0, $changes->changes()->current);
        self::assertSame(40.0, $changes->changes()->change);
    }

    /**
     * The supplier filter applies to the sums. The table of the suppliers always has all suppliers,
     * and a sub-agreement with no supplier is "Unknown".
     */
    public function testSupplierFilterAppliesToTheSumsButNotToTheTable(): void
    {
        $supplier = new Supplier()->setName('Vognmand A');
        $this->entityManager->persist($supplier);
        $subAgreement = $this->entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($supplier);
        $this->entityManager->flush();

        $changes = $this->calculator()->calculate(self::select('month', '2026-01-20', (string) $supplier->getId()));

        self::assertEquals(new DriverChangeCountDto(50, 50, 6), $changes->selected);
        self::assertEquals(['Vognmand A' => new DriverChangeCountDto(50, 50, 6)], $changes->suppliers);
        self::assertSame(12.0, $changes->supplierChanges('Vognmand A'));
        self::assertNull($changes->supplierChanges(null));
    }

    /**
     * The table has a row for each supplier. R-01 has the 6 driver changes, and R-02 has none.
     */
    public function testTableHasARowForEachSupplier(): void
    {
        $first = new Supplier()->setName('Vognmand A');
        $second = new Supplier()->setName('Vognmand B');
        $other = new SubAgreement()->setReference('S')->setSupplier($second);
        $this->entityManager->persist($first);
        $this->entityManager->persist($second);
        $this->entityManager->persist($other);
        $subAgreement = $this->entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($first);
        $this->entityManager->flush();
        // The route entity has no setter of the sub-agreement.
        $this->entityManager->getConnection()->executeStatement("UPDATE route SET sub_agreement_id = :id WHERE source_key = 'R-02'", ['id' => $other->getId()]);
        $this->entityManager->clear();

        $changes = $this->calculator()->calculate(self::select('month', '2026-01-20'));

        self::assertEquals(['Vognmand A' => new DriverChangeCountDto(30, 30, 6), 'Vognmand B' => new DriverChangeCountDto(20, 20, 0)], $changes->suppliers);
    }

    /**
     * The calculation has no comparison when the comparison period is before the start of the
     * data.
     */
    public function testNoComparisonBeforeTheStartOfTheData(): void
    {
        $changes = $this->calculator()->calculate(self::select('month', '2026-01-20', dataStart: '2026-01-01'));

        self::assertNull($changes->comparison);
        self::assertEquals(new DriverChangeCountDto(50, 50, 6), $changes->selected);
    }

    private function calculator(): DriverChangeCalculator
    {
        $calculator = self::getContainer()->get(DriverChangeCalculator::class);
        self::assertInstanceOf(DriverChangeCalculator::class, $calculator);

        return $calculator;
    }

    private static function select(string $type, string $date, ?string $supplier = null, string $dataStart = ''): PeriodSelectionDto
    {
        return new PeriodRangeFactory($dataStart)->create(PeriodFilter::fromQuery($type, $date, null, $supplier, new \DateTimeImmutable('2026-11-09')));
    }
}
