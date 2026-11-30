<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Pret
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Exemplaire $exemplaire = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Adherent $adherent = null;
    #[ORM\Column] public ?\DateTimeImmutable $datePret = null;
    #[ORM\Column(type: Types::DATE_IMMUTABLE)] public ?\DateTimeImmutable $echeance = null;
    #[ORM\Column(nullable: true)] public ?\DateTimeImmutable $dateRetour = null;
    #[ORM\Column] public int $nbProlongations = 0;
    public function __toString(): string { return '#'.$this->id.' '.$this->exemplaire; }
}