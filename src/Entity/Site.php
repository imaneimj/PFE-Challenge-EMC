<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Site
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 100)] public string $nom = '';
    #[ORM\Column(length: 255)] public string $adresse = '';
    public function __toString(): string { return $this->nom; }
}