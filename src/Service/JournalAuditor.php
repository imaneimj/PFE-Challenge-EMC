<?php
namespace App\Service;

use App\Entity\JournalAudit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class JournalAuditor
{
    public function __construct(private EntityManagerInterface $em, private Security $security)
    {
    }

    public function log(string $action, string $cible): void
    {
        $j = new JournalAudit();
        $j->utilisateur = $this->security->getUser()?->getUserIdentifier() ?? 'systeme';
        $j->action = $action;
        $j->cible = mb_substr($cible, 0, 255);
        $j->dateAction = new \DateTimeImmutable();
        $this->em->persist($j);
        $this->em->flush();
    }
}