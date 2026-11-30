<?php
namespace App\Controller;

use App\Exception\RegleMetierException;
use App\Service\ImportIsbnService;
use App\Service\JournalAuditor;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/biblio/import', name: 'app_import')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class ImportController extends AbstractController
{
    public function __invoke(Request $request, ImportIsbnService $service, JournalAuditor $audit): Response
    {
        $resultats = null;
        $saisie = '';

        if ($request->isMethod('POST')) {
            $saisie = (string) $request->request->get('isbns', '');
            if (!$this->isCsrfTokenValid('import', (string) $request->request->get('_token'))) {
                $this->addFlash('error', 'Jeton de sécurité invalide.');
            } else {
                $liste = preg_split('/[\s,;]+/', trim($saisie), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                try {
                    $resultats = $service->importer($liste);
                    $crees = count(array_filter($resultats, static fn ($r) => $r['statut'] === 'cree'));
                    $audit->log('import_isbn', count($liste).' ISBN saisis, '.$crees.' fiche(s) créée(s)');
                } catch (RegleMetierException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('biblio/import.html.twig', [
            'resultats' => $resultats,
            'saisie' => $saisie,
            'max' => ImportIsbnService::MAX_PAR_LOT,
        ]);
    }
}