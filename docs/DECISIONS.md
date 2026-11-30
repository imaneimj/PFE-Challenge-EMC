# Journal des décisions

## 2026-11-30 - Cadrage
- Sujet 4 (médiathèques) choisi : domaine clair, règles très testables, API Open Library simple et sans clé.
- Propriétés d'entités publiques et typées : moins de code répétitif, délai de 2 jours.
- Enums PHP pour tous les statuts.
- Authentification : Utilisateur séparé d'Adhérent. Rôles : ROLE_ADHERENT, ROLE_BIBLIOTHECAIRE, ROLE_ADMIN (l'admin hérite du bibliothécaire).
- Sécurité de base : hachage auto, CSRF sur le login, limitation des tentatives (5), /admin réservé aux bibliothécaires.
- Back-office : EasyAdmin, pour tenir le délai.

## 2026-11-30 - Corrections back-office
- EasyAdmin 5.10 : la syntaxe 4.x `linkToCrud` proposée par l'IA était obsolète. Détectée à l'exécution, corrigée avec `linkTo` après lecture de l'API installée.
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