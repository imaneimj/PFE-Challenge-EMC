<?php
namespace App\Tests\Controller;

class ImportAccesTest extends AccesWebTestCase
{
    public function testAnonymeRedirigeVersLaConnexion(): void
    {
        $this->client->request('GET', '/biblio/import');
        $this->assertResponseRedirects();
        $this->assertStringContainsString('/login', $this->client->getResponse()->headers->get('Location'));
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
    }

    public function testPostSansJetonCsrfEstRefuse(): void
    {
        $this->connecter('ROLE_BIBLIOTHECAIRE');

        $this->client->request('POST', '/biblio/import', [
            'isbns' => '9782070612758',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.flash-error');
        $this->assertSelectorTextContains('.flash-error', 'invalide');
        $this->assertSelectorExists('textarea[name="isbns"]');
        $this->assertSelectorNotExists('h2');
    }
}