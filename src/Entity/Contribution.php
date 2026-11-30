<?php
namespace App\Entity;

use App\Enum\RoleContribution;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Contribution
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne(inversedBy: 'contributions'), ORM\JoinColumn(nullable: false)] public ?Oeuvre $oeuvre = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Personne $personne = null;
    #[ORM\Column(enumType: RoleContribution::class)] public RoleContribution $role = RoleContribution::AUTEUR;
    #[ORM\Column] public int $ordre = 1;
    public function __toString(): string { return $this->personne.' ('.$this->role->value.')'; }
}