<?php

declare(strict_types=1);

namespace App\Tests\Integration\Report;

use App\Entity\Supplier;
use App\Report\ConclusionMeasure;
use App\Report\ConclusionThreshold;
use App\Report\PeriodSelector;
use App\Report\PeriodType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Checks that the selector reads the filters, and that a supplier id that does not exist gives
 * all suppliers.
 */
final class PeriodSelectorTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testSelectorReadsTheFiltersWithAnExistingSupplier(): void
    {
        self::mockTime('2026-09-18 10:00:00');
        $supplier = $this->supplier();

        $selection = $this->selector()->select('quarter', '2026-05-05', 'last_year', (string) $supplier->getId(), ['solo'], '0');

        self::assertSame(PeriodType::Quarter, $selection->filter->type);
        self::assertSame('2026-04-01', $selection->selectedRange->firstDate->format('Y-m-d'));
        self::assertSame($supplier->getId(), $selection->filter->supplier);
        self::assertSame([$supplier], $selection->suppliers);
        self::assertSame([ConclusionMeasure::RealSolo], $selection->filter->measures);
        self::assertSame(ConclusionThreshold::Any, $selection->filter->threshold);
    }

    /**
     * The filter bar shows the suppliers in the Danish order of the name, as the supplier tables.
     * "Aa" is "Å", so it comes after "Vognmand B". The database puts it first.
     */
    public function testSuppliersAreInTheDanishOrderOfTheName(): void
    {
        $this->supplier('Vognmand B');
        $this->supplier('Vognmand Aa');
        $this->supplier('Vognmand A');

        $selection = $this->selector()->select(null, null, null, null);

        self::assertSame(['Vognmand A', 'Vognmand B', 'Vognmand Aa'], array_map(static fn (Supplier $supplier): string => $supplier->getName(), $selection->suppliers));
    }

    /**
     * The tables highlight the row of the selected supplier. They know the supplier by the name.
     */
    public function testSelectionGivesTheNameOfTheSelectedSupplier(): void
    {
        $this->supplier('Vognmand A');
        $supplier = $this->supplier('Vognmand B');

        self::assertSame('Vognmand B', $this->selector()->select(null, null, null, (string) $supplier->getId())->supplierName());
        self::assertNull($this->selector()->select(null, null, null, null)->supplierName());
    }

    public function testSupplierThatDoesNotExistGivesAllSuppliers(): void
    {
        self::mockTime('2026-09-18 10:00:00');
        $supplier = $this->supplier();

        $selection = $this->selector()->select(null, null, null, (string) ((int) $supplier->getId() + 1000));

        self::assertNull($selection->filter->supplier);
        self::assertSame('2026-09-18', $selection->selectedRange->lastDate->format('Y-m-d'));
    }

    private function supplier(string $name = 'Vognmand A'): Supplier
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $supplier = new Supplier()->setName($name);
        $entityManager->persist($supplier);
        $entityManager->flush();

        return $supplier;
    }

    private function selector(): PeriodSelector
    {
        $selector = self::getContainer()->get(PeriodSelector::class);
        self::assertInstanceOf(PeriodSelector::class, $selector);

        return $selector;
    }
}
