<?php
namespace App\Entity;

use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Exemplaire
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Edition $edition = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Site $site = null;
    #[ORM\Column(length: 30, unique: true)] public string $codeBarres = '';
    #[ORM\Column(enumType: EtatExemplaire::class)] public EtatExemplaire $etat = EtatExemplaire::BON;
    #[ORM\Column(enumType: StatutExemplaire::class)] public StatutExemplaire $statut = StatutExemplaire::DISPONIBLE;
    public function __toString(): string { return $this->codeBarres; }
}