<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Personne
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 100)] public string $nom = '';
    #[ORM\Column(length: 100, nullable: true)] public ?string $prenom = null;
    public function __toString(): string { return trim($this->prenom.' '.$this->nom); }
}