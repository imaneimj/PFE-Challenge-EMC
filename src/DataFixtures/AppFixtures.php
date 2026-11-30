<?php
namespace App\DataFixtures;

use App\Entity\Adherent;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Penalite;
use App\Entity\Personne;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Utilisateur;
use App\Enum\EtatExemplaire;
use App\Enum\RoleContribution;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Enum\TypeOeuvre;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    private function isbn(\Faker\Generator $f): string
    {
        $d = '978'.str_pad((string) $f->unique()->numberBetween(0, 999999999), 9, '0', STR_PAD_LEFT);
        $s = 0;
        foreach (str_split($d) as $i => $c) { $s += (int) $c * ($i % 2 ? 3 : 1); }
        return $d.((10 - $s % 10) % 10);
    }

    public function load(ObjectManager $om): void
    {
        $f = Factory::create('fr_FR');
        $f->seed(2026);
        $now = new \DateTimeImmutable();

        $sites = [];
        foreach ([['Médiathèque Centre', '12 avenue Hassan II, Agadir'], ['Médiathèque Founty', '5 rue des Orangers, Agadir']] as [$n, $a]) {
            $s = new Site(); $s->nom = $n; $s->adresse = $a; $om->persist($s); $sites[] = $s;
        }

        $formules = [];
        foreach ([['Standard', 3, 21, 1, '100.00'], ['Premium', 8, 28, 2, '200.00'], ['Jeune', 5, 21, 1, '0.00']] as [$n, $m, $d, $p, $t]) {
            $x = new Formule(); $x->nom = $n; $x->maxPrets = $m; $x->dureeJours = $d; $x->maxProlongations = $p; $x->tarif = $t;
            $om->persist($x); $formules[] = $x;
        }

        $reels = [
            ['Le Petit Prince', 'Antoine', 'de Saint-Exupéry'], ['L\'Étranger', 'Albert', 'Camus'], ['La Peste', 'Albert', 'Camus'],
            ['Les Misérables', 'Victor', 'Hugo'], ['Germinal', 'Émile', 'Zola'], ['Madame Bovary', 'Gustave', 'Flaubert'],
            ['Le Pain nu', 'Mohamed', 'Choukri'], ['La Boîte à merveilles', 'Ahmed', 'Sefrioui'], ['Le Passé simple', 'Driss', 'Chraïbi'],
            ['Cinq semaines en ballon', 'Jules', 'Verne'], ['Vingt mille lieues sous les mers', 'Jules', 'Verne'], ['Candide', '', 'Voltaire'],
            ['Le Rouge et le Noir', '', 'Stendhal'], ['Bel-Ami', 'Guy', 'de Maupassant'], ['Les Fleurs du mal', 'Charles', 'Baudelaire'],
            ['Notre-Dame de Paris', 'Victor', 'Hugo'], ['Le Comte de Monte-Cristo', 'Alexandre', 'Dumas'], ['Les Trois Mousquetaires', 'Alexandre', 'Dumas'],
            ['L\'Alchimiste', 'Paulo', 'Coelho'], ['Sapiens', 'Yuval Noah', 'Harari'],
        ];
        $oeuvres = [];
        for ($i = 0; $i < 80; $i++) {
            $o = new Oeuvre();
            if (isset($reels[$i])) { [$o->titre, $pn, $nom] = $reels[$i]; $o->type = TypeOeuvre::LIVRE; }
            else {
                $pn = $f->firstName(); $nom = $f->lastName();
                $o->titre = ucfirst($f->words($f->numberBetween(2, 4), true));
                $o->type = $f->randomElement([TypeOeuvre::LIVRE, TypeOeuvre::LIVRE, TypeOeuvre::BD, TypeOeuvre::DVD]);
            }
            $p = new Personne(); $p->prenom = $pn ?: null; $p->nom = $nom; $om->persist($p);
            $c = new Contribution(); $c->oeuvre = $o; $c->personne = $p; $c->role = RoleContribution::AUTEUR; $o->contributions->add($c);
            if ($o->type === TypeOeuvre::BD) {
                $il = new Personne(); $il->prenom = $f->firstName(); $il->nom = $f->lastName(); $om->persist($il);
                $c2 = new Contribution(); $c2->oeuvre = $o; $c2->personne = $il; $c2->role = RoleContribution::ILLUSTRATEUR; $c2->ordre = 2; $o->contributions->add($c2);
            }
            $om->persist($o); $oeuvres[] = $o;
        }

        $exemplaires = []; $editions = []; $n = 0;
        foreach ($oeuvres as $o) {
            for ($e = 0, $nbEd = $f->numberBetween(1, 2); $e < $nbEd; $e++) {
                $ed = new Edition(); $ed->oeuvre = $o;
                $ed->isbn = $o->type === TypeOeuvre::DVD ? null : $this->isbn($f);
                $ed->editeur = $f->randomElement(['Gallimard', 'Folio', 'Le Livre de Poche', 'Hachette', 'Dargaud', 'Casterman', 'Le Fennec']);
                $ed->annee = $f->numberBetween(1985, 2025);
                $ed->support = match ($o->type) { TypeOeuvre::DVD => 'dvd', TypeOeuvre::BD => 'album', default => $f->randomElement(['poche', 'grand format']) };
                $om->persist($ed); $editions[] = $ed;
                for ($k = 0, $nbEx = $f->numberBetween(1, 4); $k < $nbEx; $k++) {
                    $x = new Exemplaire(); $x->edition = $ed; $x->site = $f->randomElement($sites);
                    $x->codeBarres = sprintf('EX%06d', ++$n);
                    $x->etat = $f->randomElement([EtatExemplaire::NEUF, EtatExemplaire::BON, EtatExemplaire::BON]);
                    $om->persist($x); $exemplaires[] = $x;
                }
            }
        }

        $adherents = [];
        for ($i = 1; $i <= 60; $i++) {
            $a = new Adherent(); $a->numero = sprintf('AD%04d', $i); $a->nom = $f->lastName(); $a->prenom = $f->firstName();
            $a->formule = $f->randomElement($formules);
            $a->finAbonnement = $now->modify('+'.$f->numberBetween(30, 330).' days');
            $om->persist($a); $adherents[] = $a;
        }

        foreach ([['admin@mediatheque.test', 'ROLE_ADMIN', null], ['biblio@mediatheque.test', 'ROLE_BIBLIOTHECAIRE', null], ['adherent@mediatheque.test', 'ROLE_ADHERENT', $adherents[0]]] as [$mail, $role, $adh]) {
            $u = new Utilisateur(); $u->email = $mail; $u->roles = [$role];
            $u->motDePasse = $this->hasher->hashPassword($u, 'Demo1234!');
            $om->persist($u);
            if ($adh) { $adh->utilisateur = $u; }
        }

        shuffle($exemplaires);
        foreach (array_slice($exemplaires, 0, 40) as $i => $x) {
            $p = new Pret(); $p->exemplaire = $x; $p->adherent = $f->randomElement($adherents);
            $jours = $i < 10 ? 40 : $f->numberBetween(1, 15);
            $p->datePret = $now->modify("-$jours days");
            $p->echeance = $p->datePret->modify('+'.$p->adherent->formule->dureeJours.' days');
            $x->statut = StatutExemplaire::EMPRUNTE;
            $om->persist($p);
            if ($i < 10) {
                $retard = max(1, (int) $now->diff($p->echeance)->days);
                $pe = new Penalite(); $pe->pret = $p; $pe->adherent = $p->adherent;
                $pe->montant = number_format($retard * 0.10, 2, '.', '');
                $om->persist($pe);
            }
        }
        for ($i = 0; $i < 100; $i++) {
            $p = new Pret(); $p->exemplaire = $f->randomElement($exemplaires); $p->adherent = $f->randomElement($adherents);
            $p->datePret = $now->modify('-'.$f->numberBetween(60, 300).' days');
            $p->echeance = $p->datePret->modify('+'.$p->adherent->formule->dureeJours.' days');
            $p->dateRetour = $p->datePret->modify('+'.$f->numberBetween(5, 21).' days');
            $om->persist($p);
        }
        for ($i = 0; $i < 6; $i++) {
            $r = new Reservation(); $r->adherent = $f->randomElement($adherents); $r->edition = $f->randomElement($editions);
            $r->siteRetrait = $f->randomElement($sites); $r->dateDemande = $now->modify('-'.$f->numberBetween(1, 10).' days');
            $r->statut = StatutReservation::EN_ATTENTE; $om->persist($r);
        }
        $om->flush();
    }
}