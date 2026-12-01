<?php
namespace App\Tests\Controller;

class AccesTest extends AccesWebTestCase
{
    public function testCataloguePublicAccessibleSansConnexion(): void
    {
        $this->client->request('GET', '/catalogue');
        $this->assertResponseIsSuccessful();
    }

    public function testEspaceAdherentExigeUneConnexion(): void
    {
        $this->client->request('GET', '/mon-espace');
        $this->assertResponseRedirects();
        $this->assertStringContainsString('/login', $this->client->getResponse()->headers->get('Location'));
    }

    public function testAdherentNePeutPasAccederAuBackOffice(): void
    {
        $this->connecter('ROLE_ADHERENT');
        $this->client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdherentNePeutPasAccederAuPosteDePret(): void
    {
        $this->connecter('ROLE_ADHERENT');
        $this->client->request('GET', '/biblio');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBibliothecaireAccedeAuPosteDePret(): void
    {
        $this->connecter('ROLE_BIBLIOTHECAIRE');
        $this->client->request('GET', '/biblio');
        $this->assertResponseIsSuccessful();
    }

    public function testActionDePretRefuseeEnGet(): void
    {
        $this->connecter('ROLE_BIBLIOTHECAIRE');
        $this->client->request('GET', '/biblio/preter');
        $this->assertResponseStatusCodeSame(405);
    }
}