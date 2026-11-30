<?php
namespace App\Entity;

use App\Enum\StatutPenalite;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Penalite
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Pret $pret = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Adherent $adherent = null;
    #[ORM\Column(type: 'decimal', precision: 8, scale: 2)] public string $montant = '0.00';
    #[ORM\Column(length: 30)] public string $motif = 'retard';
    #[ORM\Column(enumType: StatutPenalite::class)] public StatutPenalite $statut = StatutPenalite::DUE;
    public function __toString(): string { return '#'.$this->id.' '.$this->montant.' €'; }
}