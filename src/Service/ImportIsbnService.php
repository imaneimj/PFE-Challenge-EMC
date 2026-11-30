<?php
namespace App\Service;

use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Entity\Personne;
use App\Enum\RoleContribution;
use App\Enum\TypeOeuvre;
use App\Exception\RegleMetierException;
use Doctrine\ORM\EntityManagerInterface;

class ImportIsbnService
{
    public const MAX_PAR_LOT = 20;

    public function __construct(private EntityManagerInterface $em, private OpenLibraryClient $client)
    {
    }

    /**
     * @param string[] $saisie ISBN bruts (avec ou sans tirets)
     * @return list<array{isbn: string, statut: string, message: string}>
     */
    public function importer(array $saisie): array
    {
        $resultats = [];
        $aInterroger = [];
        $vus = [];

        foreach ($saisie as $brut) {
            $isbn = Isbn::normaliser((string) $brut);
            if ($isbn === '' || isset($vus[$isbn])) {
                continue;
            }
            $vus[$isbn] = true;
            if (!Isbn::valide($isbn)) {
                $resultats[] = $this->res($isbn, 'invalide', 'ISBN invalide (format ou clé de contrôle).');
            } elseif ($this->em->getRepository(Edition::class)->findOneBy(['isbn' => $isbn])) {
                $resultats[] = $this->res($isbn, 'existant', 'Déjà présent dans le catalogue : rien n\'est modifié.');
            } else {
                $aInterroger[] = $isbn;
            }
        }
        if (count($vus) > self::MAX_PAR_LOT) {
            throw new RegleMetierException('Un lot est limité à '.self::MAX_PAR_LOT.' ISBN.');
        }

        if ($aInterroger !== []) {
            try {
                $fiches = $this->client->fetchMany($aInterroger);
            } catch (RegleMetierException $e) {
                foreach ($aInterroger as $isbn) {
                    $resultats[] = $this->res($isbn, 'erreur', $e->getMessage());
                }

                return $resultats;
            }
            foreach ($aInterroger as $isbn) {
                $fiche = $fiches[$isbn] ?? null;
                $resultats[] = $fiche === null
                    ? $this->res($isbn, 'introuvable', 'Aucune fiche chez Open Library : saisie manuelle nécessaire.')
                    : $this->creer($isbn, $fiche);
            }
        }

        return $resultats;
    }

    /** @param array{titre: ?string, auteurs: string[], editeur: ?string, annee: ?int, couverture: ?string} $fiche */
    private function creer(string $isbn, array $fiche): array
    {
        $titre = mb_substr(trim((string) $fiche['titre']), 0, 255);
        if ($titre === '') {
            return $this->res($isbn, 'incomplet', 'Titre absent chez Open Library : fiche non créée, saisie manuelle nécessaire.');
        }

        $manquants = [];
        // Deux éditions d'un même titre = une seule œuvre (voir DECISIONS.md)
        $oeuvre = $this->em->getRepository(Oeuvre::class)->findOneBy(['titre' => $titre]);
        $nouvelle = $oeuvre === null;
        if ($nouvelle) {
            $oeuvre = new Oeuvre();
            $oeuvre->titre = $titre;
            $oeuvre->type = TypeOeuvre::LIVRE;
            $this->em->persist($oeuvre);
            foreach (array_values($fiche['auteurs']) as $i => $nom) {
                $personne = $this->personne($nom);
                if ($personne === null) {
                    continue;
                }
                $c = new Contribution();
                $c->oeuvre = $oeuvre;
                $c->personne = $personne;
                $c->role = RoleContribution::AUTEUR;
                $c->ordre = $i + 1;
                $oeuvre->contributions->add($c);
            }
            if ($oeuvre->contributions->isEmpty()) {
                $manquants[] = 'auteurs';
            }
        }

        $edition = new Edition();
        $edition->oeuvre = $oeuvre;
        $edition->isbn = $isbn;
        $edition->editeur = $fiche['editeur'] !== null ? mb_substr($fiche['editeur'], 0, 150) : null;
        $edition->annee = $fiche['annee'];
        $edition->couvertureUrl = $fiche['couverture'];
        $edition->aVerifier = true;
        $this->em->persist($edition);

        if ($edition->editeur === null) {
            $manquants[] = 'éditeur';
        }
        if ($edition->annee === null) {
            $manquants[] = 'année';
        }
        if ($edition->couvertureUrl === null) {
            $manquants[] = 'couverture';
        }
        $this->em->flush();

        $message = ($nouvelle ? 'Œuvre et édition créées' : 'Édition rattachée à l\'œuvre existante').' : « '.$titre.' ». Fiche à vérifier.';
        if ($manquants !== []) {
            $message .= ' Champs manquants : '.implode(', ', $manquants).'.';
        }

        return $this->res($isbn, 'cree', $message);
    }

    private function personne(string $nomComplet): ?Personne
    {
        $parts = preg_split('/\s+/', trim($nomComplet)) ?: [];
        if ($parts === [] || $parts[0] === '') {
            return null;
        }
        if (count($parts) > 1) {
            $prenom = mb_substr(array_shift($parts), 0, 100);
            $nom = mb_substr(implode(' ', $parts), 0, 100);
        } else {
            $prenom = null;
            $nom = mb_substr($parts[0], 0, 100);
        }
        $p = $this->em->getRepository(Personne::class)->findOneBy(['nom' => $nom, 'prenom' => $prenom]);
        if ($p === null) {
            $p = new Personne();
            $p->nom = $nom;
            $p->prenom = $prenom;
            $this->em->persist($p);
            $this->em->flush();
        }

        return $p;
    }

    private function res(string $isbn, string $statut, string $message): array
    {
        return ['isbn' => $isbn, 'statut' => $statut, 'message' => $message];
    }
}