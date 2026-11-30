<?php
namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPenalite;
use App\Enum\StatutReservation;
use App\Enum\StatutTransfert;
use App\Exception\RegleMetierException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class PretService
{
    public const PENALITE_PAR_JOUR = 0.10;
    public const PENALITE_PLAFOND = 10.00;
    public const FORFAIT_PERTE = '25.00';
    public const FORFAIT_ABIME = '5.00';
    public const JOURS_MISE_DE_COTE = 7;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function emprunter(Adherent $adherent, Exemplaire $exemplaire, \DateTimeImmutable $now = new \DateTimeImmutable()): Pret
    {
        return $this->transaction(function () use ($adherent, $exemplaire, $now) {
            $this->em->refresh($exemplaire, LockMode::PESSIMISTIC_WRITE);
            $this->verifierAdherent($adherent, $now);

            $enCours = $this->em->getRepository(Pret::class)->count(['adherent' => $adherent, 'dateRetour' => null]);
            if ($enCours >= $adherent->formule->maxPrets) {
                throw new RegleMetierException('Nombre maximum de prêts simultanés atteint pour la formule '.$adherent->formule->nom.'.');
            }

            if ($exemplaire->statut === StatutExemplaire::RESERVE) {
                $reservation = $this->em->getRepository(Reservation::class)->findOneBy([
                    'adherent' => $adherent,
                    'edition' => $exemplaire->edition,
                    'statut' => StatutReservation::DISPONIBLE,
                ]);
                if (!$reservation) {
                    throw new RegleMetierException('Cet exemplaire est mis de côté pour un autre adhérent.');
                }
                $reservation->statut = StatutReservation::SATISFAITE;
            } elseif ($exemplaire->statut !== StatutExemplaire::DISPONIBLE) {
                throw new RegleMetierException('Exemplaire non disponible (statut : '.$exemplaire->statut->value.').');
            }

            $pret = new Pret();
            $pret->exemplaire = $exemplaire;
            $pret->adherent = $adherent;
            $pret->datePret = $now;
            $pret->echeance = $now->setTime(0, 0)->modify('+'.$adherent->formule->dureeJours.' days');
            $exemplaire->statut = StatutExemplaire::EMPRUNTE;
            $this->em->persist($pret);

            return $pret;
        });
    }

    /** @return Penalite[] pénalités créées (retard, dégradation) */
    public function rendre(Pret $pret, ?EtatExemplaire $etat = null, \DateTimeImmutable $now = new \DateTimeImmutable()): array
    {
        return $this->transaction(function () use ($pret, $etat, $now) {
            if ($pret->dateRetour !== null) {
                throw new RegleMetierException('Ce prêt est déjà clôturé.');
            }
            $exemplaire = $pret->exemplaire;
            $this->em->refresh($exemplaire, LockMode::PESSIMISTIC_WRITE);

            $pret->dateRetour = $now;
            $penalites = [];

            $jours = $this->joursRetard($pret->echeance, $now);
            if ($jours > 0) {
                $montant = number_format(min($jours * self::PENALITE_PAR_JOUR, self::PENALITE_PLAFOND), 2, '.', '');
                $penalites[] = $this->creerPenalite($pret, $montant, 'retard');
            }

            if ($etat === EtatExemplaire::ABIME) {
                $exemplaire->etat = EtatExemplaire::ABIME;
                $exemplaire->statut = StatutExemplaire::RETIRE;
                $penalites[] = $this->creerPenalite($pret, self::FORFAIT_ABIME, 'abime');
            } else {
                if ($etat !== null) {
                    $exemplaire->etat = $etat;
                }
                $this->attribuer($exemplaire, $now);
            }

            return $penalites;
        });
    }

    public function declarerPerdu(Pret $pret, \DateTimeImmutable $now = new \DateTimeImmutable()): Penalite
    {
        return $this->transaction(function () use ($pret, $now) {
            if ($pret->dateRetour !== null) {
                throw new RegleMetierException('Ce prêt est déjà clôturé.');
            }
            $pret->dateRetour = $now;
            $pret->exemplaire->statut = StatutExemplaire::PERDU;

            return $this->creerPenalite($pret, self::FORFAIT_PERTE, 'perte');
        });
    }

    public function prolonger(Pret $pret, \DateTimeImmutable $now = new \DateTimeImmutable()): Pret
    {
        return $this->transaction(function () use ($pret, $now) {
            if ($pret->dateRetour !== null) {
                throw new RegleMetierException('Ce prêt est déjà clôturé.');
            }
            $this->verifierAdherent($pret->adherent, $now);

            if ($pret->nbProlongations >= $pret->adherent->formule->maxProlongations) {
                throw new RegleMetierException('Nombre maximum de prolongations atteint.');
            }
            if ($this->joursRetard($pret->echeance, $now) > 0) {
                throw new RegleMetierException('Un prêt en retard ne peut pas être prolongé.');
            }
            $attente = $this->em->getRepository(Reservation::class)->count([
                'edition' => $pret->exemplaire->edition,
                'statut' => StatutReservation::EN_ATTENTE,
            ]);
            if ($attente > 0) {
                throw new RegleMetierException('Prolongation impossible : des adhérents attendent ce document.');
            }

            $pret->echeance = $pret->echeance->modify('+'.$pret->adherent->formule->dureeJours.' days');
            ++$pret->nbProlongations;

            return $pret;
        });
    }

    public function reserver(Adherent $adherent, Edition $edition, Site $siteRetrait, \DateTimeImmutable $now = new \DateTimeImmutable()): Reservation
    {
        return $this->transaction(function () use ($adherent, $edition, $siteRetrait, $now) {
            $this->verifierAdherent($adherent, $now);

            foreach ([StatutReservation::EN_ATTENTE, StatutReservation::DISPONIBLE] as $statut) {
                if ($this->em->getRepository(Reservation::class)->count(['adherent' => $adherent, 'edition' => $edition, 'statut' => $statut]) > 0) {
                    throw new RegleMetierException('Vous avez déjà une réservation active pour cette édition.');
                }
            }

            $disponibles = $this->em->getRepository(Exemplaire::class)->findBy(['edition' => $edition, 'statut' => StatutExemplaire::DISPONIBLE]);
            foreach ($disponibles as $d) {
                if ($d->site->id === $siteRetrait->id) {
                    throw new RegleMetierException('Un exemplaire est disponible sur place : empruntez-le directement.');
                }
            }

            $reservation = new Reservation();
            $reservation->adherent = $adherent;
            $reservation->edition = $edition;
            $reservation->siteRetrait = $siteRetrait;
            $reservation->dateDemande = $now;
            $this->em->persist($reservation);
            $this->em->flush();

            if ($disponibles !== []) {
                $this->attribuer($disponibles[0], $now);
            }

            return $reservation;
        });
    }

    public function annulerReservation(Reservation $reservation, \DateTimeImmutable $now = new \DateTimeImmutable()): void
    {
        $this->transaction(function () use ($reservation, $now) {
            if (!in_array($reservation->statut, [StatutReservation::EN_ATTENTE, StatutReservation::DISPONIBLE], true)) {
                throw new RegleMetierException('Cette réservation ne peut plus être annulée.');
            }
            $etaitDisponible = $reservation->statut === StatutReservation::DISPONIBLE;
            $reservation->statut = StatutReservation::ANNULEE;
            $this->em->flush();

            if ($etaitDisponible) {
                $this->reattribuer($reservation->edition, $now);
            }
        });
    }

    /** Expire les réservations mises de côté depuis trop longtemps et passe au suivant. */
    public function expirerReservations(\DateTimeImmutable $now = new \DateTimeImmutable()): int
    {
        return $this->transaction(function () use ($now) {
            $expirees = $this->em->createQuery('SELECT r FROM App\Entity\Reservation r WHERE r.statut = :s AND r.expireLe < :now')
                ->setParameter('s', StatutReservation::DISPONIBLE)
                ->setParameter('now', $now)
                ->getResult();

            foreach ($expirees as $reservation) {
                $reservation->statut = StatutReservation::EXPIREE;
                $this->em->flush();
                $this->reattribuer($reservation->edition, $now);
                $this->em->flush();
            }

            return count($expirees);
        });
    }

    public function recevoirTransfert(Transfert $transfert, \DateTimeImmutable $now = new \DateTimeImmutable()): void
    {
        $this->transaction(function () use ($transfert, $now) {
            if ($transfert->statut !== StatutTransfert::EN_COURS) {
                throw new RegleMetierException('Ce transfert est déjà reçu.');
            }
            $transfert->statut = StatutTransfert::RECU;
            $transfert->dateReception = $now;
            $transfert->exemplaire->site = $transfert->destination;
            $transfert->exemplaire->statut = StatutExemplaire::RESERVE;
        });
    }

    /** Sert le premier de la file d'attente avec cet exemplaire, sinon le remet en rayon. */
    private function attribuer(Exemplaire $exemplaire, \DateTimeImmutable $now): void
    {
        $reservation = $this->em->getRepository(Reservation::class)->findOneBy(
            ['edition' => $exemplaire->edition, 'statut' => StatutReservation::EN_ATTENTE],
            ['dateDemande' => 'ASC', 'id' => 'ASC']
        );

        if ($reservation === null) {
            $exemplaire->statut = StatutExemplaire::DISPONIBLE;

            return;
        }

        $reservation->statut = StatutReservation::DISPONIBLE;
        $reservation->expireLe = $now->modify('+'.self::JOURS_MISE_DE_COTE.' days');

        if ($reservation->siteRetrait->id !== $exemplaire->site->id) {
            $transfert = new Transfert();
            $transfert->exemplaire = $exemplaire;
            $transfert->origine = $exemplaire->site;
            $transfert->destination = $reservation->siteRetrait;
            $transfert->dateEnvoi = $now;
            $this->em->persist($transfert);
            $exemplaire->statut = StatutExemplaire::EN_TRANSIT;
        } else {
            $exemplaire->statut = StatutExemplaire::RESERVE;
        }
    }

    private function reattribuer(Edition $edition, \DateTimeImmutable $now): void
    {
        $exemplaire = $this->em->getRepository(Exemplaire::class)->findOneBy(['edition' => $edition, 'statut' => StatutExemplaire::RESERVE]);
        if ($exemplaire !== null) {
            $this->attribuer($exemplaire, $now);
        }
    }

    private function verifierAdherent(Adherent $adherent, \DateTimeImmutable $now): void
    {
        if (!$adherent->actif) {
            throw new RegleMetierException('Compte adhérent inactif.');
        }
        if ($adherent->finAbonnement < $now->setTime(0, 0)) {
            throw new RegleMetierException('Abonnement expiré.');
        }
        $dues = $this->em->getRepository(Penalite::class)->count(['adherent' => $adherent, 'statut' => StatutPenalite::DUE]);
        if ($dues > 0) {
            throw new RegleMetierException('Des pénalités impayées bloquent les emprunts et prolongations.');
        }
    }

    private function joursRetard(\DateTimeImmutable $echeance, \DateTimeImmutable $now): int
    {
        return (int) $echeance->setTime(0, 0)->diff($now->setTime(0, 0))->format('%r%a');
    }

    private function creerPenalite(Pret $pret, string $montant, string $motif): Penalite
    {
        $penalite = new Penalite();
        $penalite->pret = $pret;
        $penalite->adherent = $pret->adherent;
        $penalite->montant = $montant;
        $penalite->motif = $motif;
        $this->em->persist($penalite);

        return $penalite;
    }

    private function transaction(callable $fn): mixed
    {
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            $resultat = $fn();
            $this->em->flush();
            $conn->commit();

            return $resultat;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}