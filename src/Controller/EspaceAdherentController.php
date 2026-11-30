<?php
namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Enum\StatutPenalite;
use App\Enum\StatutReservation;
use App\Exception\RegleMetierException;
use App\Security\ProprietaireVoter;
use App\Service\PretService;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mon-espace')]
#[IsGranted('ROLE_ADHERENT')]
class EspaceAdherentController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private PretService $service)
    {
    }

    private function adherent(): Adherent
    {
        $a = $this->em->getRepository(Adherent::class)->findOneBy(['utilisateur' => $this->getUser()]);
        if (!$a) {
            throw $this->createAccessDeniedException('Aucune fiche adhérent liée à ce compte.');
        }

        return $a;
    }

    #[Route('', name: 'app_espace')]
    public function index(): Response
    {
        $a = $this->adherent();
        $repoPret = $this->em->getRepository(Pret::class);

        $reservations = $this->em->getRepository(Reservation::class)->createQueryBuilder('r')
            ->where('r.adherent = :a AND r.statut IN (:s)')
            ->setParameter('a', $a)
            ->setParameter('s', [StatutReservation::EN_ATTENTE->value, StatutReservation::DISPONIBLE->value])
            ->orderBy('r.dateDemande')->getQuery()->getResult();

        $positions = [];
        foreach ($reservations as $r) {
            if ($r->statut === StatutReservation::EN_ATTENTE) {
                $devant = (int) $this->em->createQuery(
                    'SELECT COUNT(r2.id) FROM App\Entity\Reservation r2 WHERE r2.edition = :e AND r2.statut = :s
                     AND (r2.dateDemande < :d OR (r2.dateDemande = :d AND r2.id < :id))'
                )->setParameter('e', $r->edition)->setParameter('s', StatutReservation::EN_ATTENTE->value)
                 ->setParameter('d', $r->dateDemande, Types::DATETIME_IMMUTABLE)->setParameter('id', $r->id)
                 ->getSingleScalarResult();
                $positions[$r->id] = $devant + 1;
            }
        }

        return $this->render('espace/index.html.twig', [
            'adherent' => $a,
            'prets' => $repoPret->findBy(['adherent' => $a, 'dateRetour' => null], ['echeance' => 'ASC']),
            'historique' => $repoPret->createQueryBuilder('p')
                ->where('p.adherent = :a AND p.dateRetour IS NOT NULL')->setParameter('a', $a)
                ->orderBy('p.dateRetour', 'DESC')->setMaxResults(20)->getQuery()->getResult(),
            'reservations' => $reservations,
            'positions' => $positions,
            'penalites' => $this->em->getRepository(Penalite::class)->findBy(['adherent' => $a, 'statut' => StatutPenalite::DUE]),
        ]);
    }

    #[Route('/prets/{id}/prolonger', name: 'app_pret_prolonger', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function prolonger(Pret $pret, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProprietaireVoter::GERER, $pret);
        if (!$this->isCsrfTokenValid('espace', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_espace');
        }
        try {
            $this->service->prolonger($pret);
            $this->addFlash('success', 'Prêt prolongé jusqu\'au '.$pret->echeance->format('d/m/Y').'.');
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_espace');
    }

    #[Route('/reservations/{id}/annuler', name: 'app_reservation_annuler', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function annuler(Reservation $reservation, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProprietaireVoter::GERER, $reservation);
        if (!$this->isCsrfTokenValid('espace', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_espace');
        }
        try {
            $this->service->annulerReservation($reservation);
            $this->addFlash('success', 'Réservation annulée.');
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_espace');
    }
}