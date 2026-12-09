<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Supplier;
use App\Report\DanishOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Supplier>
 */
class SupplierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Supplier::class);
    }

    /**
     * Gives all suppliers in the Danish order of the name, as the supplier tables. The collation
     * of the database does not know the Danish order, so PHP sorts the suppliers.
     *
     * @return list<Supplier>
     */
    public function findAllByName(): array
    {
        /** @var list<Supplier> $suppliers */
        $suppliers = $this->findAll();
        usort($suppliers, static fn (Supplier $a, Supplier $b): int => DanishOrder::compare($a->getName(), $b->getName()));

        return $suppliers;
    }
}
