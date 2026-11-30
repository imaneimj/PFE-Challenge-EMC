<?php
namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\JournalAudit;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Transfert;
use App\Enum\EtatExemplaire;
use App\Enum\StatutPenalite;
use App\Enum\StatutReservation;
use App\Enum\StatutTransfert;
use App\Exception\RegleMetierException;
use App\Service\JournalAuditor;
use App\Service\PretService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/biblio')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class BiblioController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private PretService $service,
        private JournalAuditor $audit,
    ) {
    }

    #[Route('', name: 'app_biblio')]
    public function index(): Response
    {
        return $this->render('biblio/index.html.twig', [
            'transferts' => $this->em->getRepository(Transfert::class)->findBy(['statut' => StatutTransfert::EN_COURS]),
            'penalites' => $this->em->getRepository(Penalite::class)->findBy(['statut' => StatutPenalite::DUE]),
            'reservations' => $this->em->getRepository(Reservation::class)->findBy(['statut' => StatutReservation::DISPONIBLE], ['expireLe' => 'ASC']),
            'journal' => $this->em->getRepository(JournalAudit::class)->findBy([], ['id' => 'DESC'], 10),
        ]);
    }

    #[Route('/preter', name: 'app_biblio_preter', methods: ['POST'])]
    public function preter(Request $request): Response
    {
        return $this->executer($request, function () use ($request) {
            $adherent = $this->em->getRepository(Adherent::class)->findOneBy(['numero' => trim((string) $request->request->get('numero'))]);
            $exemplaire = $this->em->getRepository(Exemplaire::class)->findOneBy(['codeBarres' => trim((string) $request->request->get('code'))]);
            if (!$adherent || !$exemplaire) {
                throw new RegleMetierException('Adhérent ou exemplaire introuvable.');
            }
            $pret = $this->service->emprunter($adherent, $exemplaire);
            $this->audit->log('pret', $exemplaire->codeBarres.' -> '.$adherent->numero);

            return 'Prêt enregistré, échéance le '.$pret->echeance->format('d/m/Y').'.';
        });
    }

    #[Route('/rendre', name: 'app_biblio_rendre', methods: ['POST'])]
    public function rendre(Request $request): Response
    {
        return $this->executer($request, function () use ($request) {
            $pret = $this->pretOuvert((string) $request->request->get('code'));
            $etat = $request->request->get('etat') === 'abime' ? EtatExemplaire::ABIME : null;
            $penalites = $this->service->rendre($pret, $etat);
            $this->audit->log('retour', $pret->exemplaire->codeBarres.($etat ? ' (abîmé)' : ''));
            $msg = 'Retour enregistré.';
            foreach ($penalites as $p) {
                $msg .= ' Pénalité '.$p->motif.' : '.$p->montant.' €.';
            }

            return $msg;
        });
    }

    #[Route('/perdu', name: 'app_biblio_perdu', methods: ['POST'])]
    public function perdu(Request $request): Response
    {
        return $this->executer($request, function () use ($request) {
            $pret = $this->pretOuvert((string) $request->request->get('code'));
            $penalite = $this->service->declarerPerdu($pret);
            $this->audit->log('perte', $pret->exemplaire->codeBarres);

            return 'Exemplaire déclaré perdu, forfait de '.$penalite->montant.' € facturé.';
        });
    }

    #[Route('/transferts/{id}/recevoir', name: 'app_biblio_transfert', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function recevoir(Transfert $transfert, Request $request): Response
    {
        return $this->executer($request, function () use ($transfert) {
            $this->service->recevoirTransfert($transfert);
            $this->audit->log('transfert_recu', $transfert->exemplaire->codeBarres);

            return 'Transfert réceptionné.';
        });
    }

    #[Route('/penalites/{id}/payer', name: 'app_biblio_payer', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function payer(Penalite $penalite, Request $request): Response
    {
        return $this->executer($request, function () use ($penalite) {
            if ($penalite->statut !== StatutPenalite::DUE) {
                throw new RegleMetierException('Cette pénalité n\'est plus due.');
            }
            $penalite->statut = StatutPenalite::PAYEE;
            $this->em->flush();
            $this->audit->log('penalite_payee', '#'.$penalite->id.' '.$penalite->montant.' EUR');

            return 'Pénalité marquée comme payée.';
        });
    }

    #[Route('/expirer', name: 'app_biblio_expirer', methods: ['POST'])]
    public function expirer(Request $request): Response
    {
        return $this->executer($request, function () {
            $n = $this->service->expirerReservations();
            $this->audit->log('expiration_reservations', $n.' réservation(s)');

            return $n.' réservation(s) expirée(s).';
        });
    }

    #[Route('/statistiques', name: 'app_stats')]
    public function statistiques(): Response
    {
        $db = $this->em->getConnection();
        $depuis = (new \DateTimeImmutable('-12 months'))->format('Y-m-d H:i:s');

        return $this->render('biblio/statistiques.html.twig', [
            'compteurs' => [
                'Prêts en cours' => $db->fetchOne('SELECT COUNT(*) FROM pret WHERE date_retour IS NULL'),
                'Prêts en retard' => $db->fetchOne('SELECT COUNT(*) FROM pret WHERE date_retour IS NULL AND echeance < CURDATE()'),
                'Réservations en attente' => $db->fetchOne("SELECT COUNT(*) FROM reservation WHERE statut = 'en_attente'"),
                'Pénalités dues (EUR)' => $db->fetchOne("SELECT COALESCE(SUM(montant), 0) FROM penalite WHERE statut = 'due'"),
            ],
            'rotation' => $db->fetchAllAssociative(
                'SELECT s.nom, COUNT(DISTINCT x.id) AS exemplaires, COUNT(p.id) AS prets,
                        ROUND(COUNT(p.id) / COUNT(DISTINCT x.id), 2) AS rotation
                 FROM site s
                 JOIN exemplaire x ON x.site_id = s.id
                 LEFT JOIN pret p ON p.exemplaire_id = x.id AND p.date_pret >= :depuis
                 GROUP BY s.id, s.nom',
                ['depuis' => $depuis]
            ),
            'top' => $db->fetchAllAssociative(
                'SELECT o.titre, COUNT(p.id) AS nb
                 FROM pret p
                 JOIN exemplaire x ON x.id = p.exemplaire_id
                 JOIN edition e ON e.id = x.edition_id
                 JOIN oeuvre o ON o.id = e.oeuvre_id
                 GROUP BY o.id, o.titre
                 ORDER BY nb DESC, o.titre
                 LIMIT 10'
            ),
            'jamais' => $db->fetchAllAssociative(
                'SELECT o.titre FROM oeuvre o
                 WHERE NOT EXISTS (
                     SELECT 1 FROM edition e
                     JOIN exemplaire x ON x.edition_id = e.id
                     JOIN pret p ON p.exemplaire_id = x.id
                     WHERE e.oeuvre_id = o.id)
                 ORDER BY o.titre LIMIT 30'
            ),
        ]);
    }

    private function pretOuvert(string $code): Pret
    {
        $exemplaire = $this->em->getRepository(Exemplaire::class)->findOneBy(['codeBarres' => trim($code)]);
        $pret = $exemplaire ? $this->em->getRepository(Pret::class)->findOneBy(['exemplaire' => $exemplaire, 'dateRetour' => null]) : null;
        if (!$pret) {
            throw new RegleMetierException('Aucun prêt en cours pour ce code-barres.');
        }

        return $pret;
    }

    private function executer(Request $request, callable $action): Response
    {
        if (!$this->isCsrfTokenValid('biblio', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_biblio');
        }
        try {
            $this->addFlash('success', $action());
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_biblio');
    }
}