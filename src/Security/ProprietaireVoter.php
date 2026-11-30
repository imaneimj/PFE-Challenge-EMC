<?php
namespace App\Security;

use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Un adhérent ne peut agir que sur SES prêts et SES réservations. */
class ProprietaireVoter extends Voter
{
    public const GERER = 'GERER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::GERER && ($subject instanceof Pret || $subject instanceof Reservation);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Utilisateur) {
            return false;
        }

        return $subject->adherent?->utilisateur?->id === $user->id;
    }
}