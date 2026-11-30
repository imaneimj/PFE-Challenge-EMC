<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column(length: 180, unique: true)] public string $email = '';
    #[ORM\Column] public string $motDePasse = '';
    #[ORM\Column(type: 'json')] public array $roles = [];
    #[ORM\Column] public bool $totpActif = false;
    /** Non persisté : sert uniquement au formulaire d'administration. */
    public ?string $plainPassword = null;
    public function getUserIdentifier(): string { return $this->email; }
    public function getRoles(): array { return array_unique([...$this->roles, 'ROLE_USER']); }
    public function getPassword(): string { return $this->motDePasse; }
    public function eraseCredentials(): void { $this->plainPassword = null; }
    public function __toString(): string { return $this->email; }
}