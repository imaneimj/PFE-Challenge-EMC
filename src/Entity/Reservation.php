<?php
namespace App\Entity;

use App\Enum\StatutReservation;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Adherent $adherent = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Edition $edition = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Site $siteRetrait = null;
    #[ORM\Column] public ?\DateTimeImmutable $dateDemande = null;
    #[ORM\Column(enumType: StatutReservation::class)] public StatutReservation $statut = StatutReservation::EN_ATTENTE;
    #[ORM\Column(nullable: true)] public ?\DateTimeImmutable $expireLe = null;
    public function __toString(): string { return '#'.$this->id; }
}