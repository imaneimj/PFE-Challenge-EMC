<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Adherent
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 20, unique: true)] public string $numero = '';
    #[ORM\Column(length: 100)] public string $nom = '';
    #[ORM\Column(length: 100)] public string $prenom = '';
    #[ORM\OneToOne, ORM\JoinColumn(nullable: true)] public ?Utilisateur $utilisateur = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Formule $formule = null;
    #[ORM\Column(type: Types::DATE_IMMUTABLE)] public ?\DateTimeImmutable $finAbonnement = null;
    #[ORM\Column] public bool $actif = true;
    public function __toString(): string { return $this->prenom.' '.$this->nom.' ('.$this->numero.')'; }
}