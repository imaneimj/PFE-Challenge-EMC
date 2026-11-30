<?php
namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ImportAccesTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    private function connecter(string $role): void
    {
        $u = new Utilisateur();
        $u->email = uniqid('u').'@test.local';
        $u->roles = [$role];
        $u->motDePasse = 'non-utilise';
        $this->em->persist($u);
        $this->em->flush();
        $this->client->loginUser($u);
    }

    public function testAnonymeRedirigeVersLaConnexion(): void
    {
        $this->client->request('GET', '/biblio/import');
        $this->assertResponseRedirects('http://localhost/login');
    }

    public function testAdherentNePeutPasImporter(): void
    {
        $this->connecter('ROLE_ADHERENT');
        $this->client->request('GET', '/biblio/import');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBibliothecaireVoitLeFormulaire(): void
    {
        $this->connecter('ROLE_BIBLIOTHECAIRE');
        $this->client->request('GET', '/biblio/import');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('textarea[name=isbns]');
    }

    public function testPostSansJetonCsrfEstRefuse(): void
    {
        $this->connecter('ROLE_BIBLIOTHECAIRE');
        $this->client->request('POST', '/biblio/import', ['isbns' => '9780306406157']);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.flash-error', 'Jeton');
    }
}