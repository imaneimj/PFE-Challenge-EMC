<?php
namespace App\Tests\Service;

use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Service\ImportIsbnService;
use App\Service\Isbn;
use App\Service\OpenLibraryClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImportIsbnServiceTest extends KernelTestCase
{
    private const ISBN_A = '9780306406157';
    private const ISBN_B = '9780131103627';

    private EntityManagerInterface $em;
    private int $appels = 0;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->appels = 0;
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    private function service(string $corps, int $code = 200): ImportIsbnService
    {
        $http = new MockHttpClient(function () use ($corps, $code) {
            ++$this->appels;

            return new MockResponse($corps, ['http_code' => $code, 'response_headers' => ['content-type: application/json']]);
        });

        return new ImportIsbnService($this->em, new OpenLibraryClient($http));
    }

    private function ficheComplete(string $isbn = self::ISBN_A, string $titre = 'Livre de test'): array
    {
        return ['ISBN:'.$isbn => [
            'title' => $titre,
            'authors' => [['name' => 'Jean Dupont'], ['name' => 'Marie Curie']],
            'publishers' => [['name' => 'Editions Test']],
            'publish_date' => 'March 5, 1999',
            'cover' => ['medium' => 'https://covers.openlibrary.org/b/id/1-M.jpg'],
        ]];
    }

    // ---------- validation des ISBN ----------

    public function testIsbnValidesEtInvalides(): void
    {
        $this->assertTrue(Isbn::valide('9780306406157'));
        $this->assertTrue(Isbn::valide('0306406152'));
        $this->assertTrue(Isbn::valide(Isbn::normaliser('978-0-306-40615-7')));
        $this->assertFalse(Isbn::valide('9780306406158'));
        $this->assertFalse(Isbn::valide('abc'));
        $this->assertFalse(Isbn::valide('1234567890123'));
    }

    public function testIsbnInvalideNAppellePasLApi(): void
    {
        $r = $this->service('{}')->importer(['1234567890123']);

        $this->assertSame('invalide', $r[0]['statut']);
        $this->assertSame(0, $this->appels);
    }

    // ---------- import unitaire ----------

    public function testImportCreeOeuvreAuteursEtEditionAVerifier(): void
    {
        $r = $this->service(json_encode($this->ficheComplete()))->importer([self::ISBN_A]);

        $this->assertSame('cree', $r[0]['statut']);
        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]);
        $this->assertNotNull($edition);
        $this->assertTrue($edition->aVerifier);
        $this->assertSame('Editions Test', $edition->editeur);
        $this->assertSame(1999, $edition->annee);
        $this->assertSame('https://covers.openlibrary.org/b/id/1-M.jpg', $edition->couvertureUrl);
        $this->assertCount(2, $edition->oeuvre->contributions);
    }

    public function testChampsManquantsSontSignalesSansBloquer(): void
    {
        $corps = json_encode(['ISBN:'.self::ISBN_A => ['title' => 'Titre seul']]);

        $r = $this->service($corps)->importer([self::ISBN_A]);

        $this->assertSame('cree', $r[0]['statut']);
        $this->assertStringContainsString('auteurs', $r[0]['message']);
        $this->assertStringContainsString('éditeur', $r[0]['message']);
        $this->assertStringContainsString('année', $r[0]['message']);
    }

    public function testFicheSansTitreNEstPasCreee(): void
    {
        $corps = json_encode(['ISBN:'.self::ISBN_A => ['authors' => [['name' => 'Anonyme']]]]);

        $r = $this->service($corps)->importer([self::ISBN_A]);

        $this->assertSame('incomplet', $r[0]['statut']);
        $this->assertNull($this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]));
    }

    public function testIsbnInconnuDOpenLibrary(): void
    {
        $r = $this->service('{}')->importer([self::ISBN_A]);

        $this->assertSame('introuvable', $r[0]['statut']);
    }

    public function testUneCouvertureNonHttpsEstIgnoree(): void
    {
        $fiche = $this->ficheComplete();
        $fiche['ISBN:'.self::ISBN_A]['cover'] = ['medium' => 'javascript:alert(1)'];

        $this->service(json_encode($fiche))->importer([self::ISBN_A]);

        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]);
        $this->assertNull($edition->couvertureUrl);
    }

    // ---------- règles de cohérence avec le catalogue ----------

    public function testIsbnDejaPresentNEstNiReimporteNiModifie(): void
    {
        $service = $this->service(json_encode($this->ficheComplete()));
        $service->importer([self::ISBN_A]);
        $this->appels = 0;

        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]);
        $edition->editeur = 'Correction manuelle';
        $this->em->flush();

        $r = $service->importer([self::ISBN_A]);

        $this->assertSame('existant', $r[0]['statut']);
        $this->assertSame(0, $this->appels);
        $this->em->refresh($edition);
        $this->assertSame('Correction manuelle', $edition->editeur);
    }

    public function testUneNouvelleEditionDuMemeTitreSeRattacheALOeuvreExistante(): void
    {
        $corps = json_encode($this->ficheComplete(self::ISBN_A, 'Titre commun') + $this->ficheComplete(self::ISBN_B, 'Titre commun'));
        $service = $this->service($corps);
        $service->importer([self::ISBN_A]);

        $service->importer([self::ISBN_B]);

        $oeuvres = $this->em->getRepository(Oeuvre::class)->findBy(['titre' => 'Titre commun']);
        $this->assertCount(1, $oeuvres);
        $this->em->refresh($oeuvres[0]);
        $this->assertCount(2, $oeuvres[0]->editions);
    }

    // ---------- lot et indisponibilité de l'API ----------

    public function testUnLotNeFaitQuUneSeuleRequete(): void
    {
        $corps = json_encode($this->ficheComplete(self::ISBN_A, 'Premier') + $this->ficheComplete(self::ISBN_B, 'Second'));

        $r = $this->service($corps)->importer([self::ISBN_A, self::ISBN_B, self::ISBN_A, '1234567890123']);

        $this->assertSame(1, $this->appels);
        $statuts = array_column($r, 'statut');
        sort($statuts);
        $this->assertSame(['cree', 'cree', 'invalide'], $statuts);
    }

    public function testApiIndisponibleNeCreeRienEtRestePropre(): void
    {
        $r = $this->service('', 503)->importer([self::ISBN_A]);

        $this->assertSame('erreur', $r[0]['statut']);
        $this->assertStringContainsString('manuellement', $r[0]['message']);
        $this->assertNull($this->em->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN_A]));
    }

    public function testUnLotTropGrosEstRefuse(): void
    {
        $liste = [];
        for ($i = 0; $i <= ImportIsbnService::MAX_PAR_LOT; ++$i) {
            $liste[] = '978'.str_pad((string) $i, 9, '0', STR_PAD_LEFT).'0';
        }

        $this->expectException(\App\Exception\RegleMetierException::class);
        $this->service('{}')->importer($liste);
    }
}