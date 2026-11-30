<?php
namespace App\Entity;

use App\Enum\TypeOeuvre;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Oeuvre
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 255)] public string $titre = '';
    #[ORM\Column(enumType: TypeOeuvre::class)] public TypeOeuvre $type = TypeOeuvre::LIVRE;
    /** @var Collection<int, Edition> */
    #[ORM\OneToMany(targetEntity: Edition::class, mappedBy: 'oeuvre')] public Collection $editions;
    /** @var Collection<int, Contribution> */
    #[ORM\OneToMany(targetEntity: Contribution::class, mappedBy: 'oeuvre', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC'])] public Collection $contributions;
    public function __construct() { $this->editions = new ArrayCollection(); $this->contributions = new ArrayCollection(); }
    public function __toString(): string { return $this->titre; }
}