<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RouteRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A route (rute) from the extract, for example "AB-CD-01". One run of it on one date is a route
 * run (vognløb). The import of driving data creates it. It is not created by hand.
 */
#[ORM\Entity(repositoryClass: RouteRepository::class)]
class Route
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param string $sourceKey the route name in the extract
     */
    public function __construct(
        #[ORM\Column(length: 255, unique: true)]
        private string $sourceKey,
        #[ORM\ManyToOne(inversedBy: 'routes')]
        #[ORM\JoinColumn(nullable: false)]
        private SubAgreement $subAgreement,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSourceKey(): string
    {
        return $this->sourceKey;
    }

    public function getSubAgreement(): SubAgreement
    {
        return $this->subAgreement;
    }
}
