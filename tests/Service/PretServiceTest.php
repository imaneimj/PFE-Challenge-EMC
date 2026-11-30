<?php
namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Penalite;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Enum\StatutTransfert;
use App\Exception\RegleMetierException;
use App\Service\PretService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class PretServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private PretService $service;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->service = new PretService($this->em);
        $this->now = new \DateTimeImmutable('2026-12-01 10:00:00');
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    // ---------- helpers ----------

    private function site(string $nom = 'Centre'): Site
    {
        $s = new Site();
        $s->nom = $nom;
        $s->adresse = 'Adresse '.$nom;
        $this->em->persist($s);
        $this->em->flush();

        return $s;
    }

    private function formule(int $maxPrets = 3, int $dureeJours = 21, int $maxProlongations = 1): Formule
    {
        $f = new Formule();
        $f->nom = 'F'.uniqid();
        $f->maxPrets = $maxPrets;
        $f->dureeJours = $dureeJours;
        $f->maxProlongations = $maxProlongations;
        $this->em->persist($f);
        $this->em->flush();

        return $f;
    }

    private function adherent(Formule $formule, ?\DateTimeImmutable $fin = null): Adherent
    {
        $a = new Adherent();
        $a->numero = uniqid('AD');
        $a->nom = 'Nom';
        $a->prenom = 'Prenom';
        $a->formule = $formule;
        $a->finAbonnement = $fin ?? $this->now->modify('+1 year');
        $this->em->persist($a);
        $this->em->flush();

        return $a;
    }

    /** @return array{0: Edition, 1: Exemplaire[]} */
    private function catalogue(Site $site, int $nbExemplaires = 1): array
    {
        $o = new Oeuvre();
        $o->titre = 'Titre '.uniqid();
        $this->em->persist($o);
        $ed = new Edition();
        $ed->oeuvre = $o;
        $this->em->persist($ed);
        $exemplaires = [];
        for ($i = 0; $i < $nbExemplaires; ++$i) {
            $x = new Exemplaire();
            $x->edition = $ed;
            $x->site = $site;
            $x->codeBarres = uniqid('EX');
            $this->em->persist($x);
            $exemplaires[] = $x;
        }
        $this->em->flush();

        return [$ed, $exemplaires];
    }

    // ---------- emprunts ----------

    public function testEmprunterCreeUnPretEtMarqueLExemplaire(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);

        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $this->assertSame(StatutExemplaire::EMPRUNTE, $ex[0]->statut);
        $this->assertNull($pret->dateRetour);
    }

    public function testDureeDuPretDependDeLaFormule(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(dureeJours: 28));
        [, $ex] = $this->catalogue($site);

        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $this->assertSame('2026-12-29', $pret->echeance->format('Y-m-d'));
    }

    public function testNombreDePretsSimultanesLimiteParLaFormule(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(maxPrets: 1));
        [, $ex] = $this->catalogue($site, 2);

        $this->service->emprunter($adherent, $ex[0], $this->now);

        $this->expectException(RegleMetierException::class);
        $this->service->emprunter($adherent, $ex[1], $this->now);
    }

    public function testExemplaireDejaEmprunteRefuse(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        $a1 = $this->adherent($formule);
        $a2 = $this->adherent($formule);
        [, $ex] = $this->catalogue($site);

        $this->service->emprunter($a1, $ex[0], $this->now);

        $this->expectException(RegleMetierException::class);
        $this->service->emprunter($a2, $ex[0], $this->now);
    }

    public function testAbonnementExpireRefuse(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(), $this->now->modify('-1 day'));
        [, $ex] = $this->catalogue($site);

        $this->expectException(RegleMetierException::class);
        $this->service->emprunter($adherent, $ex[0], $this->now);
    }

    // ---------- retours et pÃ©nalitÃ©s ----------

    public function testRetourDansLesDelaisSansPenalite(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $penalites = $this->service->rendre($pret, null, $this->now->modify('+10 days'));

        $this->assertSame([], $penalites);
        $this->assertSame(StatutExemplaire::DISPONIBLE, $ex[0]->statut);
    }

    public function testRetardGenereUnePenaliteParJour(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $penalites = $this->service->rendre($pret, null, $this->now->modify('+26 days'));

        $this->assertCount(1, $penalites);
        $this->assertSame('0.50', $penalites[0]->montant);
    }

    public function testPenaliteDeRetardPlafonnee(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(), $this->now->modify('+3 years'));
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $penalites = $this->service->rendre($pret, null, $this->now->modify('+300 days'));

        $this->assertSame('10.00', $penalites[0]->montant);
    }

    public function testPenaliteDueBloqueLesNouveauxEmprunts(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site, 2);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);
        $this->service->rendre($pret, null, $this->now->modify('+30 days'));

        $this->expectException(RegleMetierException::class);
        $this->service->emprunter($adherent, $ex[1], $this->now->modify('+30 days'));
    }

    public function testExemplaireRenduAbimeEstRetireEtFactureAuForfait(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $penalites = $this->service->rendre($pret, EtatExemplaire::ABIME, $this->now->modify('+5 days'));

        $this->assertSame(StatutExemplaire::RETIRE, $ex[0]->statut);
        $this->assertSame('5.00', $penalites[0]->montant);
    }

    public function testExemplairePerduFactureAuForfait(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $penalite = $this->service->declarerPerdu($pret, $this->now->modify('+2 days'));

        $this->assertSame(StatutExemplaire::PERDU, $ex[0]->statut);
        $this->assertSame('25.00', $penalite->montant);
        $this->assertNotNull($pret->dateRetour);
    }

    // ---------- prolongations ----------

    public function testProlongationAccordeeQuandPersonneNAttend(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(dureeJours: 21));
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $this->service->prolonger($pret, $this->now->modify('+5 days'));

        $this->assertSame('2027-01-12', $pret->echeance->format('Y-m-d'));
        $this->assertSame(1, $pret->nbProlongations);
    }

    public function testProlongationRefuseeSiQuelqunAttend(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        $a1 = $this->adherent($formule);
        $a2 = $this->adherent($formule);
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);
        $this->service->reserver($a2, $ed, $site, $this->now);

        $this->expectException(RegleMetierException::class);
        $this->service->prolonger($pret, $this->now->modify('+5 days'));
    }

    public function testProlongationLimiteParLaFormule(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule(maxProlongations: 1));
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);
        $this->service->prolonger($pret, $this->now->modify('+5 days'));

        $this->expectException(RegleMetierException::class);
        $this->service->prolonger($pret, $this->now->modify('+6 days'));
    }

    public function testProlongationRefuseeSiEnRetard(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($adherent, $ex[0], $this->now);

        $this->expectException(RegleMetierException::class);
        $this->service->prolonger($pret, $this->now->modify('+25 days'));
    }

    // ---------- rÃ©servations ----------

    public function testLePremierReservantEstServiAuRetour(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        [$a1, $a2, $a3] = [$this->adherent($formule), $this->adherent($formule), $this->adherent($formule)];
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);

        $r2 = $this->service->reserver($a2, $ed, $site, $this->now);
        $r3 = $this->service->reserver($a3, $ed, $site, $this->now->modify('+1 minute'));
        $this->service->rendre($pret, null, $this->now->modify('+3 days'));

        $this->assertSame(StatutReservation::DISPONIBLE, $r2->statut);
        $this->assertSame(StatutReservation::EN_ATTENTE, $r3->statut);
        $this->assertSame(StatutExemplaire::RESERVE, $ex[0]->statut);
        $this->assertSame('2026-12-11', $r2->expireLe->format('Y-m-d'));
    }

    public function testLePremierReservantPeutEmprunterLExemplaireMisDeCote(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        [$a1, $a2] = [$this->adherent($formule), $this->adherent($formule)];
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);
        $r2 = $this->service->reserver($a2, $ed, $site, $this->now);
        $this->service->rendre($pret, null, $this->now->modify('+3 days'));

        $this->service->emprunter($a2, $ex[0], $this->now->modify('+4 days'));

        $this->assertSame(StatutReservation::SATISFAITE, $r2->statut);
        $this->assertSame(StatutExemplaire::EMPRUNTE, $ex[0]->statut);
    }

    public function testUnAutreAdherentNePeutPasPrendreLExemplaireMisDeCote(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        [$a1, $a2, $a3] = [$this->adherent($formule), $this->adherent($formule), $this->adherent($formule)];
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);
        $this->service->reserver($a2, $ed, $site, $this->now);
        $this->service->rendre($pret, null, $this->now->modify('+3 days'));

        $this->expectException(RegleMetierException::class);
        $this->service->emprunter($a3, $ex[0], $this->now->modify('+4 days'));
    }

    public function testReservationRefuseeSiUnExemplaireEstDisponibleSurPlace(): void
    {
        $site = $this->site();
        $adherent = $this->adherent($this->formule());
        [$ed] = $this->catalogue($site);

        $this->expectException(RegleMetierException::class);
        $this->service->reserver($adherent, $ed, $site, $this->now);
    }

    public function testReservationDUnDocumentDisponibleSeulementDansLAutreSiteCreeUnTransfert(): void
    {
        $s1 = $this->site('Centre');
        $s2 = $this->site('Founty');
        $adherent = $this->adherent($this->formule());
        [$ed, $ex] = $this->catalogue($s1);

        $reservation = $this->service->reserver($adherent, $ed, $s2, $this->now);

        $transfert = $this->em->getRepository(Transfert::class)->findOneBy(['exemplaire' => $ex[0]]);
        $this->assertNotNull($transfert);
        $this->assertSame(StatutTransfert::EN_COURS, $transfert->statut);
        $this->assertSame(StatutExemplaire::EN_TRANSIT, $ex[0]->statut);
        $this->assertSame(StatutReservation::DISPONIBLE, $reservation->statut);

        $this->service->recevoirTransfert($transfert, $this->now->modify('+1 day'));

        $this->assertSame($s2->id, $ex[0]->site->id);
        $this->assertSame(StatutExemplaire::RESERVE, $ex[0]->statut);
    }

    public function testReservationExpireePasseAuSuivant(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        [$a1, $a2, $a3] = [$this->adherent($formule), $this->adherent($formule), $this->adherent($formule)];
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);
        $r2 = $this->service->reserver($a2, $ed, $site, $this->now);
        $r3 = $this->service->reserver($a3, $ed, $site, $this->now->modify('+1 minute'));
        $this->service->rendre($pret, null, $this->now->modify('+3 days'));

        $nb = $this->service->expirerReservations($this->now->modify('+11 days'));

        $this->assertSame(1, $nb);
        $this->assertSame(StatutReservation::EXPIREE, $r2->statut);
        $this->assertSame(StatutReservation::DISPONIBLE, $r3->statut);
        $this->assertSame(StatutExemplaire::RESERVE, $ex[0]->statut);
    }

    public function testAnnulationDUneReservationDisponibleLibereLExemplairePourLeSuivant(): void
    {
        $site = $this->site();
        $formule = $this->formule();
        [$a1, $a2, $a3] = [$this->adherent($formule), $this->adherent($formule), $this->adherent($formule)];
        [$ed, $ex] = $this->catalogue($site);
        $pret = $this->service->emprunter($a1, $ex[0], $this->now);
        $r2 = $this->service->reserver($a2, $ed, $site, $this->now);
        $r3 = $this->service->reserver($a3, $ed, $site, $this->now->modify('+1 minute'));
        $this->service->rendre($pret, null, $this->now->modify('+3 days'));

        $this->service->annulerReservation($r2, $this->now->modify('+4 days'));

        $this->assertSame(StatutReservation::ANNULEE, $r2->statut);
        $this->assertSame(StatutReservation::DISPONIBLE, $r3->statut);
    }
}