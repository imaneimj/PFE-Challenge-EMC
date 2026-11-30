<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Formule
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 50)] public string $nom = '';
    #[ORM\Column] public int $maxPrets = 3;
    #[ORM\Column] public int $dureeJours = 21;
    #[ORM\Column] public int $maxProlongations = 1;
    #[ORM\Column(type: 'decimal', precision: 8, scale: 2)] public string $tarif = '0.00';
    public function __toString(): string { return $this->nom; }
}