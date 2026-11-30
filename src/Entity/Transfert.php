<?php
namespace App\Entity;

use App\Enum\StatutTransfert;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Transfert
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Exemplaire $exemplaire = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Site $origine = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Site $destination = null;
    #[ORM\Column] public ?\DateTimeImmutable $dateEnvoi = null;
    #[ORM\Column(nullable: true)] public ?\DateTimeImmutable $dateReception = null;
    #[ORM\Column(enumType: StatutTransfert::class)] public StatutTransfert $statut = StatutTransfert::EN_COURS;
    public function __toString(): string { return '#'.$this->id; }
}