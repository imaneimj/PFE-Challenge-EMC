<?php
namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Enum\TypeOeuvre;
use App\Exception\RegleMetierException;
use App\Service\PretService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CatalogueController extends AbstractController
{
    private const PAR_PAGE = 12;

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->redirectToRoute('app_catalogue');
    }

    #[Route('/catalogue', name: 'app_catalogue')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $q = trim((string) $request->query->get('q', ''));
        $type = TypeOeuvre::tryFrom((string) $request->query->get('type', ''));
        $page = max(1, $request->query->getInt('page', 1));

        $qb = $em->getRepository(Oeuvre::class)->createQueryBuilder('o')
            ->leftJoin('o.contributions', 'c')
            ->leftJoin('c.personne', 'p')
            ->leftJoin('o.editions', 'e');
        if ($q !== '') {
            $qb->andWhere('o.titre LIKE :q OR p.nom LIKE :q OR p.prenom LIKE :q OR e.isbn LIKE :q')
                ->setParameter('q', '%'.addcslashes($q, '%_\\').'%');
        }
        if ($type !== null) {
            $qb->andWhere('o.type = :t')->setParameter('t', $type->value);
        }

        $total = (int) (clone $qb)->select('COUNT(DISTINCT o.id)')->getQuery()->getSingleScalarResult();
        $oeuvres = $qb->select('DISTINCT o')->orderBy('o.titre')
            ->setFirstResult(($page - 1) * self::PAR_PAGE)->setMaxResults(self::PAR_PAGE)
            ->getQuery()->getResult();

        return $this->render('catalogue/index.html.twig', [
            'oeuvres' => $oeuvres,
            'total' => $total,
            'q' => $q,
            'type' => $type?->value ?? '',
            'types' => TypeOeuvre::cases(),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PAR_PAGE)),
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_oeuvre', requirements: ['id' => '\d+'])]
    public function show(Oeuvre $oeuvre, EntityManagerInterface $em): Response
    {
        $exemplaires = [];
        foreach ($oeuvre->editions as $edition) {
            $exemplaires[$edition->id] = $em->getRepository(Exemplaire::class)->findBy(['edition' => $edition]);
        }

        return $this->render('catalogue/show.html.twig', [
            'oeuvre' => $oeuvre,
            'exemplaires' => $exemplaires,
            'sites' => $em->getRepository(Site::class)->findAll(),
        ]);
    }

    #[Route('/catalogue/reserver/{id}', name: 'app_reserver', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADHERENT')]
    public function reserver(Edition $edition, Request $request, EntityManagerInterface $em, PretService $service): Response
    {
        $retour = $this->redirectToRoute('app_oeuvre', ['id' => $edition->oeuvre->id]);
        if (!$this->isCsrfTokenValid('reserver', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $retour;
        }
        $adherent = $em->getRepository(Adherent::class)->findOneBy(['utilisateur' => $this->getUser()]);
        $site = $em->find(Site::class, $request->request->getInt('site'));
        if (!$adherent || !$site) {
            $this->addFlash('error', 'Aucune fiche adhérent liée à votre compte, ou site invalide.');

            return $retour;
        }
        try {
            $service->reserver($adherent, $edition, $site);
            $this->addFlash('success', 'Réservation enregistrée.');
        } catch (RegleMetierException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $retour;
    }
}