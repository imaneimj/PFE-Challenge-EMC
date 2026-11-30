<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Edition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne(inversedBy: 'editions'), ORM\JoinColumn(nullable: false)] public ?Oeuvre $oeuvre = null;
    #[ORM\Column(length: 13, unique: true, nullable: true)] public ?string $isbn = null;
    #[ORM\Column(length: 150, nullable: true)] public ?string $editeur = null;
    #[ORM\Column(nullable: true)] public ?int $annee = null;
    #[ORM\Column(length: 5)] public string $langue = 'fr';
    #[ORM\Column(length: 30)] public string $support = 'poche';
    #[ORM\Column(length: 500, nullable: true)] public ?string $couvertureUrl = null;
    #[ORM\Column] public bool $aVerifier = false;
    public function __toString(): string { return $this->oeuvre.' — '.$this->editeur.' '.$this->annee; }
}