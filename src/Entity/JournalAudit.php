<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class JournalAudit
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 180)] public string $utilisateur = '';
    #[ORM\Column(length: 50)] public string $action = '';
    #[ORM\Column(length: 255)] public string $cible = '';
    #[ORM\Column] public ?\DateTimeImmutable $dateAction = null;
    public function __toString(): string { return '#'.$this->id; }
}