# Journal des décisions

## 2026-11-30 - Cadrage
- Sujet 4 (médiathèques) choisi : domaine clair, règles très testables, API Open Library simple et sans clé.
- Propriétés d'entités publiques et typées : moins de code répétitif, délai de 2 jours.
- Enums PHP pour tous les statuts.
- Authentification : Utilisateur séparé d'Adhérent. Rôles : ROLE_ADHERENT, ROLE_BIBLIOTHECAIRE, ROLE_ADMIN (l'admin hérite du bibliothécaire).
- Sécurité de base : hachage auto, CSRF sur le login, limitation des tentatives (5), /admin réservé aux bibliothécaires.
- Back-office : EasyAdmin, pour tenir le délai.

## 2026-11-30 - Corrections back-office
- EasyAdmin 5.10 : la syntaxe 4.x `linkToCrud` n'existe plus en 5.x. Détectée à l'exécution, corrigée avec `linkTo` après lecture de l'API installée.
- Les enums PHP ne s'affichent pas par défaut : `ChoiceField` explicite sur chaque champ enum.

## Réponses aux questions à trancher
1. **Deux éditions d'un même roman ?** Même œuvre. L'œuvre regroupe les éditions (poche, grand format, traduction) ; utile pour les statistiques et les réservations.
2. **Réserver un document présent uniquement dans l'autre site ?** Oui. L'adhérent choisit un site de retrait, un transfert est créé. Un document disponible sur place s'emprunte directement (réservation refusée).
3. **Durée de mise de côté après retour ?** 7 jours (`expireLe`, constante `JOURS_MISE_DE_COTE`). Ensuite la réservation expire et passe au suivant.
4. **Auteurs multiples, traducteurs, illustrateurs ?** Table Contribution (œuvre, personne, rôle, ordre).
5. **Open Library incomplet ou différent ?** Le catalogue local fait foi : fiche importée marquée « à vérifier », aucun champ renseigné n'est écrasé, saisie manuelle possible si l'API échoue.

## Règles métier (niveau 2)
- Prêts simultanés et durée : lus dans la formule de l'adhérent.
- Emprunt refusé si : adhérent inactif, abonnement expiré, pénalité due, limite atteinte, exemplaire non disponible.
- Retard : 0,10 EUR par jour, plafonné à 10,00 EUR par prêt.
- Exemplaire perdu : forfait 25,00 EUR, exemplaire au statut PERDU.
- Exemplaire rendu abîmé : forfait 5,00 EUR, exemplaire retiré de la circulation (statut RETIRE).
- Prolongation refusée si : prêt en retard, maximum de la formule atteint, réservation en attente sur l'édition, pénalité due.
- File d'attente : premier demandeur servi (date de demande, puis id). L'exemplaire est mis de côté (RESERVE) ou envoyé en transfert (EN_TRANSIT) vers le site de retrait.
- Concurrence : transaction et verrou pessimiste (`PESSIMISTIC_WRITE`) sur l'exemplaire pour qu'il ne soit jamais prêté deux fois.
- Limite connue : si plusieurs exemplaires d'une même édition sont RESERVE au moment d'une expiration, le premier trouvé est réattribué.
## 2026-12-01 - Niveau 4 (Open Library)
- API retenue : `https://openlibrary.org/api/books?bibkeys=ISBN:...&jscmd=data`, gratuite et sans clé. Un lot de N ISBN = **une seule requête** (bibkeys séparés par des virgules), avec User-Agent identifié, timeout de 8 s et durée maximale de 15 s, par respect des conditions d'usage.
- Lot limité à 20 ISBN, pour borner la durée de la requête et l'usage de l'API.
- Les ISBN sont normalisés (tirets et espaces retirés) et leur clé de contrôle est vérifiée (ISBN-10 et ISBN-13) **avant** tout appel réseau.
- Réponse à la question « données incomplètes ou différentes » : le catalogue local fait foi.
  - Un ISBN déjà présent n'est jamais réimporté ni modifié (statut « existant »).
  - Chaque fiche importée est marquée `aVerifier`, et les champs manquants (auteurs, éditeur, année, couverture) sont signalés au bibliothécaire.
  - Une fiche sans titre n'est pas créée : saisie manuelle.
  - Si Open Library est indisponible, rien n'est créé, un message clair est affiché et la saisie manuelle reste possible dans le back-office.
- Un titre identique à une œuvre existante rattache la nouvelle édition à cette œuvre (cohérent avec la décision « deux éditions d'un même roman = une œuvre »).
- Les noms d'auteurs sont découpés par une heuristique simple (premier mot = prénom, reste = nom) : limite connue, corrigeable dans le back-office.
- Sécurité : seule une URL de couverture en `https://` est conservée ; les données externes sont échappées par Twig ; import réservé aux bibliothécaires, protégé par CSRF et tracé dans le journal d'audit.
- Les tests n'appellent jamais l'API réelle (`MockHttpClient`) : rapides et indépendants d'internet.